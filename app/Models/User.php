<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    protected string $table = 'users';
    protected array $fillable = ['name', 'email', 'username', 'password', 'role', 'status'];

    public function findByUsername(string $username): ?array
    {
        $row = $this->run('SELECT * FROM users WHERE username = ? LIMIT 1', [$username])->fetch();
        return $row ?: null;
    }

    public function findByLogin(string $identifier): ?array
    {
        $row = $this->run('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1', [$identifier, $identifier])->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE (email = ? OR username = ?)';
        $params = [$email, $email];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        return (int) $this->run($sql, $params)->fetchColumn() > 0;
    }

    public function searchUsers(string $query = ''): array
    {
        if ($query === '') {
            return $this->run('SELECT id, name, email, username, role, status, created_at FROM users ORDER BY created_at DESC, id DESC')->fetchAll();
        }
        $like = '%' . addcslashes($query, '%_\\') . '%';
        return $this->run(
            'SELECT id, name, email, username, role, status, created_at FROM users WHERE name LIKE ? OR email LIKE ? OR username LIKE ? ORDER BY created_at DESC, id DESC',
            [$like, $like, $like]
        )->fetchAll();
    }

    public function accountStats(): array
    {
        return $this->run("SELECT COUNT(*) AS total, COALESCE(SUM(role = 'petugas' AND status = 'aktif'), 0) AS staff FROM users")->fetch();
    }

    public function createStaffAccount(string $name, string $email, string $password, string $role): int
    {
        $this->db->beginTransaction();
        try {
            $userId = $this->createAccount($name, $email, $password, $role);
            if ($role === 'user') {
                $this->createMemberLink($userId, $name, $email);
            }
            $this->db->commit();
            return $userId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function registerPublicAccount(string $name, string $email, string $password): int
    {
        $this->db->beginTransaction();
        try {
            $userId = $this->createAccount($name, $email, $password, 'user');
            $this->createMemberLink($userId, $name, $email);
            $this->db->commit();
            return $userId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function createAccount(string $name, string $email, string $password, string $role): int
    {
        return $this->create([
            'name' => $name,
            'email' => $email,
            'username' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'status' => 'aktif',
        ]);
    }

    private function createMemberLink(int $userId, string $name, string $email): void
    {
        $memberCode = 'AU-' . str_pad((string) $userId, 8, '0', STR_PAD_LEFT);
        $this->run(
            'INSERT INTO members (member_code, name, email, status, joined_at, user_id) VALUES (?, ?, ?, ?, CURRENT_DATE, ?)',
            [$memberCode, $name, $email, 'aktif', $userId]
        );
    }

    public function updateManagedAccount(int $id, string $role, string $status): void
    {
        $this->run('UPDATE users SET role = ?, status = ? WHERE id = ?', [$role, $status, $id]);
    }

    public function touchLogin(int $id): void
    {
        $this->run('UPDATE users SET last_login = NOW() WHERE id = ?', [$id]);
    }
}
