<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class LoanReturnRequest extends Model
{
    protected string $table = 'loan_return_requests';
    protected array $fillable = [
        'loan_id', 'requester_name', 'requester_contact', 'request_reason',
        'status', 'processed_by', 'staff_note', 'decided_at',
    ];

    public function submit(array $input): ?string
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
                'SELECT l.id, l.status, m.name, m.email, m.phone, m.status AS member_status,
                        m.expires_at, b.title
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
                    ? 'Transaksi cocok lebih dari satu. Masukkan kode eksemplar agar pengajuan dapat dikenali.'
                    : 'Transaksi pinjaman aktif tidak ditemukan. Periksa kembali data anggota, buku, barcode, dan tanggal.');
            }
            $loan = $loans[0];
            if (!$this->contactMatches((string) $input['contact'], (string) ($loan['email'] ?? ''), (string) ($loan['phone'] ?? ''))) {
                throw new \DomainException('Kontak yang dimasukkan tidak sesuai dengan data anggota terdaftar.');
            }
            if ($loan['member_status'] !== 'aktif' || (!empty($loan['expires_at']) && $loan['expires_at'] < date('Y-m-d'))) {
                throw new \DomainException('Status atau masa berlaku keanggotaan tidak memenuhi syarat pengajuan.');
            }
            if ((int) $this->run(
                "SELECT COUNT(*) FROM loan_return_requests WHERE loan_id = ? AND status = 'pending'",
                [(int) $loan['id']]
            )->fetchColumn() > 0) {
                throw new \DomainException('Pengajuan pengembalian untuk transaksi ini sedang menunggu konfirmasi petugas.');
            }

            $this->create([
                'loan_id' => (int) $loan['id'],
                'requester_name' => trim((string) $input['name']),
                'requester_contact' => trim((string) $input['contact']),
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

    public function pendingRequests(): array
    {
        return $this->run(
            "SELECT r.*, l.loan_date, l.due_date, l.status AS loan_status,
                    m.member_code, b.title AS book_title, c.barcode AS copy_barcode
               FROM loan_return_requests r
               JOIN loans l ON l.id = r.loan_id
               JOIN members m ON m.id = l.member_id
               JOIN books b ON b.id = l.book_id
               LEFT JOIN book_copies c ON c.id = l.copy_id
              WHERE r.status = 'pending'
              ORDER BY r.created_at ASC, r.id ASC"
        )->fetchAll();
    }

    public function process(int $requestId, int $staffId, string $decision, string $note = ''): ?string
    {
        if (!in_array($decision, ['confirmed', 'rejected'], true)) {
            return 'Keputusan pengembalian tidak valid.';
        }
        if (text_length($note) > 500) {
            return 'Catatan petugas maksimal 500 karakter.';
        }

        $this->db->beginTransaction();
        try {
            $request = $this->run('SELECT * FROM loan_return_requests WHERE id = ? FOR UPDATE', [$requestId])->fetch();
            if (!$request || $request['status'] !== 'pending') {
                throw new \DomainException('Pengajuan tidak ditemukan atau sudah diproses.');
            }
            if ($decision === 'confirmed') {
                $message = (new Loan())->giveBackWithinTransaction((int) $request['loan_id'], $staffId);
                if ($message !== null) {
                    throw new \DomainException($message);
                }
            }
            $this->run(
                'UPDATE loan_return_requests SET status = ?, processed_by = ?, staff_note = ?, decided_at = NOW() WHERE id = ?',
                [$decision, $staffId, $note !== '' ? $note : null, $requestId]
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

    private function contactMatches(string $contact, string $email, string $phone): bool
    {
        if (filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            return $email !== '' && strcasecmp(trim($contact), trim($email)) === 0;
        }
        $digits = preg_replace('/\D+/', '', $contact) ?? '';
        $storedDigits = preg_replace('/\D+/', '', $phone) ?? '';
        return strlen($digits) >= 8 && $digits === $storedDigits;
    }
}
