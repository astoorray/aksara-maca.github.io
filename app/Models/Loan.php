<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Model;
use DateTimeImmutable;

final class Loan extends Model
{
    protected string $table = 'loans';
    protected array $fillable = ['transaction_id', 'book_id', 'copy_id', 'member_id', 'user_id', 'loan_date', 'due_date', 'return_date', 'fine', 'status'];

    /** @param string $status '', 'dipinjam', 'kembali', 'terlambat' */
    public function list(string $status = '', string $q = ''): array
    {
        $where = [];
        $params = [];
        if ($status === 'dipinjam') {
            $where[] = 'v.status = ?';
            $params[] = $status;
            $where[] = 'v.is_overdue = 0';
        } elseif ($status === 'terlambat') {
            $where[] = "v.status = 'dipinjam'";
            $where[] = 'v.is_overdue = 1';
        } elseif ($status === 'kembali') {
            $where[] = 'v.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(v.book_title LIKE ? OR v.member_name LIKE ? OR v.member_code LIKE ? OR v.copy_barcode LIKE ? OR CAST(v.transaction_id AS CHAR) LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        return $this->run(
            "SELECT v.*, l.fine_per_day,
                    CASE WHEN v.status = 'kembali' AND v.return_date > v.due_date
                         THEN DATEDIFF(v.return_date, v.due_date) ELSE 0 END AS returned_late_days
               FROM v_loan_detail v
               JOIN loans l ON l.id = v.id
              $filter
              ORDER BY (v.status = 'dipinjam' AND v.is_overdue = 1) DESC,
                       (v.status = 'dipinjam') DESC, v.due_date ASC, v.id DESC",
            $params
        )->fetchAll();
    }

