<nav class="tabs book-management-tabs" aria-label="Menu pengelolaan buku">
    <a href="<?= url('admin/books.php') ?>" class="<?= ($nav ?? '') === 'books' ? 'active' : '' ?>" <?= ($nav ?? '') === 'books' ? 'aria-current="page"' : '' ?>>Input</a>
    <a href="<?= url('admin/book-copies-print.php') ?>" class="<?= ($nav ?? '') === 'book-copy-labels' ? 'active' : '' ?>" <?= ($nav ?? '') === 'book-copy-labels' ? 'aria-current="page"' : '' ?>>Cetak Eksemplar</a>
    <a href="<?= url('admin/call-number-labels.php') ?>" class="<?= ($nav ?? '') === 'book-call-number-labels' ? 'active' : '' ?>" <?= ($nav ?? '') === 'book-call-number-labels' ? 'aria-current="page"' : '' ?>>Cetak Label Call Number</a>
    <a href="<?= url('admin/stock-opname.php') ?>" class="<?= ($nav ?? '') === 'stocktake' ? 'active' : '' ?>" <?= ($nav ?? '') === 'stocktake' ? 'aria-current="page"' : '' ?>>Stock Opname</a>
    <a href="<?= url('admin/data-tools.php?section=books') ?>" class="<?= ($nav ?? '') === 'book-data-tools' ? 'active' : '' ?>" <?= ($nav ?? '') === 'book-data-tools' ? 'aria-current="page"' : '' ?>>Import / Export</a>
</nav>
