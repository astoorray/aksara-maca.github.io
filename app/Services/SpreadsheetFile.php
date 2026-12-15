<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeInterface;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\Common\Creator\ReaderEntityFactory;
use OpenSpout\Writer\Common\Creator\WriterEntityFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;
use RuntimeException;

final class SpreadsheetFile
{
    private const MAX_SCANNED_ROWS = 10000;
    private const MAX_DATA_ROWS = 2000;
    private const MAX_XLS_COLUMNS = 32;

    /**
     * @return array{headers: list<string>, rows: list<array{line: int, values: list<string>, has_formula: bool}>}
     */
    public static function readFirstSheet(string $path, string $format): array
    {
        if ($format === 'csv') {
            $reader = ReaderEntityFactory::createCSVReader();
            $reader->setFieldDelimiter(self::detectDelimiter($path));
            $reader->setFieldEnclosure('"');
            $reader->setEncoding('UTF-8');
        } elseif ($format === 'xlsx') {
            self::validateXlsxArchive($path);
            $reader = ReaderEntityFactory::createXLSXReader();
        } elseif ($format === 'xls') {
            return self::readLegacyXls($path);
        } else {
            throw new RuntimeException('Format berkas tidak didukung.');
        }

        $reader->setShouldFormatDates(true);
        $reader->setShouldPreserveEmptyRows(true);
        $reader->open($path);

        $headers = null;
        $rows = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    if ($line > self::MAX_SCANNED_ROWS) {
                        throw new RuntimeException('Berkas memiliki terlalu banyak baris. Batas pemeriksaan adalah 10.000 baris.');
                    }

                    $values = array_map(static fn(mixed $value): string => self::cellToString($value), $row->toArray());
                    if ($line === 1) {
                        $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', $values[0] ?? '') ?? '';
                        $headers = array_map(static fn(string $value): string => trim($value), $values);
                        continue;
                    }

                    if (!array_filter($values, static fn(string $value): bool => $value !== '')) {
                        continue;
                    }
                    if (count($rows) >= self::MAX_DATA_ROWS) {
                        throw new RuntimeException('Berkas melebihi batas 2.000 baris data.');
                    }

                    $hasFormula = false;
                    foreach ($row->getCells() as $cell) {
                        if ($cell->isFormula()) {
                            $hasFormula = true;
                            break;
                        }
                    }
                    $rows[] = ['line' => $line, 'values' => $values, 'has_formula' => $hasFormula];
                }
                break;
            }
        } finally {
            $reader->close();
        }

        if ($headers === null || !array_filter($headers, static fn(string $header): bool => $header !== '')) {
            throw new RuntimeException('Baris pertama berkas harus berisi nama kolom.');
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @return array{headers: list<string>, rows: list<array{line: int, values: list<string>, has_formula: bool}>}
     */
    private static function readLegacyXls(string $path): array
    {
        $spreadsheet = null;
        try {
            $reader = IOFactory::createReader('Xls');
            $sheets = $reader->listWorksheetInfo($path);
            $sheetInfo = $sheets[0] ?? null;
            if (!is_array($sheetInfo)) {
                throw new RuntimeException('Berkas XLS tidak memiliki lembar kerja.');
            }

            $totalRows = (int) ($sheetInfo['totalRows'] ?? 0);
            $totalColumns = (int) ($sheetInfo['totalColumns'] ?? 0);
            if ($totalRows > self::MAX_SCANNED_ROWS) {
                throw new RuntimeException('Berkas memiliki terlalu banyak baris. Batas pemeriksaan adalah 10.000 baris.');
            }
            if ($totalColumns > self::MAX_XLS_COLUMNS) {
                throw new RuntimeException('Berkas XLS memiliki terlalu banyak kolom. Batas pemeriksaan adalah 32 kolom.');
            }

            $sheetName = (string) ($sheetInfo['worksheetName'] ?? '');
            if ($sheetName !== '') {
                $reader->setLoadSheetsOnly([$sheetName]);
            }
            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);
            $headers = null;
            $rows = [];

            for ($line = 1; $line <= $totalRows; $line++) {
                $values = [];
                $hasFormula = false;
                for ($column = 1; $column <= max(1, $totalColumns); $column++) {
                    $coordinate = Coordinate::stringFromColumnIndex($column) . $line;
                    $cell = $sheet->getCell($coordinate);
                    $value = $cell->getValue();
                    if ($cell->isFormula()) {
                        $hasFormula = true;
                    } elseif (SpreadsheetDate::isDateTime($cell) && is_numeric($value)) {
                        $value = SpreadsheetDate::excelToDateTimeObject((float) $value);
                    }
                    if ($value instanceof RichText) {
                        $value = $value->getPlainText();
                    }
                    $values[] = self::cellToString($value);
                }

                if ($line === 1) {
                    $values[0] = preg_replace('/^\xEF\xBB\xBF/', '', $values[0] ?? '') ?? '';
                    $headers = array_map(static fn(string $value): string => trim($value), $values);
                    continue;
                }
                if (!array_filter($values, static fn(string $value): bool => $value !== '')) {
                    continue;
                }
                if (count($rows) >= self::MAX_DATA_ROWS) {
                    throw new RuntimeException('Berkas melebihi batas 2.000 baris data.');
                }

                $rows[] = ['line' => $line, 'values' => $values, 'has_formula' => $hasFormula];
            }

            if ($headers === null || !array_filter($headers, static fn(string $header): bool => $header !== '')) {
                throw new RuntimeException('Baris pertama berkas harus berisi nama kolom.');
            }

            return ['headers' => $headers, 'rows' => $rows];
        } catch (\PhpOffice\PhpSpreadsheet\Exception $error) {
            throw new RuntimeException('Berkas XLS tidak valid atau tidak dapat dibaca.', 0, $error);
        } finally {
            if ($spreadsheet !== null) {
                $spreadsheet->disconnectWorksheets();
            }
        }
    }

    /**
     * @param list<array{name: string, headers: list<string>, rows: iterable<array>}> $sheets
     */
    public static function download(string $filename, string $format, array $sheets): void
    {
        if (!in_array($format, ['csv', 'xlsx'], true) || !$sheets || ($format === 'csv' && count($sheets) !== 1)) {
            throw new RuntimeException('Permintaan format ekspor tidak valid.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'aksara_export_');
        if ($tempPath === false) {
            throw new RuntimeException('Berkas sementara untuk ekspor tidak dapat dibuat.');
        }

        try {
            $writer = $format === 'csv'
                ? WriterEntityFactory::createCSVWriter()
                : WriterEntityFactory::createXLSXWriter();
            if ($format === 'csv') {
                $writer->setShouldAddBOM(true);
            }

            $opened = false;
            try {
                $writer->openToFile($tempPath);
                $opened = true;

                foreach ($sheets as $index => $sheetData) {
                    if ($format === 'xlsx') {
                        if ($index > 0) {
                            $writer->addNewSheetAndMakeItCurrent();
                        }
                        $writer->getCurrentSheet()->setName($sheetData['name']);
                    }
                    $writer->addRow(WriterEntityFactory::createRowFromArray(self::safeRow($sheetData['headers'])));
                    foreach ($sheetData['rows'] as $row) {
                        $writer->addRow(WriterEntityFactory::createRowFromArray(self::safeRow($row)));
                    }
                }

                $writer->close();
                $opened = false;
            } finally {
                if ($opened) {
                    $writer->close();
                }
            }

            $fallbackName = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'aksara-maca.' . $format;
            $contentType = $format === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            header('Content-Type: ' . $contentType);
            header('Content-Disposition: attachment; filename="' . $fallbackName . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
            header('Content-Length: ' . (string) filesize($tempPath));
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            if (readfile($tempPath) === false) {
                throw new RuntimeException('Berkas ekspor tidak dapat dikirim.');
            }
        } finally {
            if (is_file($tempPath)) {
                unlink($tempPath);
            }
        }
    }

    private static function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Berkas CSV tidak dapat dibaca.');
        }

        try {
            $line = fgets($handle);
        } finally {
            fclose($handle);
        }
        if ($line === false) {
            throw new RuntimeException('Berkas CSV kosong.');
        }

        $bestDelimiter = ',';
        $bestColumns = 1;
        foreach ([',', ';', "\t", '|'] as $delimiter) {
            $columns = count(str_getcsv(rtrim($line, "\r\n"), $delimiter, '"', '\\'));
            if ($columns > $bestColumns) {
                $bestDelimiter = $delimiter;
                $bestColumns = $columns;
            }
        }
        return $bestDelimiter;
    }

    private static function validateXlsxArchive(string $path): void
    {
        $archive = new \ZipArchive();
        if ($archive->open($path) !== true) {
            throw new RuntimeException('Berkas XLSX tidak valid atau rusak.');
        }

        $totalUncompressedBytes = 0;
        try {
            if ($archive->numFiles > 200) {
                throw new RuntimeException('Berkas XLSX berisi terlalu banyak bagian.');
            }
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $stat = $archive->statIndex($index);
                if ($stat === false) {
                    throw new RuntimeException('Bagian di dalam berkas XLSX tidak dapat dibaca.');
                }
                $totalUncompressedBytes += (int) $stat['size'];
                if ($totalUncompressedBytes > 20 * 1024 * 1024) {
                    throw new RuntimeException('Ukuran isi XLSX terlalu besar untuk diproses.');
                }
            }
        } finally {
            $archive->close();
        }
    }

    private static function cellToString(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }
        return is_scalar($value) ? trim((string) $value) : '';
    }

    private static function safeRow(array $values): array
    {
        return array_map(static function (mixed $value): mixed {
            if (is_string($value) && preg_match('/^[\x00-\x20]*[=+\-@]/', $value)) {
                return "'" . $value;
            }
            return $value;
        }, array_values($values));
    }
}
