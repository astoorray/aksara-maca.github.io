<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Book extends Model
{
    protected string $table = 'books';
    protected array $fillable = [
        'category_id', 'isbn', 'call_number', 'classification_number', 'title', 'author', 'publisher', 'publication_city', 'cover_file', 'cover_url', 'year', 'printing_number',
        'total_copies', 'available_copies', 'shelf_location', 'synopsis',
    ];

    private const SELECT = 'SELECT b.*, c.name AS category_name, c.slug AS category_slug
                              FROM books b JOIN categories c ON c.id = b.category_id';

    public function create(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $id = parent::create($data);
            $this->syncCopies($id);
            $this->db->commit();
            return $id;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        $this->db->beginTransaction();
        try {
            $current = $this->run('SELECT shelf_location FROM books WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$current) {
                throw new \RuntimeException('Buku tidak ditemukan saat memperbarui lokasi rak.');
            }
            $updated = parent::update($id, $data);
            $this->syncCopies($id);
            $this->db->commit();
            return $updated;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Pencarian + filter + paginasi.
     * @return array{items: array, total: int, pages: int, page: int}
     */
    public function search(string $q = '', ?int $categoryId = null, bool $onlyAvailable = false, int $page = 1, int $perPage = 9): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[]  = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.publisher LIKE ? OR b.publication_city LIKE ? OR b.call_number LIKE ?)';
            $like     = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        if ($categoryId) {
            $where[]  = 'b.category_id = ?';
            $params[] = $categoryId;
        }
        if ($onlyAvailable) {
            $where[] = 'b.available_copies > 0';
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $total = (int) $this->run("SELECT COUNT(*) FROM books b $w", $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min(max(1, $page), $pages);
        $off   = ($page - 1) * $perPage;

        $items = $this->run(self::SELECT . "$w ORDER BY b.title ASC LIMIT $perPage OFFSET $off", $params)->fetchAll();
        return compact('items', 'total', 'pages', 'page');
    }

    /**
     * OPAC search with field-specific terms, category, availability, and year filters.
     * @return array{items: array, total: int, pages: int, page: int}
     */
    public function searchOpac(
        string $query = '',
        string $field = 'all',
        ?int $categoryId = null,
        string $availability = '',
        ?int $yearFrom = null,
        ?int $yearTo = null,
        int $page = 1,
        int $perPage = 20
    ): array {
        $conditions = [];
        $params = [];
        if ($query !== '') {
            $like = '%' . addcslashes($query, '%_\\') . '%';
            $searchFields = match ($field) {
                'title' => ['b.title'],
                'author' => ['b.author'],
                'category' => ['c.name', 'c.description'],
                'classification' => ['b.classification_number', 'b.call_number'],
                default => ['b.title', 'b.author', 'c.name', 'c.description', 'b.classification_number', 'b.call_number'],
            };
            $conditions[] = '(' . implode(' OR ', array_map(static fn(string $column): string => "$column LIKE ?", $searchFields)) . ')';
            array_push($params, ...array_fill(0, count($searchFields), $like));
        }
        if ($categoryId !== null) {
            $conditions[] = 'b.category_id = ?';
            $params[] = $categoryId;
        }
        if ($availability === 'available') {
            $conditions[] = 'b.available_copies > 0';
        } elseif ($availability === 'borrowed') {
            $conditions[] = "EXISTS (SELECT 1 FROM loans l WHERE l.book_id = b.id AND l.status = 'dipinjam')";
        }
        if ($yearFrom !== null) {
            $conditions[] = 'b.year >= ?';
            $params[] = $yearFrom;
        }
        if ($yearTo !== null) {
            $conditions[] = 'b.year <= ?';
            $params[] = $yearTo;
        }

        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $from = ' FROM books b JOIN categories c ON c.id = b.category_id';
        $total = (int) $this->run("SELECT COUNT(*)$from$where", $params)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $items = $this->run(
            "SELECT b.id, b.title, b.author, b.call_number, b.classification_number, b.shelf_location,
                    b.cover_file, b.cover_url,
                    b.year, b.total_copies, b.available_copies, c.name AS category_name,
                    (SELECT COUNT(*) FROM loans l WHERE l.book_id = b.id AND l.status = 'dipinjam') AS active_loans
               $from$where
              ORDER BY b.title ASC
              LIMIT $perPage OFFSET $offset",
            $params
        )->fetchAll();
        return compact('items', 'total', 'pages', 'page');
    }

    public function latest(int $limit = 4): array
    {
        $limit = max(1, $limit);
        return $this->run(self::SELECT . " ORDER BY b.created_at DESC, b.id DESC LIMIT $limit")->fetchAll();
    }

    public function findWithCategory(int $id): ?array
    {
        $row = $this->run(self::SELECT . ' WHERE b.id = ?', [$id])->fetch();
        return $row ?: null;
    }

    public function related(int $categoryId, int $exceptId, int $limit = 3): array
    {
        $limit = max(1, $limit);
        return $this->run(self::SELECT . " WHERE b.category_id = ? AND b.id <> ? ORDER BY RAND() LIMIT $limit", [$categoryId, $exceptId])->fetchAll();
    }

    public function allWithCategory(string $q = ''): array
    {
        if ($q === '') {
            return $this->run(self::SELECT . ' ORDER BY b.id DESC')->fetchAll();
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return $this->run(self::SELECT . ' WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.publication_city LIKE ? OR b.call_number LIKE ? ORDER BY b.id DESC', [$like, $like, $like, $like, $like])->fetchAll();
    }

    public function exportBibliography(): \Generator
    {
        $rows = $this->run(
            'SELECT c.name AS category, b.isbn, b.call_number, b.classification_number,
                    b.title, b.author, b.publisher, b.publication_city, b.year, b.printing_number,
                    b.total_copies, b.shelf_location, b.synopsis
               FROM books b
               JOIN categories c ON c.id = b.category_id
              ORDER BY b.title, b.id'
        );
        while ($row = $rows->fetch()) {
            yield array_values($row);
        }
    }

    public function exportCopies(): \Generator
    {
        $rows = $this->run(
            'SELECT b.id AS book_id, b.title, b.author, c.copy_number, c.barcode,
                    c.status, c.shelf_location
               FROM book_copies c
               JOIN books b ON b.id = c.book_id
              ORDER BY b.title, b.id, c.copy_number'
        );
        while ($row = $rows->fetch()) {
            yield array_values($row);
        }
    }

    public function availableList(): array
    {
        return $this->run('SELECT id, title, author, available_copies FROM books WHERE available_copies > 0 ORDER BY title')->fetchAll();
    }

    public function copiesForBook(int $bookId): array
    {
        return $this->run(
            'SELECT id, copy_number, barcode, status, shelf_location, created_at
               FROM book_copies WHERE book_id = ? ORDER BY copy_number',
            [$bookId]
        )->fetchAll();
    }

    public function copyLabels(string $query): array
    {
        $like = '%' . addcslashes($query, '%_\\') . '%';
        return $this->run(
            'SELECT c.id AS copy_id, c.copy_number, c.barcode, c.status, c.shelf_location AS copy_shelf_location,
                    b.id AS book_id, b.title, b.author, b.isbn, b.call_number, b.classification_number,
                    b.shelf_location AS book_shelf_location
               FROM book_copies c JOIN books b ON b.id = c.book_id
              WHERE b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR c.barcode LIKE ?
                 OR b.call_number LIKE ? OR b.classification_number LIKE ?
              ORDER BY b.title, c.copy_number',
            [$like, $like, $like, $like, $like, $like]
        )->fetchAll();
    }

    public function callNumberLabels(string $query): array
    {
        $like = '%' . addcslashes($query, '%_\\') . '%';
        return $this->run(
            'SELECT id, title, author, isbn, call_number, classification_number, shelf_location, year
               FROM books
              WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? OR call_number LIKE ? OR classification_number LIKE ?
              ORDER BY title',
            [$like, $like, $like, $like, $like]
        )->fetchAll();
    }

    public function isbnExists(string $isbn, ?int $exceptId = null): bool
    {
        return $this->count('isbn = ? AND id <> ?', [$isbn, $exceptId ?? 0]) > 0;
    }

    public function importDuplicateKeys(): array
    {
        return $this->run('SELECT isbn, call_number FROM books')->fetchAll();
    }

    public function callNumberExists(string $callNumber, ?int $exceptId = null): bool
    {
        return $this->count('call_number = ? AND id <> ?', [$callNumber, $exceptId ?? 0]) > 0;
    }

    public function hasLoans(int $id): bool
    {
        return (int) $this->run('SELECT COUNT(*) FROM loans WHERE book_id = ?', [$id])->fetchColumn() > 0;
    }

    public function hasReservations(int $id): bool
    {
        return (int) $this->run('SELECT COUNT(*) FROM reservations WHERE book_id = ?', [$id])->fetchColumn() > 0;
    }

    public function activeLoanCount(int $id): int
    {
        return (int) $this->run("SELECT COUNT(*) FROM loans WHERE book_id = ? AND status = 'dipinjam'", [$id])->fetchColumn();
    }

    public function highestActiveCopyNumber(int $id): int
    {
        return (int) $this->run(
            "SELECT COALESCE(MAX(c.copy_number), 0)
               FROM loans l JOIN book_copies c ON c.id = l.copy_id
              WHERE l.book_id = ? AND l.status = 'dipinjam'",
            [$id]
        )->fetchColumn();
    }

    public function stats(): array
    {
        return $this->run('SELECT COUNT(*) AS titles, COALESCE(SUM(total_copies),0) AS copies, COALESCE(SUM(available_copies),0) AS available FROM books')->fetch();
    }

    private function syncCopies(int $bookId): void
    {
        $book = $this->run('SELECT total_copies, collection_type, shelf_location FROM books WHERE id = ? FOR UPDATE', [$bookId])->fetch();
        if (!$book) {
            throw new \RuntimeException('Buku tidak ditemukan saat menyelaraskan data eksemplar.');
        }
        $this->run('UPDATE book_copies SET shelf_location = ? WHERE book_id = ?', [$book['shelf_location'], $bookId]);
        $total = (int) $book['total_copies'];
        $availableStatus = $book['collection_type'] === 'umum' ? 'tersedia' : 'baca_di_tempat';
        $copies = $this->run('SELECT id, copy_number, status FROM book_copies WHERE book_id = ? ORDER BY copy_number FOR UPDATE', [$bookId])->fetchAll();
        $byNumber = [];
        foreach ($copies as $copy) {
            $byNumber[(int) $copy['copy_number']] = $copy;
            if ((int) $copy['copy_number'] > $total && !in_array($copy['status'], ['dipinjam', 'reserved', 'nonaktif'], true)) {
                $this->run("UPDATE book_copies SET status = 'nonaktif' WHERE id = ?", [(int) $copy['id']]);
            }
        }

        for ($number = 1; $number <= $total; $number++) {
            if (!isset($byNumber[$number])) {
                $barcode = 'AM-B' . str_pad((string) $bookId, 6, '0', STR_PAD_LEFT) . '-C' . str_pad((string) $number, 4, '0', STR_PAD_LEFT);
                $this->run(
                    'INSERT INTO book_copies (book_id, copy_number, barcode, status, shelf_location) VALUES (?, ?, ?, ?, ?)',
                    [$bookId, $number, $barcode, $availableStatus, $book['shelf_location']]
                );
            } elseif ($byNumber[$number]['status'] === 'nonaktif') {
                $this->run('UPDATE book_copies SET status = ? WHERE id = ?', [$availableStatus, (int) $byNumber[$number]['id']]);
            }
        }

        $available = (int) $this->run("SELECT COUNT(*) FROM book_copies WHERE book_id = ? AND status = 'tersedia'", [$bookId])->fetchColumn();
        $this->run('UPDATE books SET available_copies = ? WHERE id = ?', [$available, $bookId]);
    }
}
