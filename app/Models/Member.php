<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Member extends Model
{
    protected string $table = 'members';
    protected array $fillable = ['member_code', 'name', 'email', 'user_id', 'phone', 'address', 'status', 'joined_at'];

    public function search(string $q = ''): array
    {
        if ($q === '') {
            return $this->all('id DESC');
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return $this->run('SELECT * FROM members WHERE name LIKE ? OR member_code LIKE ? OR email LIKE ? ORDER BY id DESC', [$like, $like, $like])->fetchAll();
    }

    public function activeList(): array
    {
        return $this->run("SELECT id, member_code, name FROM members WHERE status = 'aktif' ORDER BY name")->fetchAll();
    }

    public function activeCount(): int
    {
        return $this->count("status = 'aktif'");
    }

    public function findByIdentity(string $identity): ?array
    {
        $row = ctype_digit($identity)
            ? $this->run('SELECT * FROM members WHERE id = ? OR member_code = ? LIMIT 1', [(int) $identity, $identity])->fetch()
            : $this->run('SELECT * FROM members WHERE member_code = ? LIMIT 1', [$identity])->fetch();
        return $row ?: null;
    }

    public function findForUser(int $userId): ?array
    {
        $row = $this->run('SELECT * FROM members WHERE user_id = ? LIMIT 1', [$userId])->fetch();
        return $row ?: null;
    }

    public function codeExists(string $code, ?int $exceptId = null): bool
    {
        return $this->count('member_code = ? AND id <> ?', [$code, $exceptId ?? 0]) > 0;
    }

    public function importDuplicateCodes(): array
    {
        return $this->run('SELECT member_code FROM members')->fetchAll();
    }

    public function nextCode(): string
    {
        $max = (int) $this->run("SELECT COALESCE(MAX(CAST(SUBSTRING(member_code, 4) AS UNSIGNED)),0) FROM members WHERE member_code LIKE 'AM-%'")->fetchColumn();
        return sprintf('AM-%04d', $max + 1);
    }

    public function hasLoans(int $id): bool
    {
        return (int) $this->run('SELECT COUNT(*) FROM loans WHERE member_id = ?', [$id])->fetchColumn() > 0;
    }

    public function activeLoanCount(int $id): int
    {
        return (int) $this->run("SELECT COUNT(*) FROM loans WHERE member_id = ? AND status = 'dipinjam'", [$id])->fetchColumn();
    }

    public function exportRows(): \Generator
    {
        $rows = $this->run(
            'SELECT member_code, name, email, phone, address, status, joined_at
               FROM members
              ORDER BY id'
        );
        while ($row = $rows->fetch()) {
            yield array_values($row);
        }
    }
}
