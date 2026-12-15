<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Model;
use App\Models\Category;

final class CategoryController extends CrudController
{
    private ?Category $cat = null;

    private function cat(): Category { return $this->cat ??= new Category(); }
    protected function model(): Model { return $this->cat(); }
    protected function resource(): string { return 'categories'; }
    protected function singular(): string { return 'kategori'; }
    protected function title(): string { return 'Kelola kategori'; }
    protected function labels(): array { return ['name' => 'Nama kategori', 'label' => 'Label', 'symbol' => 'Simbol']; }

    protected function rules(?int $id): array
    {
        return ['name' => 'required|max:100', 'label' => 'required|max:30', 'symbol' => 'required|max:8', 'description' => 'max:255'];
    }

    protected function extraValidation(array $in, ?int $id): array
    {
        $err = [];
        $slug = slugify($in['name'] ?? '');
        if ($this->cat()->slugExists($slug, $id)) {
            $err['name'] = 'Kategori dengan nama serupa sudah ada.';
        }
        return $err;
    }

    protected function prepare(array $in, ?int $id): array
    {
        return [
            'name'        => $in['name'],
            'slug'        => slugify($in['name']),
            'label'       => strtoupper($in['label']),
            'symbol'      => $in['symbol'],
            'description' => $in['description'] !== '' ? $in['description'] : null,
        ];
    }

    protected function rows(string $q): array
    {
        return $this->cat()->allWithCount();
    }

    protected function deleteBlocker(int $id): ?string
    {
        return $this->cat()->hasBooks($id) ? 'Kategori masih memiliki buku. Pindahkan atau hapus bukunya terlebih dahulu.' : null;
    }
}
