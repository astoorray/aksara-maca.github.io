<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Session;

/** Escape output HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Base URL aplikasi, mis. "/aksara-maca". */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = Config::get('app.base_url');
    if (is_string($configured)) {
        return $base = rtrim($configured, '/');
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root    = realpath(ROOT_PATH) ?: ROOT_PATH;
    $rel     = str_replace('\\', '/', substr($root, strlen($docRoot)));
    return $base = rtrim($rel, '/');
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = ROOT_PATH . '/assets/' . ltrim($path, '/');
    $ver  = is_file($file) ? '?v=' . filemtime($file) : '';
    return url('assets/' . ltrim($path, '/')) . $ver;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

/** Ambil nilai input lama (setelah validasi gagal). */
function old(string $key, mixed $default = ''): string
{
    $old = Session::get('_old', []);
    return e($old[$key] ?? $default);
}

function rupiah(float|int|string $n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

function tanggal(?string $date): string
{
    if (!$date) {
        return '—';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($date);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'kategori';
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<small class="field-error">' . e($errors[$key]) . '</small>' : '';
}

/** Render barcode Code 39 for values supported by the existing member-card barcode. */
function code39_svg(string $value, string $label = '', int $height = 28): ?string
{
    $patterns = [
        '0'=>'nnnwwnwnn','1'=>'wnnwnnnnw','2'=>'nnwwnnnnw','3'=>'wnwwnnnnn','4'=>'nnnwwnnnw','5'=>'wnnwwnnnn','6'=>'nnwwwnnnn','7'=>'nnnwnnwnw','8'=>'wnnwnnwnn','9'=>'nnwwnnwnn',
        'A'=>'wnnnnwnnw','B'=>'nnwnnwnnw','C'=>'wnwnnwnnn','D'=>'nnnnwwnnw','E'=>'wnnnwwnnn','F'=>'nnwnwwnnn','G'=>'nnnnnwwnw','H'=>'wnnnnwwnn','I'=>'nnwnnwwnn','J'=>'nnnnwwwnn',
        'K'=>'wnnnnnnww','L'=>'nnwnnnnww','M'=>'wnwnnnnwn','N'=>'nnnnwnnww','O'=>'wnnnwnnwn','P'=>'nnwnwnnwn','Q'=>'nnnnnnwww','R'=>'wnnnnnwwn','S'=>'nnwnnnwwn','T'=>'nnnnwnwwn',
        'U'=>'wwnnnnnnw','V'=>'nwwnnnnnw','W'=>'wwwnnnnnn','X'=>'nwnnwnnnw','Y'=>'wwnnwnnnn','Z'=>'nwwnwnnnn','-'=>'nwnnnnwnw','.'=>'wwnnnnwnn','$'=>'nwnwnwnnn','/'=>'nwnwnnnwn','+'=>'nwnnnwnwn','%'=>'nnnwnwnwn','*'=>'nwnnwnwnn',
    ];
    $value = strtoupper(trim($value));
    if ($value === '') {
        return null;
    }

    $barcode = '*' . $value . '*';
    $height = min(100, max(8, $height));
    $quietZone = 10;
    $x = $quietZone;
    $bars = [];
    foreach (str_split($barcode) as $character) {
        if (!isset($patterns[$character])) {
            return null;
        }
        foreach (str_split($patterns[$character]) as $position => $width) {
            $barWidth = $width === 'w' ? 3 : 1;
            if ($position % 2 === 0) {
                $bars[] = '<rect x="' . $x . '" y="0" width="' . $barWidth . '" height="' . $height . '"/>';
            }
            $x += $barWidth;
        }
        $x += 1;
    }

    $accessibleLabel = $label !== '' ? $label : 'Barcode ' . $value;
    return '<svg viewBox="0 0 ' . ($x + $quietZone) . ' ' . $height . '" role="img" aria-label="' . e($accessibleLabel) . '" xmlns="http://www.w3.org/2000/svg">' . implode('', $bars) . '</svg>';
}

/** Panjang string UTF-8 (tetap jalan walau ekstensi mbstring tidak aktif). */
function text_length(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int) preg_match_all('/./su', $s);
}

/** Kelas warna sampul otomatis (berdasarkan ID buku). */
function cover_class(int|string $id): string
{
    $colors = ['green', 'rust', 'cream', 'ink'];
    return 'cover-' . $colors[((int) $id) % 4];
}

function cover_image_url(?string $coverFile = null, ?string $coverUrl = null): ?string
{
    if (is_string($coverUrl) && trim($coverUrl) !== '') {
        return trim($coverUrl);
    }
    if (is_string($coverFile) && trim($coverFile) !== '') {
        return url('uploads/' . ltrim($coverFile, '/'));
    }
    return null;
}
