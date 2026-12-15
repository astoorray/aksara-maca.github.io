<?php
use App\Core\Auth;
$active = $active ?? '';
$title  = $title ?? 'Aksara Maca';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Aksara Maca — ruang baca, ruang bertumbuh.">
    <title><?= e($title) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500;1,600&family=Noto+Sans+Javanese:wght@400;500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
    <?php require __DIR__ . '/_skip-link.php'; ?>
    <?php if ($active === 'home') require __DIR__ . '/_accessibility.php'; ?>

    <div class="announcement"><span lang="jv" aria-hidden="true">ꦱꦱꦤꦥꦸꦱ꧀ꦠꦏ</span> ✦ RUANG BACA, RUANG BERTUMBUH ✦ <span lang="jv" aria-hidden="true">ꦩꦕꦩꦁꦼꦂꦠꦺꦤꦶ</span></div>

    <header class="site-header">
        <div class="site-header__inner">
            <a class="brand" href="<?= url('index.php') ?>" aria-label="Aksara Maca — beranda">
                <img class="brand-logo" src="<?= asset('images/logo-aksara-maca.png') ?>" alt="Aksara Maca — Maca, Mangerteni, Ian Ngrembaka">
            </a>

            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="main-nav">Menu ☰</button>

            <nav class="nav-links" id="main-nav" aria-label="Navigasi utama">
                <a class="<?= $active === 'home' ? 'active' : '' ?>" <?= $active === 'home' ? 'aria-current="page"' : '' ?> href="<?= url('index.php') ?>">Beranda</a>
                <a class="<?= $active === 'catalog' ? 'active' : '' ?>" <?= $active === 'catalog' ? 'aria-current="page"' : '' ?> href="<?= url('koleksi.php') ?>">Koleksi</a>
                <a class="<?= $active === 'search' ? 'active' : '' ?>" <?= $active === 'search' ? 'aria-current="page"' : '' ?> href="<?= url('pencarian.php') ?>">Pencarian</a>
                <a href="<?= url('index.php#layanan') ?>">Layanan</a>
                <?php if (Auth::check() && in_array(Auth::user()['role'] ?? '', ['admin', 'petugas'], true)): ?>
                    <a href="<?= url('admin/books.php') ?>">Input Bibliografi</a>
                    <a class="nav-login" href="<?= url('admin/index.php') ?>">Dasbor <span>↗</span></a>
                    <form class="nav-logout" method="post" action="<?= url('logout.php') ?>">
                        <?= csrf_field() ?>
                        <button type="submit">Keluar</button>
                    </form>
                <?php elseif (Auth::check()): ?>
                    <?php if ((Auth::user()['role'] ?? '') === 'user'): ?><a class="<?= $active === 'loans' ? 'active' : '' ?>" <?= $active === 'loans' ? 'aria-current="page"' : '' ?> href="<?= url('peminjaman-saya.php') ?>">Peminjaman Saya</a><?php endif; ?>
                    <form class="nav-logout" method="post" action="<?= url('logout.php') ?>">
                        <?= csrf_field() ?>
                        <button type="submit">Keluar</button>
                    </form>
                <?php else: ?>
                    <a class="nav-login" href="<?= url('login.php') ?>">Masuk / Daftar <span>↗</span></a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <div class="flash-wrap"><?php require __DIR__ . '/_flash.php'; ?></div>

    <main id="main-content">
        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="site-footer__inner">
            <a class="brand footer-brand" href="<?= url('index.php') ?>">
                <img class="brand-logo" src="<?= asset('images/logo-aksara-maca.png') ?>" alt="Aksara Maca — Maca, Mangerteni, Ian Ngrembaka">
            </a>

            <div class="footer-links">
                <div>
                    <h4>Navigasi</h4>
                    <a href="<?= url('index.php') ?>">Beranda</a>
                    <a href="<?= url('koleksi.php') ?>">Koleksi</a>
                    <a href="<?= url('pencarian.php') ?>">Pencarian</a>
                    <a href="<?= url('index.php#layanan') ?>">Layanan</a>
                    <?php if (Auth::check() && in_array(Auth::user()['role'] ?? '', ['admin', 'petugas'], true)): ?><a href="<?= url('admin/books.php') ?>">Input Bibliografi</a><?php endif; ?>
                </div>
                <div>
                    <h4>Partisipasi Pemustaka</h4>
                    <a href="<?= url('rekomendasi-buku.php') ?>">Rekomendasi Buku</a>
                    <a href="<?= url('kritik-saran.php') ?>">Kritik dan Saran</a>
                </div>
                <div class="footer-contact">
                    <h4>Aksara Maca</h4>
                    <span>Senin – Jumat</span>
                    <span>08.00 – 15.30 WIB</span>
                    <address>Jl. Bugisan Selatan No.48 Dongkelan Kauman, Tirtonirmolo, Kec. Kasihan, Kabupaten Bantul, Daerah Istimewa Yogyakarta 55184</address>
                </div>
                <div class="footer-contact">
                    <h4>Hubungi kami</h4>
                    <a href="tel:+6281234567890"><span aria-hidden="true">☎</span> +62 812-3456-7890</a>
                    <a href="mailto:sapa@aksaramaca.id">✉ sapa@aksaramaca.id</a>
                    <a href="mailto:info@aksaramaca.id">✉ info@aksaramaca.id</a>
                    <div class="footer-social">
                        <a class="footer-social__item" href="https://www.instagram.com/aksaramaca/" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <rect x="3" y="3" width="18" height="18" rx="5"></rect>
                                <circle cx="12" cy="12" r="4"></circle>
                                <circle class="footer-social__dot" cx="17.5" cy="6.8" r="1"></circle>
                            </svg>
                            <span>@aksaramaca</span>
                        </a>
                        <span class="footer-social__item">
                            <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                                <path d="M23 7.1a3 3 0 0 0-2.1-2.1C19 4.5 12 4.5 12 4.5s-7 0-8.9.5A3 3 0 0 0 1 7.1 31 31 0 0 0 .5 12a31 31 0 0 0 .5 4.9A3 3 0 0 0 3.1 19c1.9.5 8.9.5 8.9.5s7 0 8.9-.5a3 3 0 0 0 2.1-2.1 31 31 0 0 0 .5-4.9 31 31 0 0 0-.5-4.9Z"></path>
                                <path class="footer-social__play" d="m9.8 15.5 5.8-3.5-5.8-3.5v7Z"></path>
                            </svg>
                            <span>Aksara Maca Channel</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        <div class="site-footer__bottom">
            <p>© <?= date('Y') ?> Aksara Maca. Semua hak dilindungi.</p>
            <span>WCAG 2.2 AA · Kebijakan Privasi</span>
        </div>
    </footer>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
