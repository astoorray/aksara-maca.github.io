<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\Category;

final class CatalogController extends Controller
{
    public function index(): void
    {
        $q    = trim((string) ($_GET['q'] ?? ''));
        $slug = trim((string) ($_GET['kategori'] ?? ''));
        $field = (string) ($_GET['bidang'] ?? 'all');
        if (!in_array($field, ['all', 'title', 'author', 'category', 'classification'], true)) {
            $field = 'all';
        }
        $availability = (string) ($_GET['ketersediaan'] ?? '');
        if (!in_array($availability, ['', 'available', 'borrowed'], true)) {
            $availability = '';
        }
        $yearFrom = $this->yearFilter($_GET['tahun_dari'] ?? null);
        $yearTo = $this->yearFilter($_GET['tahun_sampai'] ?? null);
        $page = (int) ($_GET['page'] ?? 1);

        $categories = new Category();
        $current    = $slug !== '' ? $categories->findBySlug($slug) : null;
        $result     = (new Book())->searchOpac(
            $q,
            $field,
            $current['id'] ?? null,
            $availability,
            $yearFrom,
            $yearTo,
            $page
        );

        $this->view('catalog/index', [
            'title'      => 'Pencarian OPAC — Aksara Maca',
            'active'     => 'search',
            'q'          => $q,
            'field'      => $field,
            'slug'       => $current['slug'] ?? '',
            'current'    => $current,
            'availability' => $availability,
            'yearFrom'   => $yearFrom,
            'yearTo'     => $yearTo,
            'categories' => $categories->allWithCount(),
        ] + $result);
    }

    private function yearFilter(mixed $value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $year = filter_var($value, FILTER_VALIDATE_INT);
        return $year !== false && $year >= 1000 && $year <= (int) date('Y') + 1 ? $year : null;
    }

    public function show(): void
    {
        $books = new Book();
        $book  = $books->findWithCategory((int) ($_GET['id'] ?? 0));
        if (!$book) {
            $this->notFound();
        }
        $this->view('catalog/show', [
            'title'   => $book['title'] . ' — Aksara Maca',
            'active'  => 'catalog',
            'book'    => $book,
            'related' => $books->related((int) $book['category_id'], (int) $book['id']),
        ]);
    }
}
