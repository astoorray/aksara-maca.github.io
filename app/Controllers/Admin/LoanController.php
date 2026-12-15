<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Loan;
use App\Models\LoanReturnRequest;
use App\Models\LoanSetting;

final class LoanController extends Controller
{
    private Loan $loans;

    public function __construct()
    {
        $this->loans = new Loan();
    }

    public function handle(): void
    {
        $this->requireStaff();
        $action = (string) ($_GET['action'] ?? 'index');

        if ($this->isPost()) {
            $this->verifyCsrf();
            match ($action) {
                'store'  => $this->store(),
                'return' => $this->giveBack((int) ($_GET['id'] ?? 0)),
                'return-request' => $this->processReturnRequest(),
                default  => $this->notFound(),
            };
            return;
        }

        if ($action === 'lookup-member') {
            $this->lookupMember();
            return;
        }
        if ($action === 'lookup-copy') {
            $this->lookupCopy();
            return;
        }

        match ($action) {
            'index'  => $this->index(),
            'create' => $this->create(),
            default  => $this->notFound(),
        };
    }

    private function index(): void
    {
        $status = (string) ($_GET['status'] ?? '');
        $q      = trim((string) ($_GET['q'] ?? ''));
        $this->view('admin/loans/index', [
            'title'  => 'Peminjaman',
            'nav'    => 'loans',
            'rows'   => $this->loans->list($status, $q),
            'status' => $status,
            'q'      => $q,
            'finePerDay' => (float) Config::get('loan.fine_per_day', 500),
            'days' => (new LoanSetting())->days('loan_days', 7),
            'returnRequests' => (new LoanReturnRequest())->pendingRequests(),
        ], 'layouts/admin');
    }

    private function create(): void
    {
        $errors = Session::pullErrors();
        $this->view('admin/loans/form', [
            'title'   => 'Peminjaman baru',
            'nav'     => 'loans',
            'errors'  => $errors,
            'memberIdentity' => trim((string) ($_GET['member_identity'] ?? '')),
            'copyBarcode' => trim((string) ($_GET['copy_barcode'] ?? '')),
        ], 'layouts/admin');
        Session::clearOld();
    }

    private function store(): void
    {
        $in = $this->input();
        $barcodes = preg_split('/[\r\n,]+/', (string) ($in['copy_barcodes'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $result = $this->loans->borrowCopies($barcodes, (string) ($in['member_identity'] ?? ''), (int) Auth::id());
        if (isset($result['transaction_id'])) {
            Session::clearOld();
            $this->flash('success', 'Transaksi #' . $result['transaction_id'] . ' berhasil dicatat untuk ' . count($barcodes) . ' eksemplar.');
            $this->redirect('admin/loans.php?q=' . urlencode((string) $result['transaction_id']));
        }
        $this->flash('error', (string) ($result['error'] ?? 'Transaksi gagal disimpan.'));
        Session::flashInput($in);
        $this->redirect('admin/loans.php?action=create');
    }

    private function giveBack(int $id): void
    {
        $msg = $this->loans->giveBack($id, Auth::id());
        $msg === null
            ? $this->flash('success', 'Buku berhasil dikembalikan; status peminjaman dan ketersediaan eksemplar telah diperbarui.')
            : $this->flash('error', $msg);
        $this->redirect('admin/loans.php');
    }

    private function processReturnRequest(): void
    {
        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$requestId) {
            $this->flash('error', 'Pengajuan pengembalian tidak valid.');
            $this->redirect('admin/loans.php');
        }
        $decision = (string) ($_POST['decision'] ?? '');
        $note = trim((string) ($_POST['staff_note'] ?? ''));
        $message = (new LoanReturnRequest())->process((int) $requestId, (int) Auth::id(), $decision, $note);
        $message === null
            ? $this->flash('success', $decision === 'confirmed'
                ? 'Pengembalian dikonfirmasi; status pinjaman dan stok telah diperbarui.'
                : 'Pengajuan pengembalian ditolak; status pinjaman tetap tidak berubah.')
            : $this->flash('error', $message);
        $this->redirect('admin/loans.php');
    }

    private function lookupMember(): void
    {
        $identity = trim((string) ($_GET['q'] ?? ''));
        if (text_length($identity) > 100) {
            $this->respondJson(['found' => false, 'message' => 'Pencarian anggota maksimal 100 karakter.'], 400);
        }
        $members = $identity !== '' ? $this->loans->searchMembers($identity) : [];
        if (!$members) {
            $this->respondJson(['found' => false, 'message' => 'Anggota tidak ditemukan.'], 404);
        }
        $this->respondJson(['found' => true, 'members' => $members]);
    }

    private function lookupCopy(): void
    {
        $barcode = trim((string) ($_GET['q'] ?? ''));
        if ($barcode === '') {
            $this->respondJson(['found' => false, 'message' => 'Masukkan kode eksemplar.'], 400);
        }
        $memberId = filter_var($_GET['member_id'] ?? null, FILTER_VALIDATE_INT);
        if (isset($_GET['member_id']) && ($memberId === false || $memberId < 1)) {
            $this->respondJson(['found' => false, 'message' => 'Identitas anggota tidak valid.'], 400);
        }
        $copy = $this->loans->lookupCopy($barcode, $memberId !== false ? (int) $memberId : null);
        if ($copy === null) {
            $this->respondJson(['found' => false, 'message' => 'Eksemplar tidak ditemukan.'], 404);
        }
        $this->respondJson(['found' => true, 'copy' => $copy]);
    }

    private function respondJson(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
