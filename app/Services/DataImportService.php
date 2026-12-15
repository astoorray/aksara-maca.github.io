<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Models\Book;
use App\Models\Category;
use App\Models\Member;
use App\Services\ShelfLocation;
use DateTimeImmutable;
use PDOException;
use RuntimeException;

final class DataImportService
{
    private const SCHEMAS = [
        'books' => [
            'required' => ['category', 'title', 'author', 'call_number', 'total_copies'],
            'allowed' => [
                'category', 'isbn', 'call_number', 'classification_number', 'title', 'author',
                'publisher', 'publication_city', 'year', 'printing_number', 'total_copies', 'shelf_location', 'synopsis',
            ],
        ],
        'members' => [
            'required' => ['member_code', 'name'],
            'allowed' => ['member_code', 'name', 'email', 'phone', 'address', 'status', 'joined_at'],
        ],
    ];

    private Book $books;
    private Member $members;
    private array $categories = [];
    private array $existingIsbns = [];
    private array $existingCallNumbers = [];
    private array $existingMemberCodes = [];

    public function __construct()
    {
        $this->books = new Book();
        $this->members = new Member();
        foreach ($this->books->importDuplicateKeys() as $row) {
            $isbn = self::normalizeIsbn((string) ($row['isbn'] ?? ''));
            if ($isbn !== '') {
                $this->existingIsbns[$isbn] = true;
            }
            $this->existingCallNumbers[self::normalizeLookup((string) $row['call_number'])] = true;
        }
        foreach ($this->members->importDuplicateCodes() as $row) {
            $this->existingMemberCodes[self::normalizeLookup((string) $row['member_code'])] = true;
        }
        foreach ((new Category())->all('name ASC') as $category) {
            foreach (['name', 'slug', 'label'] as $field) {
                $value = trim((string) ($category[$field] ?? ''));
                if ($value !== '') {
                    $this->categories[self::normalizeLookup($value)] = $category;
                }
            }
        }
    }

    public static function headers(string $dataset): array
    {
        return self::SCHEMAS[$dataset]['allowed'] ?? [];
    }

    /**
     * @param array{headers: list<string>, rows: list<array{line: int, values: list<string>, has_formula: bool}>} $parsed
     */
    public function preview(string $dataset, array $parsed): array
    {
        if (!isset(self::SCHEMAS[$dataset])) {
            throw new RuntimeException('Jenis data impor tidak dikenal.');
        }

        $headerMap = $this->mapHeaders($dataset, $parsed['headers']);
        if (isset($headerMap['error'])) {
            return [
                'file_error' => $headerMap['error'],
                'preview_rows' => [],
                'valid_rows' => [],
                'failed_rows' => [],
                'total' => 0,
            ];
        }

        $validRows = [];
        $previewRows = [];
        $failedRows = [];
        $seen = [];
        foreach ($parsed['rows'] as $sourceRow) {
            $display = [];
            $errors = [];
            if ($sourceRow['has_formula']) {
                $errors[] = 'Rumus spreadsheet tidak didukung; gunakan nilai tetap.';
            }

            if (count($sourceRow['values']) > count($headerMap)) {
                $extraValues = array_slice($sourceRow['values'], count($headerMap));
                if (array_filter($extraValues, static fn(string $value): bool => $value !== '')) {
                    $errors[] = 'Baris memiliki data di luar kolom yang diberi nama.';
                }
            }

            foreach ($headerMap as $index => $field) {
                if ($field !== null) {
                    $display[$field] = trim($sourceRow['values'][$index] ?? '');
                }
            }

            $validated = $dataset === 'books'
                ? $this->validateBookRow($display, $seen)
                : $this->validateMemberRow($display, $seen);
            $errors = array_merge($errors, $validated['errors']);
            $errors = array_values(array_unique($errors));

            $previewRows[] = [
                'line' => $sourceRow['line'],
                'values' => $display,
                'errors' => $errors,
            ];
            if ($errors) {
                $failedRows[] = [
                    'line' => $sourceRow['line'],
                    'values' => $display,
                    'reason' => implode(' ', $errors),
                ];
                continue;
            }

            foreach ($validated['duplicate_keys'] as $key) {
                $seen[$key] = true;
            }
            $validRows[] = [
                'line' => $sourceRow['line'],
                'data' => $validated['data'],
            ];
        }

        return [
            'file_error' => null,
            'preview_rows' => $previewRows,
            'valid_rows' => $validRows,
            'failed_rows' => $failedRows,
            'total' => count($previewRows),
        ];
    }

