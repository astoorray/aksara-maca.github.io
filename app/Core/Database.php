<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

/** Koneksi PDO tunggal (singleton). */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct() {}

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $c   = Config::get('db');
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);
            try {
                self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                http_response_code(500);
                $detail = Config::get('app.debug') ? '<br><small>' . e($e->getMessage()) . '</small>' : '';
                exit('<h2 style="font-family:sans-serif">Database belum siap.</h2><p style="font-family:sans-serif">'
                    . 'Pastikan MySQL di XAMPP menyala dan file <code>database/aksara_maca.sql</code> sudah diimpor.'
                    . $detail . '</p>');
            }
        }
        return self::$pdo;
    }
}
