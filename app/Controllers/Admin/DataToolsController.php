<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\FormToken;
use App\Core\Session;
use App\Models\Book;
use App\Models\Loan;
use App\Models\Member;
use App\Services\DataImportService;
use App\Services\SpreadsheetFile;
use OpenSpout\Common\Exception\SpoutException;
use RuntimeException;

final class DataToolsController extends Controller
{
    private const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
    private const PREVIEW_SESSION_KEY = 'data_tools_preview';
    private const RESULT_SESSION_KEY = 'data_tools_result';
    private const TOKEN_SCOPE = 'data-tools-import';

    public function handle(): void
    {
        $this->requireStaff();
        $action = (string) ($_GET['action'] ?? 'index');

        if ($this->isPost()) {
            $this->verifyCsrf();
            match ($action) {
                'preview' => $this->preview(),
                'import' => $this->import(),
                'discard' => $this->discardPreview(),
                default => $this->notFound(),
            };
            return;
        }

        match ($action) {
            'index' => $this->index(),
            'template' => $this->template(),
            'export' => $this->export(),
            default => $this->notFound(),
        };
    }

    private function index(): void
    {
        $section = (string) ($_GET['section'] ?? 'all');
        if (!in_array($section, ['all', 'books', 'members', 'reports'], true)) {
            $this->notFound();
        }

        $preview = Session::get(self::PREVIEW_SESSION_KEY);
        $result = Session::get(self::RESULT_SESSION_KEY);
        if (is_array($result) && ($section === 'all' || $section === ($result['dataset'] ?? ''))) {
            Session::forget(self::RESULT_SESSION_KEY);
        }

        [$title, $nav] = match ($section) {
            'books' => ['Import / Export Buku', 'book-data-tools'],
            'members' => ['Import / Export Anggota', 'member-data-tools'],
            'reports' => ['Laporan', 'reports'],
            default => ['Import / Export Data', 'data-tools'],
        };
        $this->view('admin/data-tools/index', [
            'title' => $title,
            'nav' => $nav,
            'section' => $section,
            'preview' => is_array($preview) ? $preview : null,
            'result' => is_array($result) ? $result : null,
        ], 'layouts/admin');
    }

    private function preview(): void
    {
        Session::forget(self::PREVIEW_SESSION_KEY);
        $dataset = (string) ($_POST['dataset'] ?? '');
        if (!in_array($dataset, ['books', 'members'], true)) {
            $this->flash('error', 'Jenis data impor tidak valid.');
            $this->redirect('admin/data-tools.php');
        }
        $returnPath = $this->sectionPath($dataset);

        $upload = $_FILES['data_file'] ?? null;
        if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'], $upload['name'], $upload['size'])) {
            $this->flash('error', 'Pilih berkas CSV atau XLSX untuk diperiksa.');
            $this->redirect($returnPath);
        }
        if ((int) $upload['error'] !== UPLOAD_ERR_OK) {
            $this->flash('error', $this->uploadErrorMessage((int) $upload['error']));
            $this->redirect($returnPath);
        }

        $extension = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, ['csv', 'xlsx', 'xls'], true)) {
            $this->flash('error', 'Format berkas harus CSV (.csv), Excel lama (.xls), atau Excel (.xlsx).');
            $this->redirect($returnPath);
        }
        if ((int) $upload['size'] < 1 || (int) $upload['size'] > self::MAX_UPLOAD_BYTES) {
            $this->flash('error', 'Ukuran berkas harus lebih dari 0 dan maksimal 5 MB.');
            $this->redirect($returnPath);
        }
        if (!is_uploaded_file((string) $upload['tmp_name'])) {
            $this->flash('error', 'Berkas unggahan tidak dapat diverifikasi. Silakan pilih ulang berkas.');
            $this->redirect($returnPath);
        }

        try {
            $parsed = SpreadsheetFile::readFirstSheet((string) $upload['tmp_name'], $extension);
            $preview = (new DataImportService())->preview($dataset, $parsed);
        } catch (RuntimeException | SpoutException $error) {
            $this->flash('error', 'Berkas tidak dapat diproses: ' . $error->getMessage());
            $this->redirect($returnPath);
        }

        $preview['dataset'] = $dataset;
        $preview['format'] = $extension;
        $preview['token'] = FormToken::issue(self::TOKEN_SCOPE);
        Session::set(self::PREVIEW_SESSION_KEY, $preview);
        $this->redirect($returnPath);
    }

    private function import(): void
    {
        $preview = Session::get(self::PREVIEW_SESSION_KEY);
        $section = is_array($preview) && in_array($preview['dataset'] ?? '', ['books', 'members'], true)
            ? (string) $preview['dataset']
            : 'all';
        if (!is_array($preview)
            || !in_array($preview['dataset'] ?? '', ['books', 'members'], true)
            || !FormToken::consume(self::TOKEN_SCOPE, $_POST['submission_token'] ?? null)
        ) {
            $this->flash('warning', 'Pratinjau impor sudah kedaluwarsa atau sudah diproses. Unggah ulang untuk melanjutkan.');
            $this->redirect($this->sectionPath($section));
        }

        Session::forget(self::PREVIEW_SESSION_KEY);
        $validRows = is_array($preview['valid_rows'] ?? null) ? $preview['valid_rows'] : [];
        $failedRows = is_array($preview['failed_rows'] ?? null) ? $preview['failed_rows'] : [];
        $imported = 0;
        if ($validRows) {
            $result = (new DataImportService())->import((string) $preview['dataset'], $validRows);
            $imported = (int) $result['imported'];
            $failedRows = array_merge($failedRows, $result['failed_rows']);
        }

        Session::set(self::RESULT_SESSION_KEY, [
            'dataset' => $preview['dataset'],
            'total' => (int) ($preview['total'] ?? count($validRows) + count($failedRows)),
            'imported' => $imported,
            'failed_rows' => $failedRows,
        ]);
        $datasetLabel = $preview['dataset'] === 'books' ? 'buku' : 'anggota';
        $failedCount = count($failedRows);
        if ($imported > 0 && $failedCount === 0) {
            $this->flash('success', $imported . ' ' . $datasetLabel . ' telah ditambahkan.');
        } elseif ($imported > 0) {
            $this->flash(
                'warning',
                $imported . ' ' . $datasetLabel . ' berhasil ditambahkan; ' . $failedCount . ' baris gagal. Lihat rincian hasil impor.'
            );
        } elseif ($failedCount > 0) {
            $this->flash(
                'error',
                'Tidak ada ' . $datasetLabel . ' yang berhasil ditambahkan; ' . $failedCount . ' baris gagal. Lihat alasan pada hasil impor.'
            );
        } else {
            $this->flash('warning', 'Tidak ada data ' . $datasetLabel . ' yang dapat diimpor.');
        }
        $this->redirect($this->sectionPath((string) $preview['dataset']));
    }

    private function discardPreview(): void
    {
        $preview = Session::get(self::PREVIEW_SESSION_KEY);
        $section = is_array($preview) && in_array($preview['dataset'] ?? '', ['books', 'members'], true)
            ? (string) $preview['dataset']
            : 'all';
        Session::forget(self::PREVIEW_SESSION_KEY);
        $this->flash('success', 'Pratinjau impor dibatalkan; tidak ada data yang disimpan.');
        $this->redirect($this->sectionPath($section));
    }

    private function template(): void
    {
        $dataset = (string) ($_GET['dataset'] ?? '');
        $format = $this->safeFormat((string) ($_GET['format'] ?? ''));
        if (!in_array($dataset, ['books', 'members'], true) || $format === null) {
            $this->notFound();
        }

        $name = $dataset === 'books' ? 'buku' : 'anggota';
        SpreadsheetFile::download(
            'template-impor-' . $name . '.' . $format,
            $format,
            [[
                'name' => $dataset === 'books' ? 'Template Buku' : 'Template Anggota',
                'headers' => DataImportService::headers($dataset),
                'rows' => [],
            ]]
        );
    }

    private function export(): void
    {
        $dataset = (string) ($_GET['dataset'] ?? '');
        $format = $this->safeFormat((string) ($_GET['format'] ?? ''));
        $book = new Book();
        $sheets = [];
        $filename = '';

        if ($dataset === 'collection' && $format === 'xlsx') {
            $sheets = $this->collectionSheets($book);
            $filename = 'koleksi-aksara-maca.xlsx';
        } elseif ($dataset === 'bibliography' && $format === 'csv') {
            $sheets = [$this->collectionSheets($book)[0]];
            $filename = 'bibliografi-buku.csv';
        } elseif ($dataset === 'copies' && $format === 'csv') {
            $sheets = [$this->collectionSheets($book)[1]];
            $filename = 'inventaris-eksemplar.csv';
        } elseif ($dataset === 'members' && $format !== null) {
            $members = new Member();
            $sheets = [[
                'name' => 'Anggota',
                'headers' => DataImportService::headers('members'),
                'rows' => $members->exportRows(),
            ]];
            $filename = 'anggota-aksara-maca.' . $format;
        } elseif ($dataset === 'loans' && $format !== null) {
            $sheets = $this->loanReportSheets();
            if ($format === 'csv') {
                $sheets = [$sheets[0]];
            }
            $filename = 'laporan-peminjaman.' . $format;
        } else {
            $this->notFound();
        }

        SpreadsheetFile::download($filename, (string) $format, $sheets);
    }

    private function collectionSheets(Book $book): array
    {
        return [
            [
                'name' => 'Bibliografi',
                'headers' => DataImportService::headers('books'),
                'rows' => $book->exportBibliography(),
            ],
            [
                'name' => 'Eksemplar',
                'headers' => ['ID buku', 'Judul', 'Penulis', 'Nomor eksemplar', 'Barcode', 'Status', 'Lokasi rak'],
                'rows' => $book->exportCopies(),
            ],
        ];
    }

    private function loanReportSheets(): array
    {
        $loan = new Loan();
        $rows = (static function () use ($loan): \Generator {
            foreach ($loan->exportRows() as $row) {
                [$transactionId, $loanDate, $dueDate, $returnDate, $fine, $status, $bookTitle, $memberCode, $memberName, $barcode, $overdue] = $row;
                $label = $status === 'kembali' ? 'Dikembalikan' : ((int) $overdue === 1 ? 'Terlambat' : 'Dipinjam');
                yield [$transactionId, $loanDate, $dueDate, $returnDate, $fine, $label, $bookTitle, $memberCode, $memberName, $barcode];
            }
        })();
        $stats = $loan->stats();
        $total = $loan->count();
        $active = (int) ($stats['active'] ?? 0);

        return [
            [
                'name' => 'Peminjaman',
                'headers' => ['ID transaksi', 'Tanggal pinjam', 'Jatuh tempo', 'Tanggal kembali', 'Denda', 'Status', 'Judul buku', 'Kode anggota', 'Nama anggota', 'Barcode eksemplar'],
                'rows' => $rows,
            ],
            [
                'name' => 'Ringkasan',
                'headers' => ['Metrik', 'Jumlah'],
                'rows' => [
                    ['Total transaksi', $total],
                    ['Sedang dipinjam', $active],
                    ['Terlambat', (int) ($stats['overdue'] ?? 0)],
                    ['Dikembalikan', max(0, $total - $active)],
                    ['Akumulasi denda', (float) ($stats['fines'] ?? 0)],
                ],
            ],
        ];
    }

    private function safeFormat(string $format): ?string
    {
        return in_array($format, ['csv', 'xlsx'], true) ? $format : null;
    }

    private function sectionPath(string $section): string
    {
        return in_array($section, ['books', 'members'], true)
            ? 'admin/data-tools.php?section=' . $section
            : 'admin/data-tools.php';
    }

    private function uploadErrorMessage(int $error): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Berkas melebihi batas ukuran unggah server.',
            UPLOAD_ERR_PARTIAL => 'Berkas hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Pilih berkas CSV atau XLSX terlebih dahulu.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan berkas sementara.',
            UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh konfigurasi server.',
            default => 'Terjadi kesalahan saat mengunggah berkas.',
        };
    }
}