    public function import(string $dataset, array $rows): array
    {
        if (!isset(self::SCHEMAS[$dataset])) {
            throw new RuntimeException('Jenis data impor tidak dikenal.');
        }

        $imported = 0;
        $failedRows = [];
        foreach ($rows as $row) {
            $line = (int) ($row['line'] ?? 0);
            $data = $row['data'] ?? [];
            $duplicate = $dataset === 'books'
                ? $this->bookDuplicateReason($data)
                : $this->memberDuplicateReason($data);
            if ($duplicate !== null) {
                $failedRows[] = ['line' => $line, 'values' => $data, 'reason' => $duplicate];
                continue;
            }

            try {
                if ($dataset === 'books') {
                    $this->books->create($data);
                    $isbn = self::normalizeIsbn((string) ($data['isbn'] ?? ''));
                    if ($isbn !== '') {
                        $this->existingIsbns[$isbn] = true;
                    }
                    $this->existingCallNumbers[self::normalizeLookup((string) $data['call_number'])] = true;
                } else {
                    $this->members->create($data);
                    $this->existingMemberCodes[self::normalizeLookup((string) $data['member_code'])] = true;
                }
                $imported++;
            } catch (PDOException $error) {
                if (($error->errorInfo[0] ?? $error->getCode()) !== '23000') {
                    throw $error;
                }
                $failedRows[] = [
                    'line' => $line,
                    'values' => $data,
                    'reason' => 'Data berbenturan dengan batasan unik atau relasi database; periksa kembali duplikasi dan kategori.',
                ];
            }
        }

        return ['imported' => $imported, 'failed_rows' => $failedRows];
    }

    private function mapHeaders(string $dataset, array $headers): array
    {
        while ($headers && trim((string) end($headers)) === '') {
            array_pop($headers);
        }
        $aliases = [
            'books' => [
                'category_name' => 'category',
                'category_slug' => 'category',
                'category_code' => 'category',
                'kode_kategori' => 'category',
                'book_title' => 'title',
                'publication_year' => 'year',
                'cetakan_ke' => 'printing_number',
                'cetakan_ke_' => 'printing_number',
                'copies' => 'total_copies',
            ],
            'members' => [
                'kode_anggota' => 'member_code',
                'nama' => 'name',
                'nomor_telepon' => 'phone',
                'tanggal_bergabung' => 'joined_at',
            ],
        ][$dataset];

        $mapped = [];
        $seen = [];
        foreach ($headers as $index => $header) {
            $normalized = self::normalizeHeader((string) $header);
            if ($normalized === '') {
                return ['error' => 'Setiap kolom harus memiliki nama pada baris pertama.'];
            }
            $field = $aliases[$normalized] ?? $normalized;
            if (!in_array($field, self::SCHEMAS[$dataset]['allowed'], true)) {
                return ['error' => 'Kolom “' . $header . '” tidak dikenali. Gunakan template yang disediakan.'];
            }
            if (isset($seen[$field])) {
                return ['error' => 'Kolom “' . $field . '” tercantum lebih dari satu kali.'];
            }
            $seen[$field] = true;
            $mapped[$index] = $field;
        }

        $missing = array_diff(self::SCHEMAS[$dataset]['required'], array_values($mapped));
        if ($missing) {
            return ['error' => 'Kolom wajib belum tersedia: ' . implode(', ', $missing) . '.'];
        }
        return $mapped;
    }

