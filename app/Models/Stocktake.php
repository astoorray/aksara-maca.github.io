<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Stocktake extends Model
{
    protected string $table = 'stocktake_sessions';
    protected array $fillable = [
        'name', 'period_start', 'period_end', 'status', 'created_by', 'completed_by', 'completed_at',
    ];

    public function sessions(): array
    {
        return $this->run(
            "SELECT s.*, creator.name AS creator_name,
                    COALESCE(summary.expected_total, 0) AS expected_total,
                    COALESCE(summary.found_total, 0) AS found_total,
                    COALESCE(summary.mismatch_total, 0) AS mismatch_total,
                    COALESCE(summary.not_found_total, 0) AS not_found_total,
                    COALESCE(summary.pending_total, 0) AS pending_total,
                    COALESCE(summary.not_assessed_total, 0) AS not_assessed_total,
                    COALESCE(summary.out_of_scope_total, 0) AS out_of_scope_total
               FROM stocktake_sessions s
               LEFT JOIN users creator ON creator.id = s.created_by
               LEFT JOIN (
                    SELECT session_id,
                           COUNT(CASE WHEN expected_status IS NOT NULL THEN 1 END) AS expected_total,
                           COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'found' THEN 1 END) AS found_total,
                           COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'mismatch' THEN 1 END) AS mismatch_total,
                           COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'not_found' THEN 1 END) AS not_found_total,
                           COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'pending' THEN 1 END) AS pending_total,
                           COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'not_assessed' THEN 1 END) AS not_assessed_total,
                           COUNT(CASE WHEN expected_status IS NULL AND result = 'mismatch' THEN 1 END) AS out_of_scope_total
                      FROM stocktake_items
                     GROUP BY session_id
               ) summary ON summary.session_id = s.id
              ORDER BY (s.status = 'open') DESC, s.created_at DESC, s.id DESC"
        )->fetchAll();
    }

    public function createSession(array $data, int $userId): int
    {
        $this->db->beginTransaction();
        try {
            $this->run(
                "INSERT INTO stocktake_sessions (name, period_start, period_end, status, created_by)
                 VALUES (?, ?, ?, 'open', ?)",
                [$data['name'], $data['period_start'], $data['period_end'], $userId]
            );
            $sessionId = (int) $this->db->lastInsertId();
            $this->run(
                "INSERT INTO stocktake_items
                    (session_id, copy_id, barcode, title_snapshot, copy_number, expected_status, result)
                 SELECT ?, c.id, c.barcode, b.title, c.copy_number, c.status,
                        CASE WHEN c.status = 'dipinjam' THEN 'not_assessed' ELSE 'pending' END
                   FROM book_copies c
                   JOIN books b ON b.id = c.book_id
                  WHERE c.status <> 'nonaktif'",
                [$sessionId]
            );
            $this->db->commit();
            return $sessionId;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function findSession(int $id): ?array
    {
        $row = $this->run(
            'SELECT s.*, creator.name AS creator_name, completer.name AS completer_name
               FROM stocktake_sessions s
               LEFT JOIN users creator ON creator.id = s.created_by
               LEFT JOIN users completer ON completer.id = s.completed_by
              WHERE s.id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    public function summary(int $sessionId): array
    {
        return $this->run(
            "SELECT COUNT(CASE WHEN expected_status IS NOT NULL THEN 1 END) AS expected_total,
                    COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'found' THEN 1 END) AS found_total,
                    COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'mismatch' THEN 1 END) AS mismatch_total,
                    COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'not_found' THEN 1 END) AS not_found_total,
                    COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'pending' THEN 1 END) AS pending_total,
                    COUNT(CASE WHEN expected_status IS NOT NULL AND result = 'not_assessed' THEN 1 END) AS not_assessed_total,
                    COUNT(CASE WHEN expected_status IS NULL AND result = 'mismatch' THEN 1 END) AS out_of_scope_total
               FROM stocktake_items
              WHERE session_id = ?",
            [$sessionId]
        )->fetch();
    }

    public function items(int $sessionId): array
    {
        return $this->run(
            "SELECT i.*, scanner.name AS scanner_name
               FROM stocktake_items i
               LEFT JOIN users scanner ON scanner.id = i.scanned_by
              WHERE i.session_id = ?
              ORDER BY
                CASE i.result
                    WHEN 'pending' THEN 1
                    WHEN 'not_assessed' THEN 2
                    WHEN 'mismatch' THEN 3
                    WHEN 'not_found' THEN 4
                    ELSE 5
                END,
                i.title_snapshot, i.copy_number, i.barcode",
            [$sessionId]
        )->fetchAll();
    }

    public function recordScan(int $sessionId, string $barcode, string $result, string $note, int $userId): array
    {
        $this->db->beginTransaction();
        try {
            $session = $this->run(
                'SELECT id, status FROM stocktake_sessions WHERE id = ? FOR UPDATE',
                [$sessionId]
            )->fetch();
            if (!$session) {
                throw new \DomainException('Sesi stock opname tidak ditemukan.');
            }
            if ($session['status'] !== 'open') {
                throw new \DomainException('Sesi sudah ditutup dan tidak dapat menerima pemindaian baru.');
            }

            $item = $this->run(
                'SELECT * FROM stocktake_items WHERE session_id = ? AND barcode = ? FOR UPDATE',
                [$sessionId, $barcode]
            )->fetch();

            if (!$item) {
                $copy = $this->run(
                    'SELECT c.id, c.status, c.copy_number, b.title
                       FROM book_copies c
                       JOIN books b ON b.id = c.book_id
                      WHERE c.barcode = ?',
                    [$barcode]
                )->fetch();
                $message = $copy
                    ? 'Barcode dikenal, tetapi eksemplar tidak termasuk snapshot sesi. Ketidaksesuaian dicatat.'
                    : 'Barcode tidak ditemukan di katalog. Barcode dicatat sebagai ketidaksesuaian.';
                $this->run(
                    "INSERT INTO stocktake_items
                        (session_id, barcode, title_snapshot, copy_number, expected_status, result, notes, scanned_by, scanned_at)
                     VALUES (?, ?, ?, ?, NULL, 'mismatch', ?, ?, NOW())",
                    [
                        $sessionId,
                        $barcode,
                        $copy['title'] ?? null,
                        isset($copy['copy_number']) ? (int) $copy['copy_number'] : null,
                        $note !== ''
                            ? $note
                            : ($copy
                                ? 'Eksemplar tidak termasuk snapshot sesi (status saat ini: ' . $copy['status'] . ').'
                                : 'Barcode tidak terdaftar pada katalog.'),
                        $userId,
                    ]
                );
                $this->db->commit();
                return ['result' => 'mismatch', 'message' => $message];
            }

            if ($item['expected_status'] === null) {
                throw new \DomainException('Barcode di luar cakupan sesi sudah tercatat sebagai ketidaksesuaian.');
            }
            if (!in_array($item['result'], ['pending', 'not_assessed'], true)) {
                throw new \DomainException('Barcode sudah diperiksa pada sesi ini.');
            }
            if ($item['copy_id'] === null) {
                $this->run(
                    "UPDATE stocktake_items
                        SET result = 'mismatch', notes = ?, scanned_by = ?, scanned_at = NOW()
                      WHERE id = ?",
                    [
                        $note !== '' ? $note : 'Eksemplar pada snapshot sudah tidak terhubung ke katalog.',
                        $userId,
                        (int) $item['id'],
                    ]
                );
                $this->db->commit();
                return [
                    'result' => 'mismatch',
                    'message' => 'Eksemplar sudah tidak terhubung ke katalog; pemindaian dicatat sebagai ketidaksesuaian.',
                ];
            }

            $this->run(
                'UPDATE stocktake_items
                    SET result = ?, notes = ?, scanned_by = ?, scanned_at = NOW()
                  WHERE id = ?',
                [$result, $note !== '' ? $note : null, $userId, (int) $item['id']]
            );
            $this->db->commit();

            return [
                'result' => $result,
                'title' => $item['title_snapshot'],
                'message' => $result === 'found'
                    ? 'Eksemplar “' . $item['title_snapshot'] . '” ditemukan dan dicatat.'
                    : 'Ketidaksesuaian untuk “' . $item['title_snapshot'] . '” berhasil dicatat.',
            ];
        } catch (\DomainException $error) {
            $this->db->rollBack();
            return ['error' => $error->getMessage()];
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function completeSession(int $sessionId, int $userId): ?string
    {
        $this->db->beginTransaction();
        try {
            $session = $this->run(
                'SELECT status FROM stocktake_sessions WHERE id = ? FOR UPDATE',
                [$sessionId]
            )->fetch();
            if (!$session) {
                throw new \DomainException('Sesi stock opname tidak ditemukan.');
            }
            if ($session['status'] !== 'open') {
                throw new \DomainException('Sesi stock opname sudah ditutup.');
            }

            $this->run(
                "UPDATE stocktake_items i
                 JOIN book_copies c ON c.id = i.copy_id
                    SET i.result = 'not_assessed', i.notes = 'Sedang dipinjam saat sesi ditutup.'
                  WHERE i.session_id = ? AND i.result = 'pending' AND c.status = 'dipinjam'",
                [$sessionId]
            );
            $this->run(
                "UPDATE stocktake_items i
                 LEFT JOIN book_copies c ON c.id = i.copy_id
                    SET i.result = 'pending', i.notes = NULL
                  WHERE i.session_id = ? AND i.result = 'not_assessed'
                    AND (c.id IS NULL OR (c.status <> 'dipinjam' AND c.status <> 'nonaktif'))",
                [$sessionId]
            );
            $this->run(
                "UPDATE stocktake_items
                    SET result = 'not_found'
                  WHERE session_id = ? AND expected_status IS NOT NULL AND result = 'pending'",
                [$sessionId]
            );
            $this->run(
                "UPDATE stocktake_sessions
                    SET status = 'completed', completed_by = ?, completed_at = NOW()
                  WHERE id = ? AND status = 'open'",
                [$userId, $sessionId]
            );
            $this->db->commit();
            return null;
        } catch (\DomainException $error) {
            $this->db->rollBack();
            return $error->getMessage();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function reportRows(int $sessionId): \Generator
    {
        $rows = $this->run(
            'SELECT barcode, title_snapshot, copy_number, expected_status, result, notes, scanner.name AS scanner_name, scanned_at
               FROM stocktake_items i
               LEFT JOIN users scanner ON scanner.id = i.scanned_by
              WHERE i.session_id = ?
              ORDER BY expected_status IS NULL, title_snapshot, copy_number, barcode',
            [$sessionId]
        );
        $statusLabels = [
            'tersedia' => 'Tersedia',
            'dipinjam' => 'Dipinjam',
            'baca_di_tempat' => 'Baca di tempat',
            'reserved' => 'Dipesan',
            'rusak' => 'Rusak',
            'hilang' => 'Hilang',
            'nonaktif' => 'Nonaktif',
        ];
        $resultLabels = [
            'pending' => 'Belum diperiksa',
            'found' => 'Ditemukan',
            'mismatch' => 'Ketidaksesuaian',
            'not_found' => 'Tidak ditemukan',
            'not_assessed' => 'Tidak diperiksa (dipinjam)',
        ];
        while ($row = $rows->fetch()) {
            $row['expected_status'] = $row['expected_status'] === null
                ? 'Di luar snapshot'
                : ($statusLabels[$row['expected_status']] ?? $row['expected_status']);
            $row['result'] = $resultLabels[$row['result']] ?? $row['result'];
            yield array_values($row);
        }
    }
}
