<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\JournalArticle;

final class JournalController extends Controller
{
    public function index(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $articleId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $article = null;
        if ($articleId !== null && $articleId !== false) {
            $article = (new JournalArticle())->findPublished((int) $articleId);
            if ($article === null) {
                $this->notFound();
            }
        }

        $this->view('journals/index', [
            'title' => 'E-Jurnal — Aksara Maca',
            'active' => 'journal',
            'q' => $query,
            'article' => $article,
            'journals' => $article === null ? (new JournalArticle())->publishedSearch($query) : [],
        ]);
    }
}