    public function exportRows(): \Generator
    {
        $rows = $this->run(
            'SELECT transaction_id, loan_date, due_date, return_date, fine, status,
                    book_title, member_code, member_name, copy_barcode, is_overdue
               FROM v_loan_detail
              ORDER BY (status = \'dipinjam\') DESC, due_date ASC, id DESC'
        );
        while ($row = $rows->fetch()) {
            yield array_values($row);
        }
    }

    public function recent(int $limit = 6): array
    {
        $limit = max(1, $limit);
        return $this->run(
            "SELECT v.*, l.fine_per_day,
                    CASE WHEN v.status = 'kembali' AND v.return_date > v.due_date
                         THEN DATEDIFF(v.return_date, v.due_date) ELSE 0 END AS returned_late_days
               FROM v_loan_detail v
               JOIN loans l ON l.id = v.id
              ORDER BY v.loan_date DESC, v.id DESC
              LIMIT $limit"
        )->fetchAll();
    }

    public function stats(): array
    {
        $monthStart = (new DateTimeImmutable('first day of this month'))->format('Y-m-d');
        $nextMonth = (new DateTimeImmutable('first day of next month'))->format('Y-m-d');
        return $this->run(
            "SELECT COALESCE(SUM(status = 'dipinjam' AND due_date >= CURRENT_DATE), 0) AS active,
                    COALESCE(SUM(status = 'dipinjam' AND due_date < CURRENT_DATE), 0) AS overdue,
                    COALESCE(SUM(fine), 0) AS fines,
                    (SELECT COUNT(*) FROM loan_transactions WHERE loan_date >= ? AND loan_date < ?) AS monthly_transactions,
                    (SELECT COUNT(*) FROM loans
                      WHERE status = 'kembali' AND return_date >= ? AND return_date < ?) AS monthly_returns
               FROM loans",
            [$monthStart, $nextMonth, $monthStart, $nextMonth]
        )->fetch();
    }

    public function monthlyActivity(int $months = 6): array
    {
        $months = max(1, min(12, $months));
        $currentMonth = new DateTimeImmutable('first day of this month');
        $start = $currentMonth->modify('-' . ($months - 1) . ' months')->format('Y-m-d');
        $end = $currentMonth->modify('+1 month')->format('Y-m-d');
        $rows = $this->run(
            "SELECT DATE_FORMAT(loan_date, '%Y-%m') AS period, COUNT(*) AS total
               FROM loan_transactions
              WHERE loan_date >= ? AND loan_date < ?
              GROUP BY period",
            [$start, $end]
        )->fetchAll();
        $totals = [];
        foreach ($rows as $row) {
            $totals[$row['period']] = (int) $row['total'];
        }

        $activity = [];
        for ($offset = $months - 1; $offset >= 0; $offset--) {
            $month = $currentMonth->modify('-' . $offset . ' months');
            $period = $month->format('Y-m');
            $activity[] = [
                'label' => $month->format('m/Y'),
                'total' => $totals[$period] ?? 0,
            ];
        }
        return $activity;
    }

    public function popularBooks(int $limit = 5): array
    {
        $limit = max(1, min(10, $limit));
        return $this->run(
            "SELECT b.id, b.title, b.author, b.year, b.cover_file, b.cover_url,
                    b.available_copies, c.name AS category_name, COUNT(l.id) AS loan_count
               FROM loans l
               JOIN books b ON b.id = l.book_id
               JOIN categories c ON c.id = b.category_id
              GROUP BY b.id, b.title, b.author, b.year, b.cover_file, b.cover_url,
                       b.available_copies, c.name
              ORDER BY loan_count DESC, b.title ASC
              LIMIT $limit"
        )->fetchAll();
    }

    public function lookupMember(string $identity): ?array
    {
        $member = (new Member())->findByIdentity($identity);
        if ($member === null) {
            return null;
        }
        $rule = (new LoanSetting())->rule((string) ($member['member_type'] ?? 'umum'));
        $active = (int) $this->run("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'", [(int) $member['id']])->fetchColumn();
        $late = (int) $this->run(
            "SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'
               AND DATE_ADD(due_date, INTERVAL ? DAY) < CURRENT_DATE",
            [(int) $member['id'], (int) $rule['grace_days']]
        )->fetchColumn();
        $reason = $this->memberBlockReason($member, $rule, $active, $late);
        return [
            'id' => (int) $member['id'],
            'member_code' => $member['member_code'],
            'name' => $member['name'],
            'status' => $member['status'],
            'member_type' => $member['member_type'] ?? 'umum',
            'expires_at' => $member['expires_at'] ?? null,
            'blocked_until' => $member['blocked_until'] ?? null,
            'blocked_reason' => $member['blocked_reason'] ?? null,
            'active_loans' => $active,
            'overdue_loans' => $late,
            'loan_days' => (int) $rule['loan_days'],
            'max_active_loans' => (int) $rule['max_active_loans'],
            'eligible' => $reason === null,
            'message' => $reason,
        ];
    }

    public function searchMembers(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        $exact = $this->lookupMember($query);
        if ($exact !== null) {
            return [$exact];
        }

        $like = '%' . addcslashes($query, '%_\\') . '%';
        $matches = $this->run(
            'SELECT id, member_code FROM members
              WHERE name LIKE ? OR member_code LIKE ?
              ORDER BY (member_code = ?) DESC, name ASC, member_code ASC
              LIMIT 10',
            [$like, $like, $query]
        )->fetchAll();
        $members = [];
        foreach ($matches as $match) {
            $member = $this->lookupMember((string) $match['member_code']);
            if ($member !== null) {
                $members[] = $member;
            }
        }
        return $members;
    }

    public function lookupCopy(string $barcode, ?int $memberId = null): ?array
    {
        $row = $this->run(
            'SELECT c.id, c.barcode, c.status, c.shelf_location,
                    b.title AS book_title, b.author AS book_author, b.collection_type,
                    l.id AS active_loan_id, r.member_id AS reservation_member_id,
                    (SELECT COUNT(*) FROM reservations pending
                      WHERE pending.book_id = b.id AND pending.status = \'pending\') AS pending_reservations
               FROM book_copies c
               JOIN books b ON b.id = c.book_id
               LEFT JOIN loans l ON l.copy_id = c.id AND l.status = \'dipinjam\'
               LEFT JOIN reservations r ON r.copy_id = c.id AND r.status = \'ready\'
                    AND r.expires_at > NOW()
              WHERE c.barcode = ?',
            [$barcode]
        )->fetch();
        if (!$row) {
            return null;
        }
        $row['available'] = $row['active_loan_id'] === null
            && ($row['collection_type'] ?? 'umum') === 'umum'
            && (($row['status'] === 'tersedia' && (int) $row['pending_reservations'] === 0)
                || ($row['status'] === 'reserved' && $memberId !== null && (int) $row['reservation_member_id'] === $memberId));
        return $row;
    }

    /**
     * @param list<string> $barcodes
     * @return array{transaction_id?: int, error?: string}
     */
    public function borrowCopies(array $barcodes, string $memberIdentity, int $userId): array
    {
        $memberIdentity = trim($memberIdentity);
        $barcodes = array_values(array_map('trim', $barcodes));
        if ($memberIdentity === '' || !$barcodes || count($barcodes) > 20 || in_array('', $barcodes, true)) {
            return ['error' => 'Masukkan nomor anggota dan 1 sampai 20 kode eksemplar yang valid.'];
        }
        if (count(array_unique($barcodes)) !== count($barcodes)) {
            return ['error' => 'Kode eksemplar yang sama tidak boleh dimasukkan dua kali.'];
        }

        try {
            (new Reservation())->expireReadyReservations();
        } catch (\DomainException $e) {
            return ['error' => $e->getMessage()];
        }
        $this->db->beginTransaction();
        try {
            $member = ctype_digit($memberIdentity)
                ? $this->run('SELECT * FROM members WHERE id = ? OR member_code = ? LIMIT 1 FOR UPDATE', [(int) $memberIdentity, $memberIdentity])->fetch()
                : $this->run('SELECT * FROM members WHERE member_code = ? LIMIT 1 FOR UPDATE', [$memberIdentity])->fetch();
            if (!$member) {
                throw new \DomainException('Anggota tidak ditemukan.');
            }
            $member = $this->linkMemberAccount($member);

            $rule = $this->run('SELECT * FROM loan_rules WHERE member_type = ? FOR UPDATE', [(string) ($member['member_type'] ?? 'umum')])->fetch();
            if (!$rule) {
                $rule = (new LoanSetting())->rule((string) ($member['member_type'] ?? 'umum'));
            }
            $active = (int) $this->run("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'", [(int) $member['id']])->fetchColumn();
            $late = (int) $this->run(
                "SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'
                   AND DATE_ADD(due_date, INTERVAL ? DAY) < CURRENT_DATE",
                [(int) $member['id'], (int) $rule['grace_days']]
            )->fetchColumn();
            if ($reason = $this->memberBlockReason($member, $rule, $active, $late)) {
                throw new \DomainException($reason);
            }
            if ($active + count($barcodes) > (int) $rule['max_active_loans']) {
                throw new \DomainException('Jumlah eksemplar melampaui batas pinjaman aktif anggota (' . (int) $rule['max_active_loans'] . ').');
            }

            $copies = [];
            $sortedBarcodes = $barcodes;
            sort($sortedBarcodes, SORT_STRING);
            foreach ($sortedBarcodes as $barcode) {
                $copy = $this->run(
                    'SELECT c.id, c.book_id, c.barcode, c.status, b.title, b.collection_type
                       FROM book_copies c JOIN books b ON b.id = c.book_id
                      WHERE c.barcode = ? FOR UPDATE',
                    [$barcode]
                )->fetch();
                if (!$copy) {
                    throw new \DomainException('Eksemplar dengan kode ' . $barcode . ' tidak ditemukan.');
                }
                if ($copy['collection_type'] !== 'umum') {
                    throw new \DomainException('Eksemplar ' . $barcode . ' tidak tersedia untuk dipinjam.');
                }
                $reservationId = null;
                if ($copy['status'] === 'tersedia') {
                    $pendingReservation = $this->run(
                        "SELECT id FROM reservations WHERE book_id = ? AND status = 'pending'
                          ORDER BY created_at, id LIMIT 1 FOR UPDATE",
                        [(int) $copy['book_id']]
                    )->fetch();
                    if ($pendingReservation) {
                        throw new \DomainException('Koleksi memiliki antrean reservasi. Petugas perlu menyiapkan antrean terlebih dahulu.');
                    }
                } elseif ($copy['status'] === 'reserved') {
                    $reservation = $this->run(
                        "SELECT id FROM reservations
                          WHERE copy_id = ? AND book_id = ? AND member_id = ?
                            AND status = 'ready' AND expires_at > NOW()
                          LIMIT 1 FOR UPDATE",
                        [(int) $copy['id'], (int) $copy['book_id'], (int) $member['id']]
                    )->fetch();
                    if (!$reservation) {
                        throw new \DomainException('Eksemplar ' . $barcode . ' disiapkan untuk pemustaka lain atau reservasinya sudah kedaluwarsa.');
                    }
                    $reservationId = (int) $reservation['id'];
                } else {
                    throw new \DomainException('Eksemplar ' . $barcode . ' tidak tersedia untuk dipinjam.');
                }
                $activeLoan = $this->run("SELECT id FROM loans WHERE copy_id = ? AND status = 'dipinjam' LIMIT 1 FOR UPDATE", [(int) $copy['id']])->fetch();
                if ($activeLoan) {
                    throw new \DomainException('Eksemplar ' . $barcode . ' sudah tercatat sedang dipinjam.');
                }
                $copy['reservation_id'] = $reservationId;
                $copies[$barcode] = $copy;
            }

            $loanDate = date('Y-m-d');
            $dueDate = (new DateTimeImmutable($loanDate))->modify('+' . (int) $rule['loan_days'] . ' days')->format('Y-m-d');
            $this->run(
                'INSERT INTO loan_transactions (member_id, user_id, loan_date) VALUES (?, ?, ?)',
                [(int) $member['id'], $userId, $loanDate]
            );
            $transactionId = (int) $this->db->lastInsertId();
            foreach ($barcodes as $barcode) {
                $copy = $copies[$barcode];
                $this->run(
                    "INSERT INTO loans (transaction_id, book_id, copy_id, member_id, user_id, loan_date, due_date, fine_per_day, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'dipinjam')",
                    [
                        $transactionId,
                        (int) $copy['book_id'],
                        (int) $copy['id'],
                        (int) $member['id'],
                        $userId,
                        $loanDate,
                        $dueDate,
                        (float) $rule['fine_per_day'],
                    ]
                );
                $previousStatus = $copy['status'];
                if ($this->run(
                    "UPDATE book_copies SET status = 'dipinjam' WHERE id = ? AND status = ?",
                    [(int) $copy['id'], $previousStatus]
                )->rowCount() !== 1) {
                    throw new \DomainException('Status eksemplar ' . $barcode . ' berubah saat transaksi. Silakan coba lagi.');
                }
                if ($previousStatus === 'tersedia') {
                    if ($this->run('UPDATE books SET available_copies = available_copies - 1 WHERE id = ? AND available_copies > 0', [(int) $copy['book_id']])->rowCount() !== 1) {
                        throw new \DomainException('Stok katalog tidak sinkron untuk eksemplar ' . $barcode . '. Periksa data stok sebelum mengulang.');
                    }
                } elseif ($this->run(
                    "UPDATE reservations SET status = 'fulfilled'
                      WHERE id = ? AND copy_id = ? AND member_id = ? AND status = 'ready'",
                    [(int) $copy['reservation_id'], (int) $copy['id'], (int) $member['id']]
                )->rowCount() !== 1) {
                    throw new \DomainException('Reservasi tidak dapat dipenuhi. Muat ulang data reservasi dan coba lagi.');
                }
            }
            $this->db->commit();
            return ['transaction_id' => $transactionId];
        } catch (\DomainException $e) {
            $this->db->rollBack();
            return ['error' => $e->getMessage()];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function linkMemberAccount(array $member): array
    {
        if (!empty($member['user_id']) || trim((string) ($member['email'] ?? '')) === '') {
            return $member;
        }

        $user = $this->run(
            "SELECT id FROM users
              WHERE LOWER(TRIM(email)) = LOWER(TRIM(?)) AND role = 'user'
              LIMIT 1 FOR UPDATE",
            [$member['email']]
        )->fetch();
        if (!$user) {
            return $member;
        }

        $matchingMembers = (int) $this->run(
            'SELECT COUNT(*) FROM members WHERE LOWER(TRIM(email)) = LOWER(TRIM(?))',
            [$member['email']]
        )->fetchColumn();
        if ($matchingMembers !== 1) {
            throw new \DomainException('Email anggota cocok dengan akun pemustaka, tetapi terdapat data anggota ganda. Periksa data anggota sebelum mencatat peminjaman.');
        }

        $existingLink = $this->run(
            'SELECT id FROM members WHERE user_id = ? AND id <> ? LIMIT 1 FOR UPDATE',
            [(int) $user['id'], (int) $member['id']]
        )->fetch();
        if ($existingLink) {
            throw new \DomainException('Akun pemustaka sudah terhubung dengan data anggota lain. Periksa data anggota sebelum mencatat peminjaman.');
        }

        if ($this->run(
            'UPDATE members SET user_id = ? WHERE id = ? AND user_id IS NULL',
            [(int) $user['id'], (int) $member['id']]
        )->rowCount() !== 1) {
            throw new \DomainException('Akun pemustaka tidak dapat ditautkan ke data anggota. Silakan periksa kembali data anggota.');
        }

        $member['user_id'] = (int) $user['id'];
        return $member;
    }

    /** Kembalikan satu eksemplar & hitung denda; gagal dengan pesan bila transaksinya tak dapat diproses. */
    public function giveBack(int $loanId, ?int $processedBy = null): ?string
    {
        $this->db->beginTransaction();
        try {
            if ($message = $this->giveBackWithinTransaction($loanId, $processedBy)) {
                throw new \DomainException($message);
            }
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

    public function giveBackWithinTransaction(int $loanId, ?int $processedBy = null): ?string
    {
        if (!$this->db->inTransaction()) {
            throw new \LogicException('Pengembalian internal harus dipanggil di dalam transaksi database.');
        }
        $loan = $this->run(
            'SELECT l.*, r.fine_enabled
               FROM loans l
               LEFT JOIN members m ON m.id = l.member_id
               LEFT JOIN loan_rules r ON r.member_type = m.member_type
              WHERE l.id = ? FOR UPDATE',
            [$loanId]
        )->fetch();
        if (!$loan) {
            return 'Data peminjaman tidak ditemukan.';
        }
        if ($loan['status'] === 'kembali') {
            return 'Buku ini sudah dikembalikan.';
        }
        $fine = self::calculateFine(
            $loan['due_date'],
            date('Y-m-d'),
            (float) ($loan['fine_per_day'] ?? Config::get('loan.fine_per_day', 500)),
            (int) ($loan['fine_enabled'] ?? 1) === 1
        );
        $this->run("UPDATE loans SET status = 'kembali', return_date = CURRENT_DATE, fine = ? WHERE id = ?", [$fine, $loanId]);
        $this->run(
            "UPDATE loan_extensions SET status = 'rejected', rejection_reason = ?, processed_by = ?, decided_at = NOW() WHERE loan_id = ? AND status = 'pending'",
            ['Peminjaman dikembalikan sebelum permohonan diproses.', $processedBy, $loanId]
        );
        if ($loan['copy_id'] !== null) {
            $this->run("UPDATE book_copies SET status = 'tersedia' WHERE id = ? AND status = 'dipinjam'", [(int) $loan['copy_id']]);
        }
        $this->run('UPDATE books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE id = ?', [(int) $loan['book_id']]);
        return null;
    }

    public static function calculateFine(
        string $dueDate,
        string $returnDate,
        float $finePerDay = 500,
        bool $fineEnabled = true
    ): float
    {
        $late = (int) floor((strtotime($returnDate) - strtotime($dueDate)) / 86400);
        return $fineEnabled && $late > 0 ? $late * $finePerDay : 0.0;
    }

    private function memberBlockReason(array $member, array $rule, int $active, int $late): ?string
    {
        if (($member['status'] ?? '') !== 'aktif') {
            return 'Anggota tidak aktif.';
        }
        if (!empty($member['expires_at']) && $member['expires_at'] < date('Y-m-d')) {
            return 'Masa berlaku keanggotaan sudah berakhir.';
        }
        if (!empty($member['blocked_until']) && $member['blocked_until'] >= date('Y-m-d')) {
            return 'Keanggotaan diblokir sampai ' . date('d-m-Y', strtotime($member['blocked_until'])) . '.'
                . (!empty($member['blocked_reason']) ? ' ' . $member['blocked_reason'] : '');
        }
        if ((int) $rule['block_on_overdue'] === 1 && $late > 0) {
            return 'Anggota memiliki ' . $late . ' pinjaman yang melewati jatuh tempo.';
        }
        if ($active >= (int) $rule['max_active_loans']) {
            return 'Anggota telah mencapai batas ' . (int) $rule['max_active_loans'] . ' pinjaman aktif.';
        }
        return null;
    }
}
