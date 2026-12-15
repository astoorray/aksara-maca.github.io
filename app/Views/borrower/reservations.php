<?php
$statusLabels = [
    'pending' => 'Menunggu antrean',
    'ready' => 'Siap diambil',
    'fulfilled' => 'Selesai dipinjam',
    'cancelled' => 'Dibatalkan',
    'expired' => 'Kedaluwarsa',
];
?>
<section class="section-wrap reservation-page">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Layanan pemustaka</p>
            <h1>Reservasi Koleksi</h1>
        </div>
        <p>Ajukan antrean untuk buku yang sedang dipinjam. Petugas akan memberi tahu statusnya melalui halaman ini.</p>
    </div>

    <?php if (!$canReserve): ?>
        <p class="renewal-notice" role="status"><?= e($accessMessage) ?></p>
    <?php else: ?>
        <div class="reservation-policy">
            Reservasi hanya untuk koleksi yang semua eksemplarnya sedang dipinjam. Setelah disiapkan, buku perlu diambil dalam <?= (int) $reservationDays ?> hari.
        </div>

        <form class="reservation-search" method="get" action="<?= url('reservasi.php') ?>">
            <label class="sr-only" for="reservation-query">Cari judul atau pengarang</label>
            <input id="reservation-query" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="Cari judul atau pengarang…">
            <button class="button button-primary" type="submit">Cari koleksi</button>
            <?php if ($query !== ''): ?><a class="button button-ghost" href="<?= url('reservasi.php') ?>">Hapus pencarian</a><?php endif; ?>
        </form>

        <?php if ($books): ?>
            <div class="reservation-book-list">
                <?php foreach ($books as $book): ?>
                    <article class="reservation-book">
                        <div>
                            <p class="book-card-cat"><?= e($book['category_name']) ?> · <?= (int) $book['active_loans'] ?> eksemplar sedang dipinjam</p>
                            <h2><a href="<?= url('buku.php?id=' . (int) $book['id']) ?>"><?= e($book['title']) ?></a></h2>
                            <p class="muted"><?= e($book['author']) ?> · <?= (int) $book['queue_count'] ?> reservasi aktif</p>
                        </div>
                        <form method="post" action="<?= url('reservasi.php') ?>" data-confirm="Ajukan reservasi untuk “<?= e($book['title']) ?>”?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="reserve">
                            <input type="hidden" name="book_id" value="<?= (int) $book['id'] ?>">
                            <button class="button button-primary" type="submit">Ajukan reservasi</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" role="status">
                <span aria-hidden="true">▤</span>
                <p><?= $query !== '' ? 'Tidak ada koleksi yang sedang dapat direservasi sesuai pencarian.' : 'Saat ini tidak ada koleksi yang semua eksemplarnya sedang dipinjam.' ?></p>
                <a class="text-link" href="<?= url('koleksi.php') ?>">Jelajahi katalog →</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <section class="reservation-history" aria-labelledby="reservation-history-title">
        <div class="section-heading">
            <div>
                <p class="eyebrow"><span></span> Aktivitas akun</p>
                <h2 id="reservation-history-title">Reservasi Saya</h2>
            </div>
            <p>Status antrean dan batas pengambilan koleksi.</p>
        </div>
        <?php if ($reservations): ?>
            <div class="reservation-history-list">
                <?php foreach ($reservations as $reservation): ?>
                    <?php $active = in_array($reservation['status'], ['pending', 'ready'], true); ?>
                    <article class="reservation-history-item">
                        <div>
                            <span class="badge <?= $reservation['status'] === 'ready' || $reservation['status'] === 'fulfilled' ? 'badge-ok' : (in_array($reservation['status'], ['cancelled', 'expired'], true) ? 'badge-off' : 'badge-warn') ?>"><?= e($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span>
                            <h3><?= e($reservation['book_title']) ?></h3>
                            <p class="muted"><?= e($reservation['book_author']) ?> · Diajukan <?= e(date('d M Y, H:i', strtotime($reservation['created_at']))) ?></p>
                            <?php if ($reservation['status'] === 'pending'): ?>
                                <p>Posisi antrean: <strong><?= (int) $reservation['queue_position'] ?></strong></p>
                            <?php elseif ($reservation['status'] === 'ready' && $reservation['expires_at']): ?>
                                <p>Silakan ambil di perpustakaan sebelum <strong><?= e(date('d M Y, H:i', strtotime($reservation['expires_at']))) ?></strong>.</p>
                            <?php elseif ($reservation['status'] === 'fulfilled'): ?>
                                <p>Reservasi telah diproses menjadi transaksi peminjaman.</p>
                            <?php endif; ?>
                        </div>
                        <?php if ($active): ?>
                            <form method="post" action="<?= url('reservasi.php') ?>" data-confirm="Batalkan reservasi buku ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                <button class="button button-ghost" type="submit">Batalkan</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted">Anda belum memiliki riwayat reservasi.</p>
        <?php endif; ?>
    </section>
</section>
