<section class="section-wrap collection-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Katalog visual</p>
            <h1>Jelajahi Koleksi Kami</h1>
        </div>
        <p>Temukan bacaan dari beragam kategori, lalu pilih kategori untuk melihat koleksi yang tersedia.</p>
    </div>

    <section class="collection-categories" aria-labelledby="collection-categories-title">
        <div class="collection-section-heading">
            <div><p class="eyebrow"><span></span> Jelajah kategori</p><h2 id="collection-categories-title">Pilih ruang pengetahuan</h2></div>
            <a class="text-link" href="<?= url('pencarian.php') ?>">Cari semua koleksi →</a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $category): ?>
                <a class="category-tile" href="<?= url('pencarian.php?kategori=' . urlencode($category['slug'])) ?>">
                    <span class="category-mark" aria-hidden="true" lang="jv"><?= e($category['symbol'] ?: 'ꦄ') ?></span>
                    <span class="category-name"><?= e($category['name']) ?></span>
                    <span class="category-description"><?= e($category['description'] ?: 'Jelajahi koleksi dalam kategori ini.') ?></span>
                    <span class="category-count"><?= (int) $category['book_count'] ?> judul</span>
                    <span class="category-link">Lihat koleksi <span aria-hidden="true">→</span></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="collection-featured" aria-labelledby="collection-featured-title">
        <div class="collection-section-heading">
            <div><p class="eyebrow"><span></span> Koleksi terbaru</p><h2 id="collection-featured-title">Tambahan terbaru di katalog</h2></div>
            <a class="text-link" href="<?= url('pencarian.php') ?>">Telusuri katalog lengkap →</a>
        </div>
        <?php if ($latest): ?>
            <div class="book-grid">
                <?php foreach ($latest as $book): ?>
                    <?php \App\Core\View::partial('catalog/_card', ['book' => $book]); ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state"><p>Koleksi terbaru akan ditampilkan di sini.</p></div>
        <?php endif; ?>
    </section>
</section>
