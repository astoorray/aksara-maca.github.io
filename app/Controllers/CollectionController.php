<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Book;
use App\Models\Category;

final class CollectionController extends Controller
{
    public function index(): void
    {
        $this->view('collection/index', [
            'title' => 'Koleksi — Aksara Maca',
            'active' => 'catalog',
            'categories' => (new Category())->popular(4),
            'latest' => (new Book())->latest(6),
        ]);
    }
}
