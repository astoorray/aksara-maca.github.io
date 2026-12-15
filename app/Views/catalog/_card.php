<?php $available = (int) $book['available_copies'] > 0; $cover = cover_image_url($book['cover_file'] ?? null, $book['cover_url'] ?? null); ?>
<article class="book-card reveal">
    <a class="book-card-cover <?= $cover ? '' : cover_class($book['id']) ?>" href="<?= url('buku.php?id=' . (int) $book['id']) ?>" aria-label="<?= e($book['title']) ?>">
        <?php if ($cover): ?>
            <img src="<?= e($cover) ?>" alt="<?= e($book['title']) ?>" class="book-cover-img">
        <?php else: ?>
            <span><?= e($book['title']) ?></span><i>✦</i>
        <?php endif; ?>
    </a>
    <div class="book-card-body">
        <p class="book-card-cat"><?= e($book['category_name']) ?></p>
        <h3><a href="<?= url('buku.php?id=' . (int) $book['id']) ?>"><?= e($book['title']) ?></a></h3>
        <p class="book-card-author"><?= e($book['author']) ?><?= $book['year'] ? ' · ' . (int) $book['year'] : '' ?></p>
        <span class="badge <?= $available ? 'badge-ok' : 'badge-off' ?>"><?= $available ? 'Tersedia · ' . (int) $book['available_copies'] : 'Sedang dipinjam' ?></span>
        <?php if (isset($book['loan_count'])): ?>
            <span class="book-card-popularity">Dipinjam <?= (int) $book['loan_count'] ?> kali</span>
        <?php endif; ?>
    </div>
</article>
