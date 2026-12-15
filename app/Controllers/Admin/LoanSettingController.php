<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\LoanSetting;

final class LoanSettingController extends Controller
{
    public function handle(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->verifyCsrf();
            $this->save();
            return;
        }
        $settings = new LoanSetting();
        $this->view('admin/loan-settings/index', [
            'title' => 'Pengaturan Peminjaman',
            'nav' => 'loan-settings',
            'days' => $settings->days('loan_days', 7),
            'maxExtensionDays' => $settings->days('max_extension_days', 14),
            'maxExtensionsPerLoan' => $settings->days('max_extensions_per_loan', 1),
            'errors' => Session::pullErrors(),
        ], 'layouts/admin');
        Session::clearOld();
    }

    private function save(): void
    {
        $input = $this->input();
        $validator = Validator::make($input, [
            'days' => 'required|int',
            'max_extension_days' => 'required|int',
            'max_extensions_per_loan' => 'required|int',
        ], [
            'days' => 'Durasi peminjaman',
            'max_extension_days' => 'Batas hari perpanjangan',
            'max_extensions_per_loan' => 'Batas jumlah perpanjangan',
        ]);
        $errors = $validator->errors();
        $days = filter_var($input['days'] ?? null, FILTER_VALIDATE_INT);
        if ($days === false || $days < 1 || $days > 365) {
            $errors['days'] = 'Durasi harus antara 1 sampai 365 hari.';
        }
        $maxExtensionDays = filter_var($input['max_extension_days'] ?? null, FILTER_VALIDATE_INT);
        if ($maxExtensionDays === false || $maxExtensionDays < 1 || $maxExtensionDays > 30) {
            $errors['max_extension_days'] = 'Batas perpanjangan harus antara 1 sampai 30 hari.';
        }
        $maxExtensionsPerLoan = filter_var($input['max_extensions_per_loan'] ?? null, FILTER_VALIDATE_INT);
        if ($maxExtensionsPerLoan === false || $maxExtensionsPerLoan < 1 || $maxExtensionsPerLoan > 5) {
            $errors['max_extensions_per_loan'] = 'Batas perpanjangan harus antara 1 sampai 5 kali.';
        }
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect('admin/loan-settings.php');
        }

        (new LoanSetting())->setPolicy((int) $days, (int) $maxExtensionDays, (int) $maxExtensionsPerLoan);
        Session::clearOld();
        $this->flash('success', 'Durasi pinjaman dan kebijakan perpanjangan berhasil disimpan. Durasi dasar hanya berlaku untuk transaksi baru.');
        $this->redirect('admin/loan-settings.php');
    }
}
