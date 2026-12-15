<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class JournalArticle extends Model
{
    protected string $table = 'journal_articles';
    protected array $fillable = [
        'title', 'author', 'journal_name', 'volume', 'issue', 'publication_year',
        'issn', 'pages', 'doi', 'abstract', 'keywords', 'language', 'publisher',
        'article_url', 'pdf_file', 'status', 'created_by', 'updated_by',
    ];

    public function adminSearch(string $query = ''): array
    {
        if ($query === '') {
            return $this->all('updated_at DESC, id DESC');
        }

        $like = '%' . addcslashes($query, '%_\\') . '%';
        return $this->run(
            'SELECT * FROM journal_articles
              WHERE title LIKE ? OR author LIKE ? OR journal_name LIKE ? OR keywords LIKE ? OR CAST(publication_year AS CHAR) LIKE ?
              ORDER BY updated_at DESC, id DESC',
            [$like, $like, $like, $like, $like]
        )->fetchAll();
    }

    public function publishedSearch(string $query = ''): array
    {
        $params = [];
        $where = "status = 'published'";
        if ($query !== '') {
            $like = '%' . addcslashes($query, '%_\\') . '%';
            $where .= ' AND (title LIKE ? OR author LIKE ? OR journal_name LIKE ? OR keywords LIKE ? OR CAST(publication_year AS CHAR) LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        return $this->run(
            "SELECT id, title, author, journal_name, volume, issue, publication_year, issn, pages, doi,
                    abstract, keywords, language, publisher, article_url, pdf_file, created_at
               FROM journal_articles WHERE $where
              ORDER BY publication_year DESC, journal_name ASC, title ASC",
            $params
        )->fetchAll();
    }

    public function findPublished(int $id): ?array
    {
        $row = $this->run("SELECT * FROM journal_articles WHERE id = ? AND status = 'published'", [$id])->fetch();
        return $row ?: null;
    }
}
