<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Models\Book;

final class BookLabelController extends Controller
{
    public function handle(string $type): void
    {
        $this->requireStaff();
        if (!in_array($type, ['copies', 'call-numbers'], true)) {
            $this->notFound();
        }

        $query = trim((string) ($_GET['q'] ?? ''));
        $error = '';
        $rows = [];
        if (strlen($query) > 480 || text_length($query) > 120) {
            $error = 'Kata pencarian maksimal 120 karakter.';
        } elseif ($query !== '') {
            $book = new Book();
            $rows = $type === 'copies'
                ? $book->copyLabels($query)
                : $book->callNumberLabels($query);
        }

        $view = $type === 'copies' ? 'admin/books/print-copies' : 'admin/books/print-call-numbers';
        $this->view($view, [
            'title' => $type === 'copies' ? 'Cetak Eksemplar' : 'Cetak Label Call Number',
            'nav' => $type === 'copies' ? 'book-copy-labels' : 'book-call-number-labels',
            'query' => $query,
            'rows' => $rows,
            'searchError' => $error,
            'labelType' => $type === 'copies' ? 'copy' : 'call-number',
        ], 'layouts/admin');
    }
}
