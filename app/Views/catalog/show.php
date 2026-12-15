<?php $available = (int) $book['available_copies'] > 0; $cover = cover_image_url($book['cover_file'] ?? null, $book['cover_url'] ?? null); ?>
<section class="section-wrap book-detail">
    <a class="text-link" href="<?= url('pencarian.php?kategori=' . urlencode($book['category_slug'])) ?>">← <?= e($book['category_name']) ?></a>
    <div class="detail-grid">
        <div class="detail-cover <?= $cover ? '' : cover_class($book['id']) ?>">
            <?php if ($cover): ?>
                <img src="<?= e($cover) ?>" alt="<?= e($book['title']) ?>" class="detail-cover-img">
            <?php else: ?>
                <span><?= e($book['title']) ?></span><i>✦</i>
            <?php endif; ?>
        </div>
        <div class="detail-info">
            <p class="eyebrow"><span></span> <?= e(strtoupper($book['category_name'])) ?></p>
            <h1><?= e($book['title']) ?></h1>
            <p class="detail-author">oleh <strong><?= e($book['author']) ?></strong></p>
            <span class="badge <?= $available ? 'badge-ok' : 'badge-off' ?>"><?= $available ? 'Tersedia — ' . (int) $book['available_copies'] . ' dari ' . (int) $book['total_copies'] . ' eksemplar' : 'Semua eksemplar sedang dipinjam' ?></span>
            <p class="detail-synopsis"><?= nl2br(e($book['synopsis'] ?: 'Sinopsis belum tersedia.')) ?></p>
            <dl class="meta-list">
                <div><dt>Penerbit</dt><dd><?= e($book['publisher'] ?: '—') ?></dd></div>
                <div><dt>Kota terbit</dt><dd><?= e($book['publication_city'] ?: '—') ?></dd></div>
                <div><dt>Tahun terbit</dt><dd><?= $book['year'] ? (int) $book['year'] : '—' ?></dd></div>
                <div><dt>Cetakan</dt><dd><?= !empty($book['printing_number']) ? 'Ke-' . (int) $book['printing_number'] : '—' ?></dd></div>
                <div><dt>Call number</dt><dd><?= e($book['call_number']) ?></dd></div>
                <div><dt>No. klasifikasi</dt><dd><?= e($book['classification_number'] ?: $book['call_number']) ?></dd></div>
                <div><dt>ISBN</dt><dd><?= e($book['isbn'] ?: '—') ?></dd></div>
                <div><dt>Lokasi rak</dt><dd><?= e($book['shelf_location'] ?: '—') ?></dd></div>
            </dl>
            <p class="detail-hint"><?= $available ? 'Ingin meminjam? Temui petugas perpustakaan dengan menyebutkan lokasi rak di atas.' : 'Seluruh eksemplar sedang dipinjam. Pemustaka dapat mengajukan reservasi melalui layanan Aksara Maca.' ?></p>
            <?php if (!$available && ($book['collection_type'] ?? 'umum') === 'umum'): ?>
                <?php if (\App\Core\Auth::check() && (\App\Core\Auth::user()['role'] ?? '') === 'user'): ?>
                    <form class="detail-reservation" method="post" action="<?= url('reservasi.php') ?>" data-confirm="Masukkan “<?= e($book['title']) ?>” ke antrean reservasi?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="reserve">
                        <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                        <button class="button button-primary" type="submit">Ajukan reservasi</button>
                        <a class="text-link" href="<?= url('reservasi.php') ?>">Lihat reservasi saya</a>
                    </form>
                <?php elseif (!\App\Core\Auth::check()): ?>
                    <a class="text-link" href="<?= url('login.php') ?>">Masuk untuk mengajukan reservasi →</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($related): ?>
        <div class="related">
            <h2>Bacaan serupa</h2>
            <div class="book-grid"><?php foreach ($related as $b) { \App\Core\View::partial('catalog/_card', ['book' => $b]); } ?></div>
        </div>
    <?php endif; ?>
</section>
