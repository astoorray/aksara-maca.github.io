<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\JournalArticle;

final class JournalArticleController extends Controller
{
    public function handle(): void
    {
        $this->requireStaff();
        $action = (string) ($_GET['action'] ?? 'index');
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $id = $id === false ? 0 : (int) $id;

        if ($this->isPost()) {
            $this->verifyCsrf();
            match ($action) {
                'store' => $this->store(),
                'update' => $this->update($id),
                'destroy' => $this->destroy($id),
                default => $this->notFound(),
            };
            return;
        }

        match ($action) {
            'index' => $this->index(),
            'create' => $this->form(null),
            'edit' => $this->form((new JournalArticle())->find($id) ?? $this->notFound()),
            default => $this->notFound(),
        };
    }

    private function index(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $this->view('admin/journals/index', [
            'title' => 'Input Jurnal',
            'nav' => 'journals',
            'q' => $query,
            'rows' => (new JournalArticle())->adminSearch($query),
        ], 'layouts/admin');
    }

    private function form(?array $record): void
    {
        $this->view('admin/journals/form', [
            'title' => $record ? 'Ubah artikel jurnal' : 'Tambah artikel jurnal',
            'nav' => 'journals',
            'record' => $record,
            'errors' => Session::pullErrors(),
        ], 'layouts/admin');
        Session::clearOld();
    }

    private function store(): void
    {
        $input = $this->input();
        $errors = $this->validate($input);
        $upload = $this->validatePdfUpload();
        if ($upload !== null) {
            $errors['pdf_file'] = $upload;
        }
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect('admin/journals.php?action=create');
        }

