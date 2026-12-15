<?php if ($article !== null): ?>
<?php
$doi = trim((string) ($article['doi'] ?? ''));
$doiUrl = trim((string) ($article['article_url'] ?? ''));
if ($doiUrl === '' && $doi !== '') {
    $doiUrl = preg_match('~^https?://~i', $doi) ? $doi : 'https://doi.org/' . $doi;
}
?>
<section class="section-wrap journal-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Koleksi digital</p>
            <h1>E-Jurnal</h1>
        </div>
        <a class="text-link" href="<?= url('ejurnal.php') ?>">← Kembali ke daftar artikel</a>
    </div>
    <article class="journal-entry journal-detail">
        <p class="eyebrow"><span></span> <?= e($article['journal_name']) ?> · <?= (int) $article['publication_year'] ?></p>
        <h2><?= e($article['title']) ?></h2>
        <p><strong>Penulis:</strong> <?= e($article['author']) ?></p>
        <p><strong>Terbitan:</strong> <?= e($article['journal_name']) ?>
            <?= $article['volume'] !== null ? ' · Vol. ' . e($article['volume']) : '' ?>
            <?= $article['issue'] !== null ? ' · No. ' . e($article['issue']) : '' ?>
            <?= $article['pages'] !== null ? ' · hlm. ' . e($article['pages']) : '' ?>
        </p>
        <?php if ($article['issn']): ?><p><strong>ISSN:</strong> <?= e($article['issn']) ?></p><?php endif; ?>
        <?php if ($article['publisher']): ?><p><strong>Penerbit:</strong> <?= e($article['publisher']) ?></p><?php endif; ?>
        <?php if ($article['language']): ?><p><strong>Bahasa:</strong> <?= e($article['language']) ?></p><?php endif; ?>
        <?php if ($article['keywords']): ?><p><strong>Kata kunci:</strong> <?= e($article['keywords']) ?></p><?php endif; ?>
        <?php if ($article['abstract']): ?><h3>Abstrak</h3>        <p class="journal-abstract"><?= nl2br(e($article['abstract'])) ?></p><?php endif; ?>
        <div class="form-actions">
            <?php if ($doiUrl !== ''): ?><a class="button button-ghost" href="<?= e($doiUrl) ?>" target="_blank" rel="noopener noreferrer">DOI ↗</a><?php endif; ?>
        </div>
    </article>
</section>
<?php else: ?>
<section class="section-wrap journal-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Koleksi digital</p>
            <h1>E-Jurnal</h1>
        </div>
        <p>Jelajahi artikel jurnal yang telah diterbitkan untuk mendukung kegiatan belajar dan penelitian.</p>
    </div>
    <form method="get" action="<?= url('ejurnal.php') ?>" class="search-inline journal-search" role="search">
        <label class="sr-only" for="journal-query">Cari judul, penulis, tahun, atau kata kunci</label>
        <input id="journal-query" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul, penulis, tahun, kata kunci…">
        <button class="button button-ghost" type="submit">Cari</button>
        <?php if ($q !== ''): ?><a class="button button-ghost" href="<?= url('ejurnal.php') ?>">Hapus pencarian</a><?php endif; ?>
    </form>
    <?php if ($journals): ?>
        <div class="journal-grid">
            <?php foreach ($journals as $journal): ?>
                <?php $doi = trim((string) ($journal['doi'] ?? '')); $doiUrl = $doi === '' ? '' : (preg_match('~^https?://~i', $doi) ? $doi : 'https://doi.org/' . $doi); ?>
                <article class="journal-entry">
                    <p class="eyebrow"><span></span> <?= e($journal['journal_name']) ?> · <?= (int) $journal['publication_year'] ?></p>
                    <h2><?= e($journal['title']) ?></h2>
                    <p><strong>Penulis:</strong> <?= e($journal['author']) ?></p>
                    <p>
                        <?php if ($journal['volume'] !== null): ?>Vol. <?= e($journal['volume']) ?><?php endif; ?>
                        <?php if ($journal['issue'] !== null): ?> · No. <?= e($journal['issue']) ?><?php endif; ?>
                        <?php if ($journal['pages'] !== null): ?> · hlm. <?= e($journal['pages']) ?><?php endif; ?>
                    </p>
                    <?php if ($journal['abstract']): ?><p class="journal-abstract"><?= e(mb_strimwidth($journal['abstract'], 0, 260, '…', 'UTF-8')) ?></p><?php endif; ?>
                    <?php if ($journal['keywords']): ?><p><strong>Kata kunci:</strong> <?= e($journal['keywords']) ?></p><?php endif; ?>
                    <div class="journal-actions">
                        <a class="button button-ghost" href="<?= url('ejurnal.php?id=' . (int) $journal['id']) ?>">Lihat Detail</a>
                        <?php if ($journal['article_url']): ?><a class="button button-primary" href="<?= e($journal['article_url']) ?>" target="_blank" rel="noopener noreferrer">Baca Artikel ↗</a>
                        <?php elseif ($journal['pdf_file']): ?><a class="button button-primary" href="<?= e(url('uploads/' . $journal['pdf_file'])) ?>" target="_blank" rel="noopener noreferrer">Baca Artikel ↗</a><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="journal-empty" role="status">
            <span class="journal-mark" aria-hidden="true">EJ</span>
            <h2><?= $q !== '' ? 'Artikel tidak ditemukan' : 'Belum ada artikel jurnal terbit' ?></h2>
            <p><?= $q !== '' ? 'Coba kata pencarian lain atau hapus filter pencarian.' : 'Artikel yang diterbitkan petugas akan tampil di halaman ini.' ?></p>
            <?php if ($q !== ''): ?><a class="button button-primary" href="<?= url('ejurnal.php') ?>">Lihat semua artikel</a><?php else: ?><a class="button button-primary" href="<?= url('koleksi.php') ?>">Jelajahi koleksi</a><?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
