<?php
use App\Core\Auth;
$nav  = $nav ?? '';
$user = Auth::user();
$items = [
    'dashboard'  => ['admin/index.php',      'Dasbor',     '◈'],
];
$isAdmin = Auth::isAdmin();
$memberMenuActive = in_array($nav, ['members', 'member-data-tools'], true);
$loanMenuActive = in_array($nav, ['loans', 'extensions', 'reservations', 'loan-settings'], true);
$bookMenuActive = in_array($nav, ['books', 'book-copy-labels', 'book-call-number-labels', 'stocktake', 'book-data-tools'], true);
$bookInputActive = in_array($nav, ['books', 'book-data-tools'], true);
$bookLabelPage = in_array($nav, ['book-copy-labels', 'book-call-number-labels'], true);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title><?= e($title ?? 'Admin') ?> — Aksara Maca</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&family=EB+Garamond:wght@400;500;600;700&family=Noto+Sans+Javanese:wght@400;500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin-body <?= $bookLabelPage ? 'book-label-admin' : '' ?>">
<?php require __DIR__ . '/_skip-link.php'; ?>
<div class="admin-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand sidebar-brand" href="<?= url('index.php') ?>">
            <img class="brand-logo" src="<?= asset('images/logo-aksara-maca-sidebar.png') ?>" alt="Aksara Maca — Maca, Mangerteni, Ian Ngrembaka">
        </a>
        <nav class="side-nav" aria-label="Menu admin">
            <?php foreach ($items as $key => [$href, $label, $icon]): ?>
                <a href="<?= url($href) ?>" class="<?= $nav === $key ? 'active' : '' ?>" <?= $nav === $key ? 'aria-current="page"' : '' ?>><span><?= $icon ?></span><?= e($label) ?></a>
            <?php endforeach; ?>
            <div class="side-nav-group <?= $bookMenuActive ? 'is-active is-open' : '' ?>">
                <div class="side-nav-group__header">
                    <a href="<?= url('admin/books.php') ?>" class="side-nav-parent <?= $nav === 'books' ? 'active' : '' ?>" <?= $nav === 'books' ? 'aria-current="page"' : '' ?>>
                        <span>❧</span><span class="side-nav-parent__label">Buku</span>
                    </a>
                    <button class="side-nav-toggle" type="button" aria-label="Menu buku" aria-expanded="<?= $bookMenuActive ? 'true' : 'false' ?>" aria-controls="book-subnav"><span aria-hidden="true">⌄</span></button>
                </div>
                <div class="side-nav-subnav" id="book-subnav" aria-label="Menu buku">
                    <a href="<?= url('admin/books.php') ?>" class="<?= $bookInputActive ? 'active' : '' ?>" <?= $bookInputActive ? 'aria-current="page"' : '' ?>>Input</a>
                    <a href="<?= url('admin/book-copies-print.php') ?>" class="<?= $nav === 'book-copy-labels' ? 'active' : '' ?>" <?= $nav === 'book-copy-labels' ? 'aria-current="page"' : '' ?>>Cetak Eksemplar</a>
                    <a href="<?= url('admin/call-number-labels.php') ?>" class="<?= $nav === 'book-call-number-labels' ? 'active' : '' ?>" <?= $nav === 'book-call-number-labels' ? 'aria-current="page"' : '' ?>>Cetak Label Call Number</a>
                    <a href="<?= url('admin/stock-opname.php') ?>" class="<?= $nav === 'stocktake' ? 'active' : '' ?>" <?= $nav === 'stocktake' ? 'aria-current="page"' : '' ?>>Stock Opname</a>
                </div>
            </div>
            <a href="<?= url('admin/categories.php') ?>" class="<?= $nav === 'categories' ? 'active' : '' ?>" <?= $nav === 'categories' ? 'aria-current="page"' : '' ?>><span>✳</span>Kategori</a>
            <a href="<?= url('admin/journals.php') ?>" class="<?= $nav === 'journals' ? 'active' : '' ?>" <?= $nav === 'journals' ? 'aria-current="page"' : '' ?>><span>▤</span>Input Jurnal</a>
            <div class="side-nav-group <?= $memberMenuActive ? 'is-active is-open' : '' ?>">
                <div class="side-nav-group__header">
                    <a href="<?= url('admin/members.php') ?>" class="side-nav-parent <?= $nav === 'members' ? 'active' : '' ?>" <?= $nav === 'members' ? 'aria-current="page"' : '' ?>>
                        <span>☼</span><span class="side-nav-parent__label">Anggota</span>
                    </a>
                    <button class="side-nav-toggle" type="button" aria-label="Menu anggota" aria-expanded="<?= $memberMenuActive ? 'true' : 'false' ?>" aria-controls="member-subnav"><span aria-hidden="true">⌄</span></button>
                </div>
                <div class="side-nav-subnav" id="member-subnav" aria-label="Menu anggota">
                    <a href="<?= url('admin/members.php') ?>" class="<?= $nav === 'members' ? 'active' : '' ?>" <?= $nav === 'members' ? 'aria-current="page"' : '' ?>>Daftar Anggota</a>
                    <a href="<?= url('admin/data-tools.php?section=members') ?>" class="<?= $nav === 'member-data-tools' ? 'active' : '' ?>" <?= $nav === 'member-data-tools' ? 'aria-current="page"' : '' ?>>Import / Export</a>
                </div>
            </div>
            <div class="side-nav-group <?= $loanMenuActive ? 'is-active is-open' : '' ?>">
                <div class="side-nav-group__header">
                    <a href="<?= url('admin/loans.php') ?>" class="side-nav-parent <?= $nav === 'loans' ? 'active' : '' ?>" <?= $nav === 'loans' ? 'aria-current="page"' : '' ?>>
                        <span>⌘</span><span class="side-nav-parent__label">Peminjaman</span>
                    </a>
                    <button class="side-nav-toggle" type="button" aria-label="Menu peminjaman" aria-expanded="<?= $loanMenuActive ? 'true' : 'false' ?>" aria-controls="loan-subnav"><span aria-hidden="true">⌄</span></button>
                </div>
                <div class="side-nav-subnav" id="loan-subnav" aria-label="Menu peminjaman">
                    <a href="<?= url('admin/reservations.php') ?>" class="<?= $nav === 'reservations' ? 'active' : '' ?>" <?= $nav === 'reservations' ? 'aria-current="page"' : '' ?>>Reservasi Koleksi</a>
                    <a href="<?= url('admin/extensions.php') ?>" class="<?= $nav === 'extensions' ? 'active' : '' ?>" <?= $nav === 'extensions' ? 'aria-current="page"' : '' ?>>Permohonan Perpanjangan</a>
                    <?php if ($isAdmin): ?>
                        <a href="<?= url('admin/loan-settings.php') ?>" class="<?= $nav === 'loan-settings' ? 'active' : '' ?>" <?= $nav === 'loan-settings' ? 'aria-current="page"' : '' ?>>Pengaturan Peminjaman</a>
                    <?php endif; ?>
                </div>
            </div>
            <a href="<?= url('admin/data-tools.php?section=reports') ?>" class="<?= $nav === 'reports' ? 'active' : '' ?>" <?= $nav === 'reports' ? 'aria-current="page"' : '' ?>><span>▧</span>Laporan</a>
            <?php if ($isAdmin): ?>
                <a href="<?= url('admin/users.php') ?>" class="<?= $nav === 'users' ? 'active' : '' ?>" <?= $nav === 'users' ? 'aria-current="page"' : '' ?>><span>♙</span>Manajemen User</a>
                <a href="<?= url('admin/rekomendasi-buku.php') ?>" class="<?= $nav === 'recommendations' ? 'active' : '' ?>" <?= $nav === 'recommendations' ? 'aria-current="page"' : '' ?>><span>✳</span>Rekomendasi Buku</a>
                <a href="<?= url('admin/kritik-saran.php') ?>" class="<?= $nav === 'feedback' ? 'active' : '' ?>" <?= $nav === 'feedback' ? 'aria-current="page"' : '' ?>><span>✉</span>Kritik &amp; Saran</a>
            <?php endif; ?>
        </nav>
        <div class="side-foot">
            <a href="<?= url('index.php') ?>" class="side-link">↗ Lihat situs</a>
            <form method="post" action="<?= url('logout.php') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="side-link side-logout">⎋ Keluar</button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-top">
            <button type="button" class="menu-toggle admin-toggle" id="sidebarToggle" aria-controls="sidebar" aria-expanded="false">☰</button>
            <h1 class="admin-title"><?= e($title ?? '') ?></h1>
            <div class="admin-user"><strong><?= e($user['name'] ?? '') ?></strong><small><?= e(ucfirst($user['role'] ?? '')) ?></small></div>
        </header>
        <div class="flash-wrap flash-admin"><?php require __DIR__ . '/_flash.php'; ?></div>
        <main class="admin-content" id="main-content"><?= $content ?></main>
    </div>
</div>
<script src="<?= asset('js/app.js') ?>"></script>
<script src="<?= asset('js/admin.js') ?>"></script>
</body>
</html>
