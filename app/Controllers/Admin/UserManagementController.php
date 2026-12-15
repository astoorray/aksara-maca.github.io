<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

final class UserManagementController extends Controller
{
    public function handle(): void
    {
        if ($this->isPost()) {
            switch ((string) ($_GET['action'] ?? '')) {
                case 'store':
                    $this->store();
                    return;
                case 'update':
                    $this->update();
                    return;
                default:
                    $this->notFound();
            }
        }
        $this->index();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $users = new User();
        $this->view('admin/users/index', [
            'title' => 'Manajemen User',
            'nav' => 'users',
            'q' => trim((string) ($_GET['q'] ?? '')),
            'rows' => $users->searchUsers(trim((string) ($_GET['q'] ?? ''))),
            'errors' => Session::pullErrors(),
            'stats' => $users->accountStats(),
            'currentUserId' => Auth::id(),
        ], 'layouts/admin');
        Session::clearOld();
    }

    public function store(): void
    {
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->redirect('admin/users.php');
        }
        $this->verifyCsrf();
        $input = $this->input();
        $validator = Validator::make($input, [
            'name' => 'required|max:100',
            'email' => 'required|email|max:120',
            'role' => 'required|in:user,petugas',
            'password' => 'required|min:8',
        ], ['name' => 'Nama lengkap', 'email' => 'Email', 'role' => 'Role', 'password' => 'Kata sandi']);
        $errors = $validator->errors();
        if (!$this->strongPassword((string) ($input['password'] ?? ''))) {
            $errors['password'] = 'Gunakan minimal 8 karakter, huruf besar, huruf kecil, dan angka.';
        }
        $users = new User();
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        if ($email !== '' && $users->emailExists($email)) {
            $errors['email'] = 'Email sudah terdaftar.';
        }
        if ($errors) {
            Session::flashInput($input, $errors);
            $this->redirect('admin/users.php');
        }

        $users->createStaffAccount(trim((string) $input['name']), $email, (string) $input['password'], (string) $input['role']);
        Session::clearOld();
        $this->flash('success', 'Akun berhasil ditambahkan dan diaktifkan.');
        $this->redirect('admin/users.php');
    }

    public function update(): void
    {
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->redirect('admin/users.php');
        }
        $this->verifyCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $target = (new User())->find($id);
        if (!$target) {
            $this->notFound();
        }
        if ($target['role'] === 'admin' || $id === Auth::id()) {
            $this->flash('error', 'Akun admin tidak dapat diubah melalui Manajemen User.');
            $this->redirect('admin/users.php');
        }

        $role = (string) ($_POST['role'] ?? '');
        $status = (string) ($_POST['status'] ?? '');
        if (!in_array($role, ['user', 'petugas'], true) || !in_array($status, ['aktif', 'nonaktif'], true)) {
            $this->flash('error', 'Role atau status akun tidak valid.');
            $this->redirect('admin/users.php');
        }

        (new User())->updateManagedAccount($id, $role, $status);
        $this->flash('success', 'Role dan status akun berhasil diperbarui.');
        $this->redirect('admin/users.php');
    }

    private function strongPassword(string $password): bool
    {
        return strlen($password) <= 72
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1;
    }
}
