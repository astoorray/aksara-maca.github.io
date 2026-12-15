<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\FormToken;
use App\Core\Session;
use App\Core\Validator;
use App\Models\BookRecommendation;

final class BookRecommendationController extends Controller
{
    private const TOKEN_SCOPE = 'admin-book-recommendations';
    private const STATUSES = ['pending', 'considering', 'accepted', 'rejected'];

    public function handle(): void
    {
        $this->requireAdmin();
        if ($this->isPost()) {
            $this->verifyCsrf();
            $filter = $this->safeFilter((string) ($_POST['filter_status'] ?? ''));
            if (!FormToken::consume(self::TOKEN_SCOPE, $_POST['submission_token'] ?? null)) {
                $this->flash('warning', 'Formulir sudah diproses atau kedaluwarsa. Muat ulang halaman.');
                $this->redirectToList($filter);
            }
            $this->update();
            return;
        }

        $filter = $this->safeFilter((string) ($_GET['status'] ?? ''));
        $this->view('admin/recommendations/index', [
            'title' => 'Rekomendasi Buku',
            'nav' => 'recommendations',
            'rows' => (new BookRecommendation())->adminList($filter),
            'status' => $filter,
            'statuses' => self::STATUSES,
            'errors' => Session::pullErrors(),
            'submissionToken' => FormToken::issue(self::TOKEN_SCOPE),
        ], 'layouts/admin');
        Session::clearOld();
    }

    private function update(): void
    {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $filter = $this->safeFilter((string) ($_POST['filter_status'] ?? ''));
        if ($id === false || $id < 1) {
            $this->flash('error', 'Rekomendasi yang dipilih tidak valid.');
            $this->redirectToList($filter);
        }

        $model = new BookRecommendation();
        $recommendation = $model->find((int) $id);
        if (!$recommendation) {
            $this->flash('error', 'Rekomendasi tidak ditemukan.');
            $this->redirectToList($filter);
        }

        $status = trim((string) ($_POST['status'] ?? ''));
        $noteKey = 'admin_note_' . (int) $id;
        $note = trim((string) ($_POST[$noteKey] ?? ''));
        $errors = Validator::make([
            'status' => $status,
            $noteKey => $note,
        ], [
            'status' => 'required|in:' . implode(',', self::STATUSES),
            $noteKey => 'max:2000',
        ], [
            'status' => 'Status rekomendasi',
            $noteKey => 'Catatan admin',
        ])->errors();

        if ($errors) {
            Session::flashInput([$noteKey => $note], $errors);
            $this->flash('error', reset($errors));
            $this->redirectToList($filter);
        }
        if (!$model->updateReview((int) $id, $status, $note, (int) Auth::id())) {
            $this->flash('error', 'Rekomendasi tidak dapat diperbarui karena record sudah tidak tersedia.');
            $this->redirectToList($filter);
        }

        Session::clearOld();
        $labels = [
            'pending' => 'Menunggu',
            'considering' => 'Dipertimbangkan',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
        ];
        $this->flash('success', 'Status rekomendasi “' . $recommendation['book_title'] . '” diubah menjadi ' . $labels[$status] . '. Usulan tidak otomatis ditambahkan ke katalog.');
        $this->redirectToList($filter);
    }

    private function safeFilter(string $status): string
    {
        return in_array($status, self::STATUSES, true) ? $status : '';
    }

    private function redirectToList(string $status): never
    {
        $query = $status !== '' ? '?status=' . urlencode($status) : '';
        $this->redirect('admin/rekomendasi-buku.php' . $query);
    }
}
