<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Model;
use App\Core\Session;
use App\Core\Validator;

/**
 * Template CRUD untuk panel admin (Template Method pattern).
 * Subclass hanya menyediakan model, aturan validasi, dan nama view.
 */
abstract class CrudController extends Controller
{
    abstract protected function model(): Model;
    /** Folder view & nama route, mis. 'books' => admin/books.php */
    abstract protected function resource(): string;
    abstract protected function singular(): string;
    abstract protected function rules(?int $id): array;
    /** Validasi tambahan (mis. keunikan). Kembalikan array error. */
    protected function extraValidation(array $input, ?int $id): array { return []; }
    /** Ubah input mentah menjadi data siap simpan. */
    abstract protected function prepare(array $input, ?int $id): array;
    /** Data tambahan untuk form (mis. daftar kategori). */
    protected function formData(?array $record = null): array { return []; }
    /** Kembalikan pesan bila record tidak boleh dihapus. */
    protected function deleteBlocker(int $id): ?string { return null; }
    protected function labels(): array { return []; }
    protected function indexData(): array { return []; }

    protected function route(string $query = ''): string
    {
        return 'admin/' . $this->resource() . '.php' . $query;
    }

    final public function handle(): void
    {
        $this->requireStaff();
        $action = (string) ($_GET['action'] ?? 'index');
        $id     = (int) ($_GET['id'] ?? 0);

        if ($this->isPost()) {
            $this->verifyCsrf();
            match ($action) {
                'store'   => $this->store(),
                'update'  => $this->update($id),
                'destroy' => $this->destroy($id),
                default   => $this->notFound(),
            };
            return;
        }

        match ($action) {
            'index'  => $this->index(),
            'create' => $this->create(),
            'edit'   => $this->edit($id),
            default  => $this->notFound(),
        };
    }

    protected function index(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $this->view('admin/' . $this->resource() . '/index', [
            'title'  => $this->title(),
            'nav'    => $this->resource(),
            'q'      => $q,
            'rows'   => $this->rows($q),
        ] + $this->indexData(), 'layouts/admin');
    }

    /** Baris yang ditampilkan di tabel index. */
    protected function rows(string $q): array
    {
        return $this->model()->all();
    }

    abstract protected function title(): string;

    protected function create(): void
    {
        $this->form(null);
    }

    protected function edit(int $id): void
    {
        $record = $this->model()->find($id) ?? $this->notFound();
        $this->form($record);
    }

    private function form(?array $record): void
    {
        $errors = Session::pullErrors();
        $this->view('admin/' . $this->resource() . '/form', [
            'title'  => ($record ? 'Ubah ' : 'Tambah ') . $this->singular(),
            'nav'    => $this->resource(),
            'record' => $record,
            'errors' => $errors,
        ] + $this->formData($record), 'layouts/admin');
        Session::clearOld();
    }

    protected function store(): void
    {
        $input  = $this->input();
        $errors = $this->validate($input, null);
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect($this->route('?action=create'));
        }
        $this->model()->create($this->prepare($input, null));
        Session::clearOld();
        $this->flash('success', ucfirst($this->singular()) . ' berhasil ditambahkan.');
        $this->redirect($this->route());
    }

    protected function update(int $id): void
    {
        $this->model()->find($id) ?? $this->notFound();
        $input  = $this->input();
        $errors = $this->validate($input, $id);
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect($this->route('?action=edit&id=' . $id));
        }
        $this->model()->update($id, $this->prepare($input, $id));
        Session::clearOld();
        $this->flash('success', ucfirst($this->singular()) . ' berhasil diperbarui.');
        $this->redirect($this->route());
    }

    protected function destroy(int $id): void
    {
        $this->model()->find($id) ?? $this->notFound();
        if ($blocker = $this->deleteBlocker($id)) {
            $this->flash('error', $blocker);
            $this->redirect($this->route());
        }
        $this->model()->delete($id);
        $this->flash('success', ucfirst($this->singular()) . ' berhasil dihapus.');
        $this->redirect($this->route());
    }

    private function validate(array $input, ?int $id): array
    {
        $v = Validator::make($input, $this->rules($id), $this->labels());
        return $v->errors() + $this->extraValidation($input, $id);
    }
}
