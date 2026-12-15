<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Stocktake;
use App\Services\SpreadsheetFile;
use DateTimeImmutable;

final class StocktakeController extends Controller
{
    public function handle(): void
    {
        $this->requireStaff();
        $action = (string) ($_GET['action'] ?? 'index');

        if ($this->isPost()) {
            $this->verifyCsrf();
            match ($action) {
                'create' => $this->create(),
                'scan' => $this->scan(),
                'complete' => $this->complete(),
                default => $this->notFound(),
            };
            return;
        }

        match ($action) {
            'index' => $this->index(),
            'show' => $this->show(),
            'export' => $this->export(),
            default => $this->notFound(),
        };
    }

    private function index(): void
    {
        $this->view('admin/stocktake/index', [
            'title' => 'Stock Opname',
            'nav' => 'stocktake',
            'sessions' => (new Stocktake())->sessions(),
            'errors' => Session::pullErrors(),
        ], 'layouts/admin');
        Session::clearOld();
    }

    private function show(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $this->notFound();
        }

        $stocktake = new Stocktake();
        $session = $stocktake->findSession((int) $id);
        if (!$session) {
            $this->notFound();
        }

        $this->view('admin/stocktake/show', [
            'title' => 'Detail Stock Opname',
            'nav' => 'stocktake',
            'session' => $session,
            'summary' => $stocktake->summary((int) $id),
            'items' => $stocktake->items((int) $id),
        ], 'layouts/admin');
    }

    private function create(): void
    {
        $input = $this->input();
        $validator = Validator::make($input, [
            'name' => 'required|max:120',
            'period_start' => 'required|date',
            'period_end' => 'required|date',
        ], [
            'name' => 'Nama sesi',
            'period_start' => 'Tanggal mulai',
            'period_end' => 'Tanggal selesai',
        ]);
        $errors = $validator->errors();
        foreach (['period_start', 'period_end'] as $field) {
            $dateValue = (string) ($input[$field] ?? '');
            if ($dateValue !== '' && !$this->isIsoDate($dateValue)) {
                $errors[$field] = 'Tanggal harus valid dan menggunakan format YYYY-MM-DD.';
            }
        }
        if (!$errors && $input['period_start'] > $input['period_end']) {
            $errors['period_end'] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
        }

        if ($errors) {
            Session::flashInput($input, $errors);
            $this->flash('error', reset($errors));
            $this->redirect('admin/stock-opname.php');
        }

        $id = (new Stocktake())->createSession($input, (int) Auth::id());
        Session::clearOld();
        $this->flash('success', 'Sesi stock opname dibuat. Status katalog dan eksemplar tidak diubah.');
        $this->redirect('admin/stock-opname.php?action=show&id=' . $id);
    }

    private function scan(): void
    {
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        $barcode = trim((string) ($_POST['barcode'] ?? ''));
        $result = (string) ($_POST['result'] ?? '');
        $note = trim((string) ($_POST['notes'] ?? ''));
        $returnTo = $sessionId && $sessionId > 0
            ? 'admin/stock-opname.php?action=show&id=' . (int) $sessionId
            : 'admin/stock-opname.php';

        if (!$sessionId || $sessionId < 1 || $barcode === '' || text_length($barcode) > 40) {
            $this->flash('error', 'Masukkan barcode valid (maksimal 40 karakter).');
            $this->redirect($returnTo);
        }
        if (!in_array($result, ['found', 'mismatch'], true)) {
            $this->flash('error', 'Pilih hasil pemeriksaan yang valid.');
            $this->redirect($returnTo);
        }
        if ($result === 'mismatch' && $note === '') {
            $this->flash('error', 'Catatan wajib diisi jika ditemukan ketidaksesuaian.');
            $this->redirect($returnTo);
        }
        if (text_length($note) > 500) {
            $this->flash('error', 'Catatan maksimal 500 karakter.');
            $this->redirect($returnTo);
        }

        $outcome = (new Stocktake())->recordScan((int) $sessionId, $barcode, $result, $note, (int) Auth::id());
        if (isset($outcome['error'])) {
            $this->flash('error', (string) $outcome['error']);
        } elseif ($outcome['result'] === 'mismatch') {
            $this->flash('warning', (string) $outcome['message']);
        } else {
            $this->flash('success', (string) $outcome['message']);
        }
        $this->redirect($returnTo);
    }

    private function complete(): void
    {
        $sessionId = filter_var($_POST['session_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$sessionId || $sessionId < 1) {
            $this->flash('error', 'Sesi stock opname tidak valid.');
            $this->redirect('admin/stock-opname.php');
        }

        $message = (new Stocktake())->completeSession((int) $sessionId, (int) Auth::id());
        $message === null
            ? $this->flash('success', 'Sesi ditutup. Eksemplar yang belum dipindai ditandai “Tidak ditemukan” hanya pada laporan stock opname; status koleksi tidak berubah.')
            : $this->flash('error', $message);
        $this->redirect('admin/stock-opname.php?action=show&id=' . (int) $sessionId);
    }

    private function export(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $format = (string) ($_GET['format'] ?? '');
        if ($id === false || $id < 1 || !in_array($format, ['csv', 'xlsx'], true)) {
            $this->notFound();
        }

        $stocktake = new Stocktake();
        $session = $stocktake->findSession((int) $id);
        if (!$session) {
            $this->notFound();
        }
        $summary = $stocktake->summary((int) $id);
        $detailSheet = [
            'name' => 'Hasil Pemeriksaan',
            'headers' => ['Barcode', 'Judul', 'Nomor eksemplar', 'Status saat sesi dimulai', 'Hasil stock opname', 'Catatan', 'Diperiksa oleh', 'Waktu pemeriksaan'],
            'rows' => $stocktake->reportRows((int) $id),
        ];
        $summarySheet = [
            'name' => 'Ringkasan',
            'headers' => ['Informasi', 'Nilai'],
            'rows' => [
                ['Nama sesi', $session['name']],
                ['Periode', $session['period_start'] . ' – ' . $session['period_end']],
                ['Status sesi', $session['status'] === 'open' ? 'Berlangsung' : 'Selesai'],
                ['Total eksemplar dalam snapshot', (int) $summary['expected_total']],
                ['Ditemukan', (int) $summary['found_total']],
                ['Ketidaksesuaian pada eksemplar', (int) $summary['mismatch_total']],
                ['Tidak ditemukan (laporan saja)', (int) $summary['not_found_total']],
                ['Belum diperiksa', (int) $summary['pending_total']],
                ['Tidak diperiksa karena dipinjam', (int) $summary['not_assessed_total']],
                ['Barcode di luar snapshot', (int) $summary['out_of_scope_total']],
                ['Dibuat oleh', $session['creator_name'] ?? '—'],
            ],
        ];

        $sheets = $format === 'csv' ? [$detailSheet] : [$summarySheet, $detailSheet];
        SpreadsheetFile::download('laporan-stock-opname-' . (int) $id . '.' . $format, $format, $sheets);
    }

    private function isIsoDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
    }
}