    private function validateBookRow(array $input, array $seen): array
    {
        $input += array_fill_keys(self::SCHEMAS['books']['allowed'], '');
        $rules = [
            'category' => 'required|max:120',
            'title' => 'required|max:200',
            'author' => 'required|max:150',
            'isbn' => 'max:20',
            'call_number' => 'required|max:50',
            'classification_number' => 'max:50',
            'publisher' => 'max:150',
            'publication_city' => 'max:100',
            'year' => 'int',
            'total_copies' => 'required|int',
            'shelf_location' => 'max:30',
        ];
        $labels = [
            'category' => 'Kategori',
            'title' => 'Judul',
            'author' => 'Penulis',
            'isbn' => 'ISBN',
            'call_number' => 'Call number',
            'classification_number' => 'Nomor klasifikasi',
            'publisher' => 'Penerbit',
            'publication_city' => 'Kota terbit',
            'year' => 'Tahun terbit',
            'printing_number' => 'Cetakan ke-',
            'total_copies' => 'Jumlah eksemplar',
            'shelf_location' => 'Lokasi rak',
        ];
        $errors = array_values(Validator::make($input, $rules, $labels)->errors());
        $category = $this->categories[self::normalizeLookup($input['category'])] ?? null;
        if (!$category) {
            $errors[] = 'Kategori harus cocok dengan nama atau slug kategori yang sudah tersedia.';
        }

        $year = $input['year'] === '' ? null : (int) $input['year'];
        if ($year !== null && ($year < 1000 || $year > (int) date('Y') + 1)) {
            $errors[] = 'Tahun terbit harus berada pada rentang 1000 sampai tahun depan.';
        }
        $printingNumber = $input['printing_number'] === '' ? null : filter_var($input['printing_number'], FILTER_VALIDATE_INT);
        if ($printingNumber !== null && ($printingNumber === false || $printingNumber < 1 || $printingNumber > 65535)) {
            $errors[] = 'Cetakan ke- harus berupa angka antara 1 dan 65535.';
        }
        $copies = filter_var($input['total_copies'], FILTER_VALIDATE_INT);
        if ($copies !== false && ($copies < 1 || $copies > 9999)) {
            $errors[] = 'Jumlah eksemplar harus 1 sampai 9999.';
        }

        $isbn = trim($input['isbn']);
        $isbnKey = strtoupper((string) preg_replace('/[\s-]+/', '', $isbn));
        if ($isbn !== '' && !preg_match('/^(?:\d{9}[\dX]|\d{13})$/i', $isbnKey)) {
            $errors[] = 'ISBN harus terdiri dari 10 atau 13 karakter angka (ISBN-10 boleh berakhir X); tanda hubung diperbolehkan.';
        }
        $callKey = self::normalizeLookup($input['call_number']);
        if ($isbnKey !== '' && isset($this->existingIsbns[$isbnKey])) {
            $errors[] = 'ISBN sudah tercatat pada koleksi.';
        } elseif ($isbnKey !== '' && isset($seen['isbn:' . $isbnKey])) {
            $errors[] = 'ISBN duplikat pada berkas impor.';
        }
        if ($callKey !== '' && isset($this->existingCallNumbers[$callKey])) {
            $errors[] = 'Call number sudah tercatat pada koleksi.';
        } elseif ($callKey !== '' && isset($seen['call:' . $callKey])) {
            $errors[] = 'Call number duplikat pada berkas impor.';
        }

        $data = [];
        if (!$errors && $category && $copies !== false) {
            $data = [
                'category_id' => (int) $category['id'],
                'isbn' => $isbn !== '' ? $isbn : null,
                'call_number' => $input['call_number'],
                'classification_number' => $input['classification_number'] !== '' ? $input['classification_number'] : $input['call_number'],
                'title' => $input['title'],
                'author' => $input['author'],
                'publisher' => $input['publisher'] !== '' ? $input['publisher'] : null,
                'publication_city' => $input['publication_city'] !== '' ? $input['publication_city'] : null,
                'cover_file' => null,
                'cover_url' => null,
                'year' => $year,
                'printing_number' => $printingNumber,
                'total_copies' => $copies,
                'available_copies' => $copies,
                'shelf_location' => ShelfLocation::forCategoryLabel((string) $category['label'])
                    ?? ($input['shelf_location'] !== '' ? $input['shelf_location'] : null),
                'synopsis' => $input['synopsis'] !== '' ? $input['synopsis'] : null,
            ];
        }

        return [
            'data' => $data,
            'errors' => array_values(array_unique($errors)),
            'duplicate_keys' => !$errors ? array_filter(['isbn:' . $isbnKey, 'call:' . $callKey], static fn(string $key): bool => !str_ends_with($key, ':')) : [],
        ];
    }

