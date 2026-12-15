<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Model;
use App\Models\Book;
use App\Models\Category;
use App\Services\ShelfLocation;

final class BookController extends CrudController
{
    private ?Book $book = null;

    protected function model(): Model { return $this->book ??= new Book(); }
    protected function resource(): string { return 'books'; }
    protected function singular(): string { return 'buku'; }
    protected function title(): string { return 'Kelola buku'; }

    protected function labels(): array
    {
        return ['category_id' => 'Kategori', 'title' => 'Judul', 'call_number' => 'Call number', 'classification_number' => 'Nomor klasifikasi', 'author' => 'Penulis', 'publisher' => 'Penerbit', 'publication_city' => 'Kota terbit', 'cover_file' => 'Sampul buku', 'cover_url' => 'Link sampul', 'total_copies' => 'Jumlah eksemplar', 'year' => 'Tahun terbit', 'printing_number' => 'Cetakan ke-'];
    }

    protected function rules(?int $id): array
    {
        return [
            'category_id'    => 'required|int',
            'title'          => 'required|max:200',
            'author'         => 'required|max:150',
            'isbn'           => 'max:20',
            'call_number'    => 'required|max:50',
            'classification_number' => 'max:50',
            'publisher'      => 'max:150',
            'publication_city' => 'max:100',
            'cover_file'     => 'max:255',
            'cover_url'      => 'max:255',
            'year'           => 'int',
            'total_copies'   => 'required|int',
            'shelf_location' => 'max:30',
        ];
    }

    protected function extraValidation(array $in, ?int $id): array
    {
        $err = [];
        if (!isset($in['category_id']) || !(new Category())->find((int) $in['category_id'])) {
            $err['category_id'] ??= 'Kategori tidak ditemukan.';
        }
        if (($in['isbn'] ?? '') !== '' && $this->book()->isbnExists($in['isbn'], $id)) {
            $err['isbn'] = 'ISBN sudah terdaftar.';
        }
        if (($in['call_number'] ?? '') !== '' && $this->book()->callNumberExists($in['call_number'], $id)) {
            $err['call_number'] = 'Call number sudah dipakai buku lain.';
        }
        $year = (int) ($in['year'] ?? 0);
        if ($year !== 0 && ($year < 1000 || $year > (int) date('Y') + 1)) {
            $err['year'] = 'Tahun terbit tidak masuk akal.';
        }
        $printingNumberValue = trim((string) ($in['printing_number'] ?? ''));
        if ($printingNumberValue !== '') {
            $printingNumber = filter_var($printingNumberValue, FILTER_VALIDATE_INT);
            if ($printingNumber === false || $printingNumber < 1 || $printingNumber > 65535) {
                $err['printing_number'] = 'Cetakan ke- harus berupa angka antara 1 dan 65535.';
            }
        }
        $total = (int) ($in['total_copies'] ?? 0);
        if ($total < 1 || $total > 9999) {
            $err['total_copies'] = 'Jumlah eksemplar harus 1–9999.';
        } elseif ($id !== null) {
            $required = max($this->book()->activeLoanCount($id), $this->book()->highestActiveCopyNumber($id));
            if ($total < $required) {
                $err['total_copies'] = "Jumlah eksemplar tidak boleh di bawah nomor eksemplar tertinggi yang sedang dipinjam ($required).";
            }
        }
        return $err;
    }

    protected function prepare(array $in, ?int $id): array
    {
        $in += ['isbn' => '', 'publisher' => '', 'publication_city' => '', 'cover_url' => '', 'year' => '', 'printing_number' => '', 'shelf_location' => '', 'synopsis' => '', 'classification_number' => ''];
        $total = (int) $in['total_copies'];
        $category = (new Category())->find((int) $in['category_id']);
        $rackLocation = $category
            ? ShelfLocation::forCategoryLabel((string) $category['label'])
            : null;
        $current = $id !== null ? $this->model()->find($id) : null;
        $coverFile = $current['cover_file'] ?? null;
        $coverUrl = $current['cover_url'] ?? null;

        if (isset($_FILES['cover_file']) && is_array($_FILES['cover_file']) && ($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $coverFile = $this->saveCoverFile($_FILES['cover_file'], $current['cover_file'] ?? null);
        }

        if (trim((string) ($in['cover_url'] ?? '')) !== '') {
            $coverUrl = trim((string) $in['cover_url']);
        }

        // Stok tersedia = total - yang sedang dipinjam (untuk buku baru: = total)
        $available = $total - ($id ? $this->book()->activeLoanCount($id) : 0);
        return [
            'category_id'    => (int) $in['category_id'],
            'isbn'           => $in['isbn'] !== '' ? $in['isbn'] : null,
            'call_number'    => $in['call_number'],
            // Bila nomor klasifikasi dikosongkan, samakan dengan call number
            'classification_number' => $in['classification_number'] !== '' ? $in['classification_number'] : $in['call_number'],
            'title'          => $in['title'],
            'author'         => $in['author'],
            'publisher'      => $in['publisher'] !== '' ? $in['publisher'] : null,
            'publication_city' => $in['publication_city'] !== '' ? $in['publication_city'] : null,
            'cover_file'     => $coverFile,
            'cover_url'      => $coverUrl,
            'year'           => $in['year'] !== '' ? (int) $in['year'] : null,
            'printing_number' => $in['printing_number'] !== '' ? (int) $in['printing_number'] : null,
            'total_copies'   => $total,
            'available_copies' => $available,
            'shelf_location' => $rackLocation ?? ($in['shelf_location'] !== '' ? $in['shelf_location'] : null),
            'synopsis'       => $in['synopsis'] !== '' ? $in['synopsis'] : null,
        ];
    }

    protected function rows(string $q): array
    {
        return $this->book()->allWithCategory($q);
    }

    protected function formData(?array $record = null): array
    {
        $categories = (new Category())->all('name ASC');
        $rackByCategory = [];
        foreach ($categories as $category) {
            $rackByCategory[(int) $category['id']] = ShelfLocation::forCategoryLabel((string) $category['label']) ?? '';
        }

        return [
            'categories' => $categories,
            'rackByCategory' => $rackByCategory,
            'shelfRacks' => ShelfLocation::all(),
            'copies' => $record ? $this->book()->copiesForBook((int) $record['id']) : [],
        ];
    }

    protected function indexData(): array
    {
        return ['shelfRacks' => ShelfLocation::all()];
    }

    protected function deleteBlocker(int $id): ?string
    {
        if ($this->book()->hasLoans($id)) {
            return 'Buku tidak dapat dihapus karena memiliki riwayat peminjaman.';
        }
        return $this->book()->hasReservations($id) ? 'Buku tidak dapat dihapus karena memiliki riwayat atau antrean reservasi.' : null;
    }

    private function book(): Book { return $this->book ??= new Book(); }

    private function saveCoverFile(array $file, ?string $oldFile = null): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
            return $oldFile;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) {
            return $oldFile;
        }

        $dir = ROOT_PATH . '/uploads/covers';
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            return $oldFile;
        }

        $filename = 'cover_' . uniqid('', true) . '.' . $allowed[$mime];
        $target = $dir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return $oldFile;
        }

        if ($oldFile && $oldFile !== 'covers/' . $filename) {
            $oldPath = ROOT_PATH . '/uploads/' . ltrim($oldFile, '/');
            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        return 'covers/' . $filename;
    }
}
