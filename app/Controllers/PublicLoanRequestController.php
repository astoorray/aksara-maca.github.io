<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\LoanExtension;
use App\Models\LoanReturnRequest;
use App\Models\LoanSetting;

final class PublicLoanRequestController extends Controller
{
    public function handle(): void
    {
        if ($this->isPost()) {
            $this->verifyCsrf();
            $this->submit();
            return;
        }

        $settings = new LoanSetting();
        $rules = $settings->rules();
        $maxDays = $rules
            ? max(array_map(static fn(array $rule): int => (int) $rule['max_extension_days'], $rules))
            : $settings->days('max_extension_days', 14);
        $errors = Session::pullErrors();
        $this->view('borrower/loan-requests', [
            'title' => 'Pengajuan Peminjaman — Aksara Maca',
            'active' => '',
            'errors' => $errors,
            'maxExtensionDays' => max(1, $maxDays),
        ]);
        Session::clearOld();
    }

    private function submit(): void
    {
        $input = $this->input();
        $type = (string) ($input['request_type'] ?? '');
        $prefix = $type === 'extension' ? 'extension_' : 'return_';
        $values = [
            'name' => trim((string) ($input[$prefix . 'name'] ?? '')),
            'member_code' => trim((string) ($input[$prefix . 'member_code'] ?? '')),
            'contact' => trim((string) ($input[$prefix . 'contact'] ?? '')),
            'book_title' => trim((string) ($input[$prefix . 'book_title'] ?? '')),
            'copy_barcode' => trim((string) ($input[$prefix . 'copy_barcode'] ?? '')),
            'loan_date' => trim((string) ($input[$prefix . 'loan_date'] ?? '')),
            'due_date' => trim((string) ($input[$prefix . 'due_date'] ?? '')),
            'reason' => trim((string) ($input[$prefix . 'reason'] ?? '')),
        ];
        if ($type === 'extension') {
            $values['requested_days'] = filter_var($input['requested_days'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        }
        $errors = $this->validate($values, $type);
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect('permohonan-layanan.php?form=' . ($type === 'return' ? 'return' : 'extension'));
        }

        $message = $type === 'extension'
            ? (new LoanExtension())->requestPublic($values)
            : (new LoanReturnRequest())->submit($values);
        if ($message !== null) {
            $this->flash('error', $message);
            Session::flashInput($input, []);
            $this->redirect('permohonan-layanan.php?form=' . ($type === 'return' ? 'return' : 'extension'));
        }

        $this->flash(
            'success',
            $type === 'extension'
                ? 'Pengajuan perpanjangan berhasil dikirim dan menunggu persetujuan petugas. Jatuh tempo belum berubah.'
                : 'Pengajuan pengembalian berhasil dikirim. Status buku baru berubah setelah petugas mengonfirmasi penerimaan.'
        );
        $this->redirect('permohonan-layanan.php');
    }

    private function validate(array $values, string $type): array
    {
        $errors = [];
        foreach ([
            'name' => ['Nama lengkap', 100],
            'member_code' => ['Nomor anggota', 20],
            'contact' => ['Nomor telepon atau email', 120],
            'book_title' => ['Judul buku', 200],
            'copy_barcode' => ['Kode eksemplar', 40],
            'reason' => ['Alasan', 500],
        ] as $field => [$label, $max]) {
            $errorKey = ($type === 'return' ? 'return_' : 'extension_') . $field;
            if ($field !== 'copy_barcode' && $field !== 'reason' && $values[$field] === '') {
                $errors[$errorKey] = $label . ' wajib diisi.';
            } elseif (text_length((string) $values[$field]) > $max) {
                $errors[$errorKey] = $label . ' maksimal ' . $max . ' karakter.';
            }
        }

        $contact = (string) $values['contact'];
        if ($contact !== '' && !filter_var($contact, FILTER_VALIDATE_EMAIL)) {
            $digits = preg_replace('/\D+/', '', $contact) ?? '';
            if (!preg_match('/^\+?[0-9()\s.-]{8,25}$/', $contact) || strlen($digits) < 8) {
                $errors[($type === 'return' ? 'return_' : 'extension_') . 'contact'] = 'Masukkan alamat email yang valid atau nomor telepon minimal 8 digit.';
            }
        }

        foreach (['loan_date' => 'Tanggal peminjaman', 'due_date' => 'Tanggal jatuh tempo'] as $field => $label) {
            if (!$this->validDate((string) $values[$field])) {
                $errors[($type === 'return' ? 'return_' : 'extension_') . $field] = $label . ' tidak valid.';
            }
        }
        if ($this->validDate((string) $values['loan_date']) && $this->validDate((string) $values['due_date'])
            && $values['loan_date'] > $values['due_date']) {
            $errors[($type === 'return' ? 'return_' : 'extension_') . 'loan_date'] = 'Tanggal peminjaman tidak boleh setelah tanggal jatuh tempo.';
        }
        if ($type === 'extension' && (int) ($values['requested_days'] ?? 0) < 1) {
            $errors['requested_days'] = 'Pilih jumlah hari perpanjangan yang valid.';
        }
        if (!in_array($type, ['extension', 'return'], true)) {
            $errors['request_type'] = 'Jenis pengajuan tidak valid.';
        }
        return $errors;
    }

    private function validDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
