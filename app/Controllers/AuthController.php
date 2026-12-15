<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

final class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect($this->homeForRole());
        }

        if ($this->isPost()) {
            $this->verifyCsrf();
            $username = trim((string) ($_POST['identifier'] ?? $_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if (Auth::isLocked()) {
                $this->flash('error', 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil(Auth::lockRemaining() / 60) . ' menit.');
            } elseif (Auth::attempt($username, $password)) {
                $this->flash('success', 'Selamat datang, ' . Auth::user()['name'] . '.');
                $this->redirect($this->homeForRole());
            } else {
                $this->flash('error', 'Nama pengguna atau kata sandi salah.');
                Session::set('_old', ['identifier' => $username]);
            }
            $this->redirect('login.php');
        }

        $this->view('auth/login', ['title' => 'Masuk — Aksara Maca'], 'layouts/auth');
        Session::clearOld();
    }

    public function register(): void
    {
        if (Auth::check()) {
            $this->redirect($this->homeForRole());
        }
        if ($this->isPost()) {
            $this->verifyCsrf();
            $name = trim((string) ($_POST['name'] ?? ''));
            $email = strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');
            $input = ['name' => $name, 'email' => $email];
            $validator = Validator::make($input + ['password' => $password], [
                'name' => 'required|max:100',
                'email' => 'required|email|max:120',
                'password' => 'required|min:8',
            ], ['name' => 'Nama lengkap', 'email' => 'Email', 'password' => 'Kata sandi']);
            $errors = $validator->errors();
            if (strlen($password) > 72) {
                $errors['password'] = 'Kata sandi maksimal 72 byte.';
            } elseif ($password !== '' && (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password))) {
                $errors['password'] = 'Gunakan minimal 8 karakter yang memuat huruf besar, huruf kecil, dan angka.';
            }
            if ($password !== $confirmation) {
                $errors['password_confirmation'] = 'Konfirmasi kata sandi tidak sama.';
            }

            $users = new User();
            if ($email !== '' && $users->emailExists($email)) {
                $errors['email'] = 'Email sudah terdaftar.';
            }
            if ($errors) {
                Session::flashInput($input, $errors);
                $this->redirect('daftar.php');
            }

            $users->registerPublicAccount($name, $email, $password);
            Auth::attempt($email, $password);
            $this->flash('success', 'Akun berhasil dibuat. Selamat datang di Aksara Maca.');
            $this->redirect('index.php');
        }

        $errors = Session::pullErrors();
        $this->view('auth/register', ['title' => 'Daftar — Aksara Maca', 'errors' => $errors], 'layouts/auth');
        Session::clearOld();
    }

    public function logout(): void
    {
        if ($this->isPost()) {
            $this->verifyCsrf();
            Auth::logout();
            Session::start();
            $this->flash('success', 'Anda telah keluar.');
        }
        $this->redirect('login.php');
    }

    private function homeForRole(): string
    {
        return in_array(Auth::user()['role'] ?? '', ['admin', 'petugas'], true) ? 'admin/index.php' : 'index.php';
    }
}
