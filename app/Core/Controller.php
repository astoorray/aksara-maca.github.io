<?php
declare(strict_types=1);

namespace App\Core;

/** Kelas dasar semua controller. */
abstract class Controller
{
    protected function view(string $view, array $data = [], string $layout = 'layouts/public'): void
    {
        View::render($view, $data, $layout);
    }

    protected function redirect(string $path): never
    {
        redirect($path);
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function verifyCsrf(): void
    {
        if (!Csrf::verify($_POST['_token'] ?? null)) {
            http_response_code(419);
            exit('Sesi formulir kedaluwarsa. Silakan kembali dan muat ulang halaman.');
        }
    }

    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            Session::flash('warning', 'Silakan masuk terlebih dahulu.');
            $this->redirect('login.php');
        }
    }

    protected function requireStaff(): void
    {
        if (!Auth::check()) {
            Session::flash('warning', 'Silakan masuk terlebih dahulu.');
            $this->redirect('login.php');
        }
        if (!in_array(Auth::user()['role'] ?? '', ['admin', 'petugas'], true)) {
            Session::flash('error', 'Akses ditolak. Halaman ini hanya untuk admin dan petugas.');
            $this->redirect('index.php');
        }
    }

    protected function requireAdmin(): void
    {
        if (!Auth::check()) {
            Session::flash('warning', 'Silakan masuk terlebih dahulu.');
            $this->redirect('login.php');
        }
        if (!Auth::isAdmin()) {
            Session::flash('error', 'Akses ditolak. Halaman ini hanya untuk admin.');
            $this->redirect('admin/index.php');
        }
    }

    protected function requireUser(): void
    {
        if (!Auth::check()) {
            Session::flash('warning', 'Silakan masuk terlebih dahulu.');
            $this->redirect('login.php');
        }
        if ((Auth::user()['role'] ?? '') !== 'user') {
            Session::flash('error', 'Akses ditolak. Halaman ini hanya untuk pemustaka.');
            $this->redirect('index.php');
        }
    }

    protected function notFound(): never
    {
        http_response_code(404);
        $this->view('errors/404', ['title' => 'Halaman tidak ditemukan', 'active' => '']);
        exit;
    }

    /** Input POST yang sudah di-trim. */
    protected function input(): array
    {
        return array_map(static fn($v) => is_string($v) ? trim($v) : $v, $_POST);
    }
}
