<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Reservation extends Model
{
    protected string $table = 'reservations';

    public function pendingCount(): int
    {
        return $this->count("status = 'pending'");
    }

    public function accessForUser(int $userId): array
    {
        $member = $this->run('SELECT * FROM members WHERE user_id = ? LIMIT 1', [$userId])->fetch();
        if (!$member) {
            return ['member' => null, 'can_reserve' => false, 'message' => 'Akun ini belum terhubung dengan data anggota. Hubungi petugas perpustakaan.'];
        }

        $rule = (new LoanSetting())->rule((string) ($member['member_type'] ?? 'umum'));
        $active = (int) $this->run(
            "SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'",
            [(int) $member['id']]
        )->fetchColumn();
        $late = (int) $this->run(
            "SELECT COUNT(*) FROM loans
              WHERE member_id = ? AND status = 'dipinjam'
                AND DATE_ADD(due_date, INTERVAL ? DAY) < CURRENT_DATE",
            [(int) $member['id'], (int) $rule['grace_days']]
        )->fetchColumn();

        $message = $this->memberBlockReason($member, $rule, $active, $late);
        return [
            'member' => $member,
            'can_reserve' => $message === null,
            'message' => $message,
        ];
    }

    public function reservableBooks(int $userId, string $query = ''): array
    {
        $conditions = [
            "b.collection_type = 'umum'",
            'b.available_copies = 0',
            "EXISTS (SELECT 1 FROM loans l WHERE l.book_id = b.id AND l.status = 'dipinjam')",
            "NOT EXISTS (
                SELECT 1 FROM reservations r
                 WHERE r.book_id = b.id AND r.user_id = ? AND r.status IN ('pending','ready')
            )",
        ];
        $params = [$userId];
        if ($query !== '') {
            $conditions[] = '(b.title LIKE ? OR b.author LIKE ?)';
            $like = '%' . addcslashes($query, '%_\\') . '%';
            array_push($params, $like, $like);
        }

        return $this->run(
            'SELECT b.id, b.title, b.author, b.available_copies, c.name AS category_name,
                    (SELECT COUNT(*) FROM loans l WHERE l.book_id = b.id AND l.status = \'dipinjam\') AS active_loans,
                    (SELECT COUNT(*) FROM reservations r WHERE r.book_id = b.id AND r.status IN (\'pending\',\'ready\')) AS queue_count
               FROM books b
               JOIN categories c ON c.id = b.category_id
              WHERE ' . implode(' AND ', $conditions) . '
              ORDER BY b.title
              LIMIT 100',
            $params
        )->fetchAll();
    }

    public function forUser(int $userId): array
    {
        return $this->run(
            "SELECT r.id, r.book_id, r.status, r.created_at, r.processed_at, r.expires_at,
                    r.copy_id, b.title AS book_title, b.author AS book_author,
                    c.barcode AS copy_barcode, p.name AS processor_name,
                    CASE WHEN r.status = 'pending' THEN (
                        SELECT COUNT(*) FROM reservations earlier
                         WHERE earlier.book_id = r.book_id AND earlier.status = 'pending'
                           AND (earlier.created_at < r.created_at
                                OR (earlier.created_at = r.created_at AND earlier.id <= r.id))
                    ) ELSE NULL END AS queue_position
               FROM reservations r
               JOIN books b ON b.id = r.book_id
               LEFT JOIN book_copies c ON c.id = r.copy_id
               LEFT JOIN users p ON p.id = r.processed_by
              WHERE r.user_id = ?
              ORDER BY r.created_at DESC, r.id DESC",
            [$userId]
        )->fetchAll();
    }

    public function createForUser(int $userId, int $bookId): void
    {
        $this->expireReadyReservations();
        $this->db->beginTransaction();
        try {
            $member = $this->run(
                'SELECT * FROM members WHERE user_id = ? LIMIT 1 FOR UPDATE',
                [$userId]
            )->fetch();
            if (!$member) {
                throw new \DomainException('Akun ini belum terhubung dengan data anggota. Hubungi petugas perpustakaan.');
            }

            $rule = $this->run(
                'SELECT * FROM loan_rules WHERE member_type = ? FOR UPDATE',
                [(string) ($member['member_type'] ?? 'umum')]
            )->fetch();
            if (!$rule) {
                $rule = (new LoanSetting())->rule((string) ($member['member_type'] ?? 'umum'));
            }
            $active = (int) $this->run(
                "SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'",
                [(int) $member['id']]
            )->fetchColumn();
            $late = (int) $this->run(
                "SELECT COUNT(*) FROM loans
                  WHERE member_id = ? AND status = 'dipinjam'
                    AND DATE_ADD(due_date, INTERVAL ? DAY) < CURRENT_DATE",
                [(int) $member['id'], (int) $rule['grace_days']]
            )->fetchColumn();
            if ($message = $this->memberBlockReason($member, $rule, $active, $late)) {
                throw new \DomainException($message);
            }

            $book = $this->run(
                'SELECT id, title, collection_type, available_copies
                   FROM books WHERE id = ? FOR UPDATE',
                [$bookId]
            )->fetch();
            if (!$book || $book['collection_type'] !== 'umum') {
                throw new \DomainException('Koleksi ini tidak tersedia untuk peminjaman.');
            }
            $availableCopies = (int) $this->run(
                "SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'tersedia'",
                [$bookId]
            )->fetchColumn();
            if ((int) $book['available_copies'] > 0 || $availableCopies > 0) {
                throw new \DomainException('Koleksi masih tersedia. Silakan datang ke perpustakaan untuk meminjamnya langsung.');
            }
            $queueableCopies = (int) $this->run(
                "SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'dipinjam'",
                [$bookId]
            )->fetchColumn();
            if ($queueableCopies === 0) {
                throw new \DomainException('Koleksi ini sedang tidak tersedia untuk dipinjam maupun direservasi.');
            }

            $existing = $this->run(
                "SELECT id FROM reservations
                  WHERE user_id = ? AND book_id = ? AND status IN ('pending','ready')
                  LIMIT 1 FOR UPDATE",
                [$userId, $bookId]
            )->fetch();
            if ($existing) {
                throw new \DomainException('Anda sudah memiliki reservasi aktif untuk koleksi ini.');
            }

            $this->run(
                "INSERT INTO reservations (book_id, member_id, user_id, status)
                 VALUES (?, ?, ?, 'pending')",
                [$bookId, (int) $member['id'], $userId]
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function cancelForUser(int $reservationId, int $userId): void
    {
        $this->expireReadyReservations();
        $this->db->beginTransaction();
        try {
            $reservation = $this->run(
                'SELECT * FROM reservations WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE',
                [$reservationId, $userId]
            )->fetch();
            if (!$reservation || !in_array($reservation['status'], ['pending', 'ready'], true)) {
                throw new \DomainException('Reservasi tidak ditemukan atau sudah tidak dapat dibatalkan.');
            }
            if ($reservation['status'] === 'ready') {
                $this->releaseReservedCopy($reservation);
            }
            $this->run(
                "UPDATE reservations SET status = 'cancelled', processed_by = NULL, processed_at = NOW()
                  WHERE id = ? AND status IN ('pending','ready')",
                [$reservationId]
            );
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function forAdmin(string $status = 'active'): array
    {
        $conditions = [];
        $params = [];
        if ($status === 'active') {
            $conditions[] = "r.status IN ('pending','ready')";
        } elseif (in_array($status, ['pending', 'ready', 'fulfilled', 'cancelled', 'expired'], true)) {
            $conditions[] = 'r.status = ?';
            $params[] = $status;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return $this->run(
            "SELECT r.*, b.title AS book_title, b.available_copies,
                    m.member_code, m.name AS member_name, u.email AS user_email,
                    c.barcode AS copy_barcode, p.name AS processor_name,
                    CASE WHEN r.status = 'pending' THEN (
                        SELECT COUNT(*) FROM reservations earlier
                         WHERE earlier.book_id = r.book_id AND earlier.status = 'pending'
                           AND (earlier.created_at < r.created_at
                                OR (earlier.created_at = r.created_at AND earlier.id <= r.id))
                    ) ELSE NULL END AS queue_position
               FROM reservations r
               JOIN books b ON b.id = r.book_id
               JOIN members m ON m.id = r.member_id
               JOIN users u ON u.id = r.user_id
               LEFT JOIN book_copies c ON c.id = r.copy_id
               LEFT JOIN users p ON p.id = r.processed_by
               $where
              ORDER BY FIELD(r.status,'pending','ready','expired','fulfilled','cancelled'),
                       r.created_at ASC, r.id ASC",
            $params
        )->fetchAll();
    }

    public function process(int $reservationId, int $staffId, string $decision): void
    {
        if (!in_array($decision, ['ready', 'cancelled'], true)) {
            throw new \DomainException('Tindakan reservasi tidak valid.');
        }
        $this->expireReadyReservations();
        $this->db->beginTransaction();
        try {
            $reservation = $this->run(
                'SELECT * FROM reservations WHERE id = ? LIMIT 1 FOR UPDATE',
                [$reservationId]
            )->fetch();
            if (!$reservation || !in_array($reservation['status'], ['pending', 'ready'], true)) {
                throw new \DomainException('Reservasi tidak ditemukan atau sudah diproses.');
            }

            if ($decision === 'ready') {
                if ($reservation['status'] !== 'pending') {
                    throw new \DomainException('Hanya reservasi yang masih menunggu dapat disiapkan.');
                }
                $account = $this->run(
                    'SELECT role, status FROM users WHERE id = ? LIMIT 1 FOR UPDATE',
                    [(int) $reservation['user_id']]
                )->fetch();
                if (!$account || $account['role'] !== 'user' || $account['status'] !== 'aktif') {
                    throw new \DomainException('Akun pemustaka tidak aktif. Reservasi tidak dapat disiapkan.');
                }
                $member = $this->run(
                    'SELECT * FROM members WHERE id = ? LIMIT 1 FOR UPDATE',
                    [(int) $reservation['member_id']]
                )->fetch();
                if (!$member) {
                    throw new \DomainException('Data anggota untuk reservasi ini tidak ditemukan.');
                }
                $rule = $this->run(
                    'SELECT * FROM loan_rules WHERE member_type = ? FOR UPDATE',
                    [(string) ($member['member_type'] ?? 'umum')]
                )->fetch();
                if (!$rule) {
                    $rule = (new LoanSetting())->rule((string) ($member['member_type'] ?? 'umum'));
                }
                $activeLoans = (int) $this->run(
                    "SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'",
                    [(int) $member['id']]
                )->fetchColumn();
                $overdueLoans = (int) $this->run(
                    "SELECT COUNT(*) FROM loans
                      WHERE member_id = ? AND status = 'dipinjam'
                        AND DATE_ADD(due_date, INTERVAL ? DAY) < CURRENT_DATE",
                    [(int) $member['id'], (int) $rule['grace_days']]
                )->fetchColumn();
                if ($message = $this->memberBlockReason($member, $rule, $activeLoans, $overdueLoans)) {
                    throw new \DomainException($message);
                }
                $firstInQueue = $this->run(
                    "SELECT id FROM reservations
                      WHERE book_id = ? AND status = 'pending'
                      ORDER BY created_at ASC, id ASC LIMIT 1 FOR UPDATE",
                    [(int) $reservation['book_id']]
                )->fetch();
                if (!$firstInQueue || (int) $firstInQueue['id'] !== $reservationId) {
                    throw new \DomainException('Proses reservasi sesuai urutan antrean.');
                }
                $copy = $this->run(
                    "SELECT id FROM book_copies
                      WHERE book_id = ? AND status = 'tersedia'
                      ORDER BY copy_number ASC LIMIT 1 FOR UPDATE",
                    [(int) $reservation['book_id']]
                )->fetch();
                if (!$copy) {
                    throw new \DomainException('Belum ada eksemplar tersedia untuk disiapkan.');
                }
                if ($this->run(
                    "UPDATE book_copies SET status = 'reserved' WHERE id = ? AND status = 'tersedia'",
                    [(int) $copy['id']]
                )->rowCount() !== 1) {
                    throw new \DomainException('Status eksemplar berubah. Muat ulang antrean dan coba lagi.');
                }
                if ($this->run(
                    'UPDATE books SET available_copies = available_copies - 1
                      WHERE id = ? AND available_copies > 0',
                    [(int) $reservation['book_id']]
                )->rowCount() !== 1) {
                    throw new \DomainException('Jumlah eksemplar tersedia tidak sinkron. Periksa stok sebelum melanjutkan.');
                }

                $reservationDays = (new LoanSetting())->days('reservation_days', 7);
                $this->run(
                    "UPDATE reservations
                        SET status = 'ready', copy_id = ?, processed_by = ?, processed_at = NOW(),
                            expires_at = DATE_ADD(NOW(), INTERVAL $reservationDays DAY)
                      WHERE id = ? AND status = 'pending'",
                    [(int) $copy['id'], $staffId, $reservationId]
                );
            } else {
                if ($reservation['status'] === 'ready') {
                    $this->releaseReservedCopy($reservation);
                }
                $this->run(
                    "UPDATE reservations
                        SET status = 'cancelled', processed_by = ?, processed_at = NOW()
                      WHERE id = ? AND status IN ('pending','ready')",
                    [$staffId, $reservationId]
                );
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function expireReadyReservations(): void
    {
        $this->db->beginTransaction();
        try {
            $expired = $this->run(
                "SELECT * FROM reservations
                  WHERE status = 'ready' AND expires_at IS NOT NULL AND expires_at <= NOW()
                  ORDER BY expires_at, id FOR UPDATE"
            )->fetchAll();
            foreach ($expired as $reservation) {
                if ($reservation['copy_id'] !== null) {
                    $this->releaseReservedCopy($reservation);
                }
                $this->run(
                    "UPDATE reservations SET status = 'expired'
                      WHERE id = ? AND status = 'ready'",
                    [(int) $reservation['id']]
                );
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function releaseReservedCopy(array $reservation): void
    {
        $copyId = $reservation['copy_id'] !== null ? (int) $reservation['copy_id'] : null;
        if ($copyId === null) {
            return;
        }
        $copy = $this->run(
            'SELECT id, book_id, status FROM book_copies WHERE id = ? LIMIT 1 FOR UPDATE',
            [$copyId]
        )->fetch();
        if (!$copy || (int) $copy['book_id'] !== (int) $reservation['book_id']) {
            throw new \DomainException('Eksemplar reservasi tidak ditemukan. Periksa data stok sebelum melanjutkan.');
        }
        if ($copy['status'] !== 'reserved') {
            throw new \DomainException('Status eksemplar reservasi tidak sesuai. Periksa data stok sebelum melanjutkan.');
        }
        if ($this->run(
            "UPDATE book_copies SET status = 'tersedia' WHERE id = ? AND status = 'reserved'",
            [$copyId]
        )->rowCount() !== 1) {
            throw new \DomainException('Eksemplar reservasi gagal dilepas. Silakan muat ulang dan coba lagi.');
        }
        if ($this->run(
            'UPDATE books SET available_copies = available_copies + 1
              WHERE id = ? AND available_copies < total_copies',
            [(int) $reservation['book_id']]
        )->rowCount() !== 1) {
            throw new \DomainException('Jumlah eksemplar tersedia tidak sinkron. Periksa stok sebelum melanjutkan.');
        }
    }

    private function memberBlockReason(array $member, array $rule, int $active, int $late): ?string
    {
        if (($member['status'] ?? '') !== 'aktif') {
            return 'Status keanggotaan tidak aktif.';
        }
        if (!empty($member['expires_at']) && $member['expires_at'] < date('Y-m-d')) {
            return 'Masa berlaku keanggotaan sudah berakhir.';
        }
        if (!empty($member['blocked_until']) && $member['blocked_until'] >= date('Y-m-d')) {
            return 'Keanggotaan diblokir sampai ' . date('d-m-Y', strtotime($member['blocked_until'])) . '.'
                . (!empty($member['blocked_reason']) ? ' ' . $member['blocked_reason'] : '');
        }
        if ((int) ($rule['can_reserve'] ?? 0) !== 1) {
            return 'Jenis keanggotaan Anda belum diizinkan melakukan reservasi.';
        }
        if ((int) ($rule['block_on_overdue'] ?? 1) === 1 && $late > 0) {
            return 'Anda memiliki ' . $late . ' pinjaman yang melewati jatuh tempo.';
        }
        if ($active >= (int) $rule['max_active_loans']) {
            return 'Batas pinjaman aktif anggota sudah tercapai.';
        }
        return null;
    }
}