        $model = new JournalArticle();
        $id = $model->create($this->prepare($input, null, $this->storePdfUpload()));
        if ($id < 1) {
            throw new \RuntimeException('Artikel jurnal gagal disimpan.');
        }
        Session::clearOld();
        $this->flash('success', 'Artikel jurnal berhasil ditambahkan.');
        $this->redirect('admin/journals.php');
    }

    private function update(int $id): void
    {
        $model = new JournalArticle();
        $record = $model->find($id) ?? $this->notFound();
        $input = $this->input();
        $errors = $this->validate($input);
        $upload = $this->validatePdfUpload();
        if ($upload !== null) {
            $errors['pdf_file'] = $upload;
        }
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect('admin/journals.php?action=edit&id=' . $id);
        }

        $pdfFile = $record['pdf_file'];
        if ($this->hasPdfUpload()) {
            $pdfFile = $this->storePdfUpload();
        } elseif (!empty($input['remove_pdf'])) {
            $pdfFile = null;
        }
        $model->update($id, $this->prepare($input, $record, $pdfFile));
        if ($pdfFile !== $record['pdf_file']) {
            $this->deleteStoredPdf($record['pdf_file']);
        }
        Session::clearOld();
        $this->flash('success', 'Artikel jurnal berhasil diperbarui.');
        $this->redirect('admin/journals.php');
    }

    private function destroy(int $id): void
    {
        $model = new JournalArticle();
        $record = $model->find($id) ?? $this->notFound();
        $model->delete($id);
        $this->deleteStoredPdf($record['pdf_file']);
        $this->flash('success', 'Artikel jurnal berhasil dihapus.');
        $this->redirect('admin/journals.php');
    }

    private function validate(array $input): array
    {
        $rules = [
            'title' => 'required|max:255',
            'author' => 'required|max:255',
            'journal_name' => 'required|max:200',
            'volume' => 'max:30',
            'issue' => 'max:30',
            'publication_year' => 'required|int',
            'issn' => 'max:20',
            'pages' => 'max:40',
            'doi' => 'max:255',
            'abstract' => 'max:20000',
            'keywords' => 'max:500',
            'language' => 'max:60',
            'publisher' => 'max:200',
            'article_url' => 'max:2048',
            'status' => 'required|in:draft,published',
        ];
        $labels = [
            'title' => 'Judul artikel',
            'author' => 'Nama penulis',
            'journal_name' => 'Nama jurnal',
            'publication_year' => 'Tahun terbit',
            'article_url' => 'URL artikel',
            'status' => 'Status publikasi',
        ];
        $errors = Validator::make($input, $rules, $labels)->errors();
        $year = filter_var($input['publication_year'] ?? null, FILTER_VALIDATE_INT);
        if ($year !== false && ($year < 1000 || $year > (int) date('Y') + 1)) {
            $errors['publication_year'] = 'Tahun terbit harus antara 1000 dan tahun depan.';
        }
        $doi = trim((string) ($input['doi'] ?? ''));
        if ($doi !== '' && !preg_match('~^(?:https?://(?:dx\.)?doi\.org/)?10\.\d{4,9}/\S+$~i', $doi)) {
            $errors['doi'] = 'Format DOI tidak valid.';
        }
        $url = trim((string) ($input['article_url'] ?? ''));
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) {
            $errors['article_url'] = 'URL artikel harus menggunakan alamat HTTP atau HTTPS yang valid.';
        }
        return $errors;
    }

    private function prepare(array $input, ?array $record, ?string $pdfFile): array
    {
        $nullable = static fn(string $key): ?string => trim((string) ($input[$key] ?? '')) !== '' ? trim((string) $input[$key]) : null;
        return [
            'title' => trim($input['title']),
            'author' => trim($input['author']),
            'journal_name' => trim($input['journal_name']),
            'volume' => $nullable('volume'),
            'issue' => $nullable('issue'),
            'publication_year' => (int) $input['publication_year'],
            'issn' => $nullable('issn'),
            'pages' => $nullable('pages'),
            'doi' => $nullable('doi'),
            'abstract' => $nullable('abstract'),
            'keywords' => $nullable('keywords'),
            'language' => $nullable('language'),
            'publisher' => $nullable('publisher'),
            'article_url' => $nullable('article_url'),
            'pdf_file' => $pdfFile,
            'status' => $input['status'],
            'created_by' => $record['created_by'] ?? Auth::id(),
            'updated_by' => Auth::id(),
        ];
    }

    private function validatePdfUpload(): ?string
    {
        $file = $_FILES['pdf_file'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return 'Unggahan PDF gagal. Periksa batas ukuran berkas pada server dan coba lagi.';
        }
        if (($file['size'] ?? 0) < 1 || $file['size'] > 10 * 1024 * 1024) {
            return 'Ukuran PDF maksimal 10 MB.';
        }
        if (strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'pdf') {
            return 'Berkas harus berformat PDF.';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        if (($finfo->file((string) $file['tmp_name']) ?: '') !== 'application/pdf') {
            return 'Isi berkas yang diunggah bukan dokumen PDF yang valid.';
        }
        return null;
    }

    private function hasPdfUpload(): bool
    {
        return isset($_FILES['pdf_file']) && is_array($_FILES['pdf_file'])
            && ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }

    private function storePdfUpload(): ?string
    {
        if (!$this->hasPdfUpload()) {
            return null;
        }
        $directory = ROOT_PATH . '/uploads/journals';
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Folder penyimpanan PDF jurnal tidak dapat dibuat.');
        }
        $name = bin2hex(random_bytes(16)) . '.pdf';
        if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $directory . '/' . $name)) {
            throw new \RuntimeException('Berkas PDF tidak dapat disimpan.');
        }
        return 'journals/' . $name;
    }

    private function deleteStoredPdf(?string $path): void
    {
        if ($path === null || !preg_match('~^journals/[a-f0-9]{32}\.pdf$~', $path)) {
            return;
        }
        $file = ROOT_PATH . '/uploads/' . $path;
        if (is_file($file) && !unlink($file)) {
            throw new \RuntimeException('PDF jurnal lama tidak dapat dihapus.');
        }
    }
}
