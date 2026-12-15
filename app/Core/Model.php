<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOStatement;

/**
 * Kelas dasar semua model: operasi CRUD generik via PDO prepared statement.
 * Subclass cukup mendefinisikan $table dan $fillable.
 */
abstract class Model
{
    protected string $table;
    /** Kolom yang boleh diisi dari input (mencegah mass-assignment). */
    protected array $fillable = [];
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function all(string $orderBy = 'id DESC'): array
    {
        return $this->run("SELECT * FROM `{$this->table}` ORDER BY $orderBy")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $row = $this->run("SELECT * FROM `{$this->table}` WHERE id = ?", [$id])->fetch();
        return $row ?: null;
    }

    public function count(string $where = '1=1', array $params = []): int
    {
        return (int) $this->run("SELECT COUNT(*) FROM `{$this->table}` WHERE $where", $params)->fetchColumn();
    }

    public function create(array $data): int
    {
        $data = $this->only($data);
        $cols = implode(',', array_map(fn($c) => "`$c`", array_keys($data)));
        $ph   = implode(',', array_fill(0, count($data), '?'));
        $this->run("INSERT INTO `{$this->table}` ($cols) VALUES ($ph)", array_values($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->only($data);
        $set  = implode(',', array_map(fn($c) => "`$c` = ?", array_keys($data)));
        return $this->run("UPDATE `{$this->table}` SET $set WHERE id = ?", [...array_values($data), $id])->rowCount() >= 0;
    }

    public function delete(int $id): bool
    {
        return $this->run("DELETE FROM `{$this->table}` WHERE id = ?", [$id])->rowCount() > 0;
    }

    /** Hanya ambil kolom yang diizinkan. */
    protected function only(array $data): array
    {
        return array_intersect_key($data, array_flip($this->fillable));
    }

    /** Nilai kosong -> NULL (untuk kolom opsional). */
    protected function nullIfEmpty(mixed $v): mixed
    {
        return ($v === '' || $v === null) ? null : $v;
    }
}
