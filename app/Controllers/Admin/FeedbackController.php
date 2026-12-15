<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\FormToken;
use App\Core\Session;
use App\Core\Validator;
use App\Models\FeedbackMessage;

final class FeedbackController extends Controller
{
    private const TOKEN_SCOPE = 'admin-feedback';
    private const STATUSES = ['unread', 'reviewing', 'completed'];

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
        $this->view('admin/feedback/index', [
            'title' => 'Kritik dan Saran',
            'nav' => 'feedback',
            'rows' => (new FeedbackMessage())->adminList($filter),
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
            $this->flash('error', 'Pesan yang dipilih tidak valid.');
            $this->redirectToList($filter);
        }

        $model = new FeedbackMessage();
        if (!$model->find((int) $id)) {
            $this->flash('error', 'Pesan tidak ditemukan.');
            $this->redirectToList($filter);
        }

        $status = trim((string) ($_POST['status'] ?? ''));
        $responseKey = 'admin_response_' . (int) $id;
        $response = trim((string) ($_POST[$responseKey] ?? ''));
        $errors = Validator::make([
            'status' => $status,
            $responseKey => $response,
        ], [
            'status' => 'required|in:' . implode(',', self::STATUSES),
            $responseKey => 'max:2000',
        ], [
            'status' => 'Status pesan',
            $responseKey => 'Catatan atau tanggapan admin',
        ])->errors();

        if ($errors) {
            Session::flashInput([$responseKey => $response], $errors);
            $this->flash('error', reset($errors));
            $this->redirectToList($filter);
        }
        if (!$model->updateReview((int) $id, $status, $response, (int) Auth::id())) {
            $this->flash('error', 'Pesan tidak dapat diperbarui karena record sudah tidak tersedia.');
            $this->redirectToList($filter);
        }

        Session::clearOld();
        $labels = [
            'unread' => 'Belum Dibaca',
            'reviewing' => 'Sedang Ditinjau',
            'completed' => 'Selesai',
        ];
        $this->flash('success', 'Status masukan #' . (int) $id . ' diubah menjadi ' . $labels[$status] . '. Perubahan tersimpan dan pesan tetap terbatas untuk admin.');
        $this->redirectToList($filter);
    }

    private function safeFilter(string $status): string
    {
        return in_array($status, self::STATUSES, true) ? $status : '';
    }

    private function redirectToList(string $status): never
    {
        $query = $status !== '' ? '?status=' . urlencode($status) : '';
        $this->redirect('admin/kritik-saran.php' . $query);
    }
}
