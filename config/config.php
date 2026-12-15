<?php
declare(strict_types=1);

$environmentValue = static function (string $name, mixed $default = null): mixed {
    $value = getenv($name);
    return $value === false || $value === '' ? $default : $value;
};

$config = [
    'app' => [
        'name'     => 'Aksara Maca',
        'timezone' => 'Asia/Jakarta',
        'debug'    => filter_var($environmentValue('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        'base_url' => $environmentValue('APP_BASE_URL'),
    ],
    'db' => [
        'host'    => $environmentValue('DB_HOST', '127.0.0.1'),
        'port'    => (int) $environmentValue('DB_PORT', '3308'),
        'name'    => $environmentValue('DB_NAME', 'aksara_maca'),
        'user'    => $environmentValue('DB_USER', 'root'),
        'pass'    => $environmentValue('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'loan' => [
        'days'         => 7,     // lama peminjaman (hari)
        'fine_per_day' => 500,   // denda per hari keterlambatan (Rp)
    ],
];

$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (!is_array($localConfig)) {
        throw new UnexpectedValueException('config/config.local.php harus mengembalikan array konfigurasi.');
    }
    $config = array_replace_recursive($config, $localConfig);
}

return $config;