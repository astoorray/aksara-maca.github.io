<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class LoanExtension extends Model
{
    protected string $table = 'loan_extensions';
    protected array $fillable = [
        'loan_id', 'user_id', 'requester_name', 'requester_contact', 'requested_days',
        'request_reason', 'approved_days', 'status', 'rejection_reason', 'processed_by', 'decided_at',
    ];

    public function loansForUser(int $userId): array
    {
        return $this->run(
            "SELECT l.id, l.transaction_id, l.loan_date, l.due_date, l.return_date, l.fine, l.status AS loan_status,
                    COALESCE(l.fine_per_day, lr.fine_per_day, 500) AS fine_per_day,
                    COALESCE(lr.fine_enabled, 1) AS fine_enabled,
                    b.title AS book_title, c.barcode AS copy_barcode, m.member_code,
                    COALESCE(lr.max_extensions, 1) AS max_extensions,
                    COALESCE(lr.max_extension_days, 14) AS max_extension_days,
                    (l.status = 'dipinjam' AND l.due_date < CURRENT_DATE) AS is_overdue,
                    CASE WHEN l.status = 'dipinjam' AND l.due_date < CURRENT_DATE
                         THEN DATEDIFF(CURRENT_DATE, l.due_date) ELSE 0 END AS overdue_days,
                    CASE WHEN l.status = 'kembali' AND l.return_date > l.due_date
                         THEN DATEDIFF(l.return_date, l.due_date) ELSE 0 END AS returned_late_days,
                    CASE WHEN l.status = 'dipinjam' AND l.due_date < CURRENT_DATE
                                   AND COALESCE(lr.fine_enabled, 1) = 1
                         THEN DATEDIFF(CURRENT_DATE, l.due_date) * COALESCE(l.fine_per_day, lr.fine_per_day, 500)
                         ELSE 0 END AS estimated_fine,
                    EXISTS(SELECT 1 FROM loan_extensions e WHERE e.loan_id = l.id AND e.status = 'pending') AS has_pending_request,
                    (SELECT COUNT(*) FROM loan_extensions e WHERE e.loan_id = l.id AND e.status = 'approved') AS approved_count
               FROM loans l
               JOIN members m ON m.id = l.member_id
               JOIN books b ON b.id = l.book_id
               LEFT JOIN book_copies c ON c.id = l.copy_id
               LEFT JOIN (
                    SELECT member_type, MAX(fine_per_day) AS fine_per_day,
                           MAX(fine_enabled) AS fine_enabled,
                           MAX(max_extensions) AS max_extensions,
                           MAX(max_extension_days) AS max_extension_days
                      FROM loan_rules
                     GROUP BY member_type
               ) lr ON lr.member_type = m.member_type
              WHERE m.user_id = ?
              ORDER BY (l.status = 'dipinjam') DESC, l.due_date DESC, l.id DESC",
            [$userId]
        )->fetchAll();
    }

    public function reportForUser(int $userId): array
    {
        return $this->run(
            "SELECT COUNT(l.id) AS total_books,
                    COUNT(DISTINCT COALESCE(l.transaction_id, -l.id)) AS total_transactions,
                    COALESCE(SUM(l.status = 'dipinjam' AND l.due_date >= CURRENT_DATE), 0) AS active_books,
                    COALESCE(SUM(l.status = 'kembali'), 0) AS returned_books,
                    COALESCE(SUM(l.status = 'dipinjam' AND l.due_date < CURRENT_DATE), 0) AS overdue_books,
                    COALESCE(SUM(l.fine), 0) AS recorded_fines,
                    COALESCE(SUM(
                        CASE WHEN l.status = 'dipinjam' AND l.due_date < CURRENT_DATE
                                   AND COALESCE(lr.fine_enabled, 1) = 1
                             THEN DATEDIFF(CURRENT_DATE, l.due_date) * COALESCE(l.fine_per_day, 500)
                             ELSE 0 END
                    ), 0) AS estimated_fines
               FROM members m
               LEFT JOIN loans l ON l.member_id = m.id
               LEFT JOIN (
                    SELECT member_type, MAX(fine_enabled) AS fine_enabled
                      FROM loan_rules
                     GROUP BY member_type
               ) lr ON lr.member_type = m.member_type
              WHERE m.user_id = ?",
            [$userId]
        )->fetch() ?: [
            'total_books' => 0,
            'total_transactions' => 0,
            'active_books' => 0,
            'returned_books' => 0,
            'overdue_books' => 0,
            'recorded_fines' => 0,
            'estimated_fines' => 0,
        ];
    }

    public function requestsForUser(int $userId): array
    {
        return $this->run(
            'SELECT e.*, l.due_date, l.status AS loan_status, b.title AS book_title, u.name AS processor_name
               FROM loan_extensions e
               JOIN loans l ON l.id = e.loan_id
               JOIN books b ON b.id = l.book_id
               LEFT JOIN users u ON u.id = e.processed_by
              WHERE e.user_id = ?
              ORDER BY e.created_at DESC, e.id DESC',
            [$userId]
        )->fetchAll();
    }

    public function requests(string $status = ''): array
    {
        $where = '';
        $params = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where = ' WHERE e.status = ?';
            $params[] = $status;
        }
        return $this->run(
            "SELECT e.*, l.due_date, l.loan_date, l.status AS loan_status,
                    b.title AS book_title, m.name AS member_name, m.member_code,
                    COALESCE(lr.max_extension_days, 14) AS max_extension_days,
                    u.name AS processor_name
               FROM loan_extensions e
               JOIN loans l ON l.id = e.loan_id
               JOIN books b ON b.id = l.book_id
               JOIN members m ON m.id = l.member_id
               LEFT JOIN loan_rules lr ON lr.member_type = m.member_type
               LEFT JOIN users u ON u.id = e.processed_by
              $where
              ORDER BY (e.status = 'pending') DESC, e.created_at ASC, e.id ASC",
            $params
        )->fetchAll();
    }

    public function request(int $userId, int $loanId, int $days): ?string
    {
        $this->db->beginTransaction();
        try {
            $loan = $this->run(
                'SELECT l.id, l.member_id, l.status, l.due_date, m.member_type, m.name, m.email, m.phone
                   FROM loans l
                   JOIN members m ON m.id = l.member_id
                  WHERE l.id = ? AND m.user_id = ? AND m.status = ?
                  FOR UPDATE',
                [$loanId, $userId, 'aktif']
            )->fetch();
            if (!$loan) {
                throw new \DomainException('Transaksi peminjaman tidak ditemukan untuk akun ini.');
            }
            if (!$loan || $loan['status'] !== 'dipinjam') {
                throw new \DomainException('Perpanjangan hanya dapat diajukan untuk buku yang belum dikembalikan.');
            }
            if ($loan['due_date'] < date('Y-m-d')) {
                throw new \DomainException('Peminjaman yang sudah terlambat tidak dapat diperpanjang.');
            }
            $this->validateExtensionRequest($loanId, $days, (string) $loan['member_type']);
            $this->create([
                'loan_id' => $loanId,
                'user_id' => $userId,
                'requester_name' => $loan['name'],
                'requester_contact' => $loan['email'] ?: $loan['phone'],
                'requested_days' => $days,
                'status' => 'pending',
            ]);
            $this->db->commit();
            return null;
        } catch (\DomainException $e) {
            $this->db->rollBack();
            return $e->getMessage();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function requestPublic(array $input): ?string
    {
        $this->db->beginTransaction();
        try {
            $params = [
                trim((string) $input['member_code']),
                trim((string) $input['name']),
                trim((string) $input['loan_date']),
                trim((string) $input['due_date']),
                trim((string) $input['book_title']),
            ];
            $copyBarcode = trim((string) ($input['copy_barcode'] ?? ''));
            $copyFilter = $copyBarcode === '' ? '' : ' AND c.barcode = ?';
            if ($copyBarcode !== '') {
                $params[] = $copyBarcode;
            }
            $loans = $this->run(
                'SELECT l.id, l.member_id, l.status, l.due_date, m.name, m.email, m.phone, m.status AS member_status,
                        m.expires_at, m.member_type
                   FROM loans l
                   JOIN members m ON m.id = l.member_id
                   JOIN books b ON b.id = l.book_id
                   LEFT JOIN book_copies c ON c.id = l.copy_id
                  WHERE m.member_code = ? AND LOWER(TRIM(m.name)) = LOWER(TRIM(?))
                    AND l.loan_date = ? AND l.due_date = ? AND LOWER(TRIM(b.title)) = LOWER(TRIM(?))
                    AND l.status = \'dipinjam\'' . $copyFilter . '
                  FOR UPDATE',
                $params
            )->fetchAll();
            if (count($loans) !== 1) {
                throw new \DomainException($loans
                    ? 'Data cocok dengan lebih dari satu transaksi. Masukkan kode eksemplar agar transaksi dapat dikenali.'
                    : 'Transaksi aktif tidak ditemukan. Periksa nomor anggota, kontak, judul, kode eksemplar, dan tanggal.');
            }

            $loan = $loans[0];
            if (!$this->contactMatches((string) $input['contact'], (string) ($loan['email'] ?? ''), (string) ($loan['phone'] ?? ''))) {
                throw new \DomainException('Kontak yang dimasukkan tidak sesuai dengan data anggota terdaftar.');
            }
            if ($loan['member_status'] !== 'aktif' || (!empty($loan['expires_at']) && $loan['expires_at'] < date('Y-m-d'))) {
                throw new \DomainException('Status atau masa berlaku keanggotaan tidak memenuhi syarat pengajuan.');
            }
            if ($loan['due_date'] < date('Y-m-d')) {
                throw new \DomainException('Peminjaman yang sudah terlambat tidak dapat diperpanjang.');
            }

            $this->validateExtensionRequest((int) $loan['id'], (int) $input['requested_days'], (string) $loan['member_type']);
            $this->create([
                'loan_id' => (int) $loan['id'],
                'user_id' => null,
                'requester_name' => trim((string) $input['name']),
                'requester_contact' => trim((string) $input['contact']),
                'requested_days' => (int) $input['requested_days'],
                'request_reason' => trim((string) ($input['reason'] ?? '')) ?: null,
                'status' => 'pending',
            ]);
            $this->db->commit();
            return null;
        } catch (\DomainException $e) {
            $this->db->rollBack();
            return $e->getMessage();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function validateExtensionRequest(int $loanId, int $days, string $memberType): void
    {
        $rule = (new LoanSetting())->rule($memberType);
        if ($days < 1 || $days > (int) $rule['max_extension_days']) {
            throw new \DomainException('Jumlah hari harus berada dalam batas perpanjangan anggota (' . (int) $rule['max_extension_days'] . ' hari).');
        }
        if ((int) $this->run("SELECT COUNT(*) FROM loan_extensions WHERE loan_id = ? AND status = 'pending'", [$loanId])->fetchColumn() > 0) {
            throw new \DomainException('Masih ada pengajuan perpanjangan yang menunggu persetujuan.');
        }
        $approved = (int) $this->run("SELECT COUNT(*) FROM loan_extensions WHERE loan_id = ? AND status = 'approved'", [$loanId])->fetchColumn();
        if ($approved >= (int) $rule['max_extensions']) {
            throw new \DomainException('Batas perpanjangan untuk peminjaman ini sudah tercapai.');
        }
    }

    private function contactMatches(string $contact, string $email, string $phone): bool
    {
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return $email !== '' && strcasecmp(trim($contact), trim($email)) === 0;
        }
        $digits = preg_replace('/\D+/', '', $contact) ?? '';
        $storedDigits = preg_replace('/\D+/', '', $phone) ?? '';
        return strlen($digits) >= 8 && $digits === $storedDigits;
    }

    public function process(int $requestId, int $staffId, string $decision, int $approvedDays = 0, string $reason = ''): ?string
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            return 'Keputusan tidak valid.';
        }
        if ($decision === 'rejected' && text_length($reason) > 500) {
            return 'Alasan penolakan maksimal 500 karakter.';
        }

        $this->db->beginTransaction();
        try {
            $reference = $this->run('SELECT loan_id FROM loan_extensions WHERE id = ?', [$requestId])->fetch();
            if (!$reference) {
                throw new \DomainException('Permohonan tidak ditemukan.');
            }
            $loan = $this->run(
                'SELECT l.id, l.due_date, l.status, m.member_type
                   FROM loans l JOIN members m ON m.id = l.member_id
                  WHERE l.id = ? FOR UPDATE',
                [(int) $reference['loan_id']]
            )->fetch();
            $request = $this->run('SELECT * FROM loan_extensions WHERE id = ? FOR UPDATE', [$requestId])->fetch();
            if (!$request || $request['status'] !== 'pending') {
                throw new \DomainException('Permohonan ini sudah diproses.');
            }
            if (!$loan || $loan['status'] !== 'dipinjam') {
                throw new \DomainException('Peminjaman sudah dikembalikan dan tidak dapat diperpanjang.');
            }

            if ($decision === 'approved') {
                $rule = (new LoanSetting())->rule((string) $loan['member_type']);
                $maxDays = (int) $rule['max_extension_days'];
                if ($loan['due_date'] < date('Y-m-d')) {
                    throw new \DomainException('Jatuh tempo telah lewat. Tolak permohonan ini dan minta pemustaka menghubungi petugas.');
                }
                if ($approvedDays < 1 || $approvedDays > $maxDays || $approvedDays > (int) $request['requested_days']) {
                    throw new \DomainException('Jumlah hari yang disetujui tidak valid.');
                }
                $approved = (int) $this->run("SELECT COUNT(*) FROM loan_extensions WHERE loan_id = ? AND status = 'approved'", [(int) $loan['id']])->fetchColumn();
                if ($approved >= (int) $rule['max_extensions']) {
                    throw new \DomainException('Batas perpanjangan untuk peminjaman ini sudah tercapai.');
                }
                $newDueDate = (new \DateTimeImmutable($loan['due_date']))->modify('+' . $approvedDays . ' days')->format('Y-m-d');
                $this->run('UPDATE loans SET due_date = ? WHERE id = ? AND status = ?', [$newDueDate, (int) $loan['id'], 'dipinjam']);
            }

            $this->run(
                'UPDATE loan_extensions SET status = ?, approved_days = ?, rejection_reason = ?, processed_by = ?, decided_at = NOW() WHERE id = ? AND status = ?',
                [$decision, $decision === 'approved' ? $approvedDays : null, $decision === 'rejected' ? ($reason !== '' ? $reason : null) : null, $staffId, $requestId, 'pending']
            );
            $this->db->commit();
            return null;
        } catch (\DomainException $e) {
            $this->db->rollBack();
            return $e->getMessage();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
