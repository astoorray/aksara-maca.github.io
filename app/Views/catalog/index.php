<?php
$queryParams = array_filter([
    'q' => $q,
    'bidang' => $field !== 'all' ? $field : '',
    'kategori' => $slug,
    'ketersediaan' => $availability,
    'tahun_dari' => $yearFrom,
    'tahun_sampai' => $yearTo,
], static fn($value) => $value !== '' && $value !== null);
$pageUrl = static function (int $targetPage) use ($queryParams): string {
    return url('pencarian.php?' . http_build_query($queryParams + ['page' => $targetPage]));
};
?>
<section class="section-wrap opac-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Online Public Access Catalog</p>
            <h1>Pencarian Katalog</h1>
        </div>
        <p>Telusuri koleksi Aksara Maca berdasarkan judul, penulis, kategori, atau nomor klasifikasi.</p>
    </div>

    <form class="opac-search" id="opac-search" method="get" action="<?= url('pencarian.php') ?>" role="search">
        <label for="opac-query">Cari koleksi</label>
        <div class="opac-search__main">
            <input id="opac-query" type="search" name="q" value="<?= e($q) ?>" placeholder="Masukkan kata kunci pencarian..." maxlength="120">
            <button class="button button-primary" type="submit">Cari katalog <span aria-hidden="true">↗</span></button>
        </div>
        <details class="opac-advanced" <?= $q !== '' || $field !== 'all' || $slug !== '' || $availability !== '' || $yearFrom !== null || $yearTo !== null ? 'open' : '' ?>>
            <summary>Filter pencarian lanjutan</summary>
            <div class="opac-advanced__grid">
                <label>
                    Cari berdasarkan
                    <select name="bidang">
                        <option value="all" <?= $field === 'all' ? 'selected' : '' ?>>Semua bidang</option>
                        <option value="title" <?= $field === 'title' ? 'selected' : '' ?>>Judul buku</option>
                        <option value="author" <?= $field === 'author' ? 'selected' : '' ?>>Nama penulis</option>
                        <option value="category" <?= $field === 'category' ? 'selected' : '' ?>>Subjek / kategori</option>
                        <option value="classification" <?= $field === 'classification' ? 'selected' : '' ?>>Nomor klasifikasi (DDC)</option>
                    </select>
                </label>
                <label>
                    Kategori
                    <select name="kategori">
                        <option value="">Semua kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category['slug']) ?>" <?= $category['slug'] === $slug ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Ketersediaan
                    <select name="ketersediaan">
                        <option value="" <?= $availability === '' ? 'selected' : '' ?>>Semua status</option>
                        <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="borrowed" <?= $availability === 'borrowed' ? 'selected' : '' ?>>Sedang dipinjam</option>
                    </select>
                </label>
                <label>
                    Tahun terbit dari
                    <input type="number" name="tahun_dari" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) ($yearFrom ?? '')) ?>" placeholder="mis. 2000">
                </label>
                <label>
                    Tahun terbit sampai
                    <input type="number" name="tahun_sampai" min="1000" max="<?= (int) date('Y') + 1 ?>" value="<?= e((string) ($yearTo ?? '')) ?>" placeholder="mis. 2025">
                </label>
            </div>
        </details>
    </form>

    <div class="opac-results-heading">
        <h2>Hasil pencarian</h2>
        <p><?= (int) $total ?> judul ditemukan<?= $current ? ' dalam kategori ' . e($current['name']) : '' ?>.</p>
    </div>
    <?php if (!$items): ?>
        <div class="empty-state" role="status"><span>❦</span><p>Tidak ada koleksi yang cocok. Coba ubah kata kunci atau filter pencarian.</p></div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($items as $book): ?>
                <?php \App\Core\View::partial('catalog/_card', ['book' => $book]); ?>
            <?php endforeach; ?>
        </div>
        <?php if ($pages > 1): ?>
            <nav class="pagination" aria-label="Halaman hasil pencarian">
                <?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>">← Sebelumnya</a><?php endif; ?>
                <?php for ($number = 1; $number <= $pages; $number++): ?>
                    <a href="<?= e($pageUrl($number)) ?>" class="<?= $number === $page ? 'current' : '' ?>" <?= $number === $page ? 'aria-current="page"' : '' ?>><?= $number ?></a>
                <?php endfor; ?>
                <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>">Berikutnya →</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
