<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\LoanExtension;
use App\Models\LoanSetting;

final class RenewalController extends Controller
{
    public function handle(): void
    {
        $this->requireStaff();
        if ($this->isPost()) {
            $this->verifyCsrf();
            if (Auth::isAdmin()) {
                $this->flash('error', 'Akses ditolak. Keputusan perpanjangan hanya dapat diproses petugas.');
                $this->redirect('admin/extensions.php');
            }
            $this->process();
            return;
        }

        $status = (string) ($_GET['status'] ?? '');
        $this->view('admin/extensions/index', [
            'title' => 'Permohonan Perpanjangan',
            'nav' => 'extensions',
            'rows' => (new LoanExtension())->requests($status),
            'status' => $status,
            'canProcess' => (Auth::user()['role'] ?? '') === 'petugas',
            'maxApprovalDays' => (new LoanSetting())->days('max_extension_days', 14),
        ], 'layouts/admin');
    }

    private function process(): void
    {
        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        $decision = (string) ($_POST['decision'] ?? '');
        if (!$requestId) {
            $this->flash('error', 'Permohonan tidak valid.');
            $this->redirect('admin/extensions.php');
        }
        $approvedDays = (int) ($_POST['approved_days'] ?? 0);
        $reason = trim((string) ($_POST['rejection_reason'] ?? ''));
        $message = (new LoanExtension())->process((int) $requestId, (int) Auth::id(), $decision, $approvedDays, $reason);
        $message === null
            ? $this->flash('success', $decision === 'approved' ? 'Perpanjangan disetujui; jatuh tempo telah diperbarui.' : 'Permohonan ditolak.')
            : $this->flash('error', $message);
        $this->redirect('admin/extensions.php');
    }
}
