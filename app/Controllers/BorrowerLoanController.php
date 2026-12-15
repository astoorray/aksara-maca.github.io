<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Models\Loan;
use App\Models\LoanExtension;

final class BorrowerLoanController extends Controller
{
    public function handle(): void
    {
        $this->requireUser();
        if ($this->isPost()) {
            $this->verifyCsrf();
            $this->requestExtension();
            return;
        }
        $this->index();
    }

    private function index(): void
    {
        $userId = (int) Auth::id();
        $extensions = new LoanExtension();
        $this->view('borrower/loans', [
            'title' => 'Peminjaman Saya — Aksara Maca',
            'active' => 'loans',
            'loans' => $extensions->loansForUser($userId),
            'report' => $extensions->reportForUser($userId),
            'requests' => $extensions->requestsForUser($userId),
            'popularBooks' => (new Loan())->popularBooks(3),
        ]);
    }

    private function requestExtension(): void
    {
        $loanId = filter_var($_POST['loan_id'] ?? null, FILTER_VALIDATE_INT);
        $days = filter_var($_POST['requested_days'] ?? null, FILTER_VALIDATE_INT);
        if (!$loanId || !$days) {
            $this->flash('error', 'Pilih transaksi dan jumlah hari perpanjangan yang valid.');
            $this->redirect('peminjaman-saya.php');
        }

        $message = (new LoanExtension())->request((int) Auth::id(), (int) $loanId, (int) $days);
        $message === null
            ? $this->flash('success', 'Pengajuan perpanjangan dikirim dan menunggu persetujuan petugas.')
            : $this->flash('error', $message);
        $this->redirect('peminjaman-saya.php');
    }
}
