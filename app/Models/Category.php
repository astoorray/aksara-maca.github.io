<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Category extends Model
{
    protected string $table = 'categories';
    protected array $fillable = ['name', 'slug', 'label', 'symbol', 'description'];

    public function allWithCount(): array
    {
        return $this->run(
            'SELECT c.*, COUNT(b.id) AS book_count
               FROM categories c LEFT JOIN books b ON b.category_id = c.id
              GROUP BY c.id ORDER BY c.name'
        )->fetchAll();
    }

    /** Kategori dengan buku terbanyak (untuk beranda). */
    public function popular(int $limit = 3): array
    {
        $limit = max(1, $limit);
        return $this->run(
            "SELECT c.*, COUNT(b.id) AS book_count
               FROM categories c LEFT JOIN books b ON b.category_id = c.id
              GROUP BY c.id ORDER BY book_count DESC, c.id ASC LIMIT $limit"
        )->fetchAll();
    }

    public function findBySlug(string $slug): ?array
    {
        $row = $this->run('SELECT * FROM categories WHERE slug = ?', [$slug])->fetch();
        return $row ?: null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->count('slug = ? AND id <> ?', [$slug, $exceptId ?? 0]) > 0;
    }

    public function hasBooks(int $id): bool
    {
        return (int) $this->run('SELECT COUNT(*) FROM books WHERE category_id = ?', [$id])->fetchColumn() > 0;
    }
}