    private function validateMemberRow(array $input, array $seen): array
    {
        $input += array_fill_keys(self::SCHEMAS['members']['allowed'], '');
        if ($input['status'] === '') {
            $input['status'] = 'aktif';
        }
        if ($input['joined_at'] === '') {
            $input['joined_at'] = date('Y-m-d');
        }

        $rules = [
            'member_code' => 'required|max:20',
            'name' => 'required|max:100',
            'email' => 'email|max:120',
            'phone' => 'max:25',
            'address' => 'max:255',
            'status' => 'required|in:aktif,nonaktif',
            'joined_at' => 'required|date',
        ];
        $labels = [
            'member_code' => 'Kode anggota',
            'name' => 'Nama',
            'email' => 'Email',
            'phone' => 'Telepon',
            'address' => 'Alamat',
            'status' => 'Status',
            'joined_at' => 'Tanggal bergabung',
        ];
        $errors = array_values(Validator::make($input, $rules, $labels)->errors());
        $codeKey = self::normalizeLookup($input['member_code']);
        if ($codeKey !== '' && isset($this->existingMemberCodes[$codeKey])) {
            $errors[] = 'Kode anggota sudah terdaftar.';
        } elseif ($codeKey !== '' && isset($seen['member:' . $codeKey])) {
            $errors[] = 'Kode anggota duplikat pada berkas impor.';
        }
        if ($input['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $input['phone'])) {
            $errors[] = 'Nomor telepon harus berisi 6–25 angka atau karakter + - ( ).';
        }
        if ($input['joined_at'] !== '' && !$this->isIsoDate($input['joined_at'])) {
            $errors[] = 'Tanggal bergabung harus memakai format YYYY-MM-DD dan merupakan tanggal yang valid.';
        }

        $data = [];
        if (!$errors) {
            $data = [
                'member_code' => $input['member_code'],
                'name' => $input['name'],
                'email' => $input['email'] !== '' ? $input['email'] : null,
                'phone' => $input['phone'] !== '' ? $input['phone'] : null,
                'address' => $input['address'] !== '' ? $input['address'] : null,
                'status' => $input['status'],
                'joined_at' => $input['joined_at'],
            ];
        }

        return [
            'data' => $data,
            'errors' => array_values(array_unique($errors)),
            'duplicate_keys' => !$errors ? ['member:' . $codeKey] : [],
        ];
    }

    private function bookDuplicateReason(array $data): ?string
    {
        if (!empty($data['isbn']) && isset($this->existingIsbns[self::normalizeIsbn((string) $data['isbn'])])) {
            return 'ISBN sudah digunakan oleh koleksi yang tersimpan.';
        }
        if (isset($this->existingCallNumbers[self::normalizeLookup((string) $data['call_number'])])) {
            return 'Call number sudah digunakan oleh koleksi yang tersimpan.';
        }
        return null;
    }

    private function memberDuplicateReason(array $data): ?string
    {
        return isset($this->existingMemberCodes[self::normalizeLookup((string) $data['member_code'])])
            ? 'Kode anggota sudah digunakan oleh anggota yang tersimpan.'
            : null;
    }

    private function isIsoDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
    }

    private static function normalizeHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = preg_replace('/[\s\-]+/', '_', $header) ?? '';
        return preg_replace('/[^a-z0-9_]/', '', $header) ?? '';
    }

    private static function normalizeLookup(string $value): string
    {
        return mb_strtolower(trim($value), 'UTF-8');
    }

    private static function normalizeIsbn(string $value): string
    {
        return strtoupper((string) preg_replace('/[\s-]+/', '', $value));
    }
}
