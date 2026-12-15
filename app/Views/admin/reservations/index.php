<?php
$tabs = [
    'active' => 'Antrean aktif',
    'pending' => 'Menunggu',
    'ready' => 'Siap diambil',
    'fulfilled' => 'Selesai',
    'cancelled' => 'Dibatalkan',
    'expired' => 'Kedaluwarsa',
];
$statusLabels = [
    'pending' => 'Menunggu antrean',
    'ready' => 'Siap diambil',
    'fulfilled' => 'Selesai dipinjam',
    'cancelled' => 'Dibatalkan',
    'expired' => 'Kedaluwarsa',
];
?>
<section class="panel reservation-admin-panel">
    <div class="panel-head">
        <div>
            <h2>Antrean reservasi koleksi</h2>
            <p class="muted">Siapkan buku yang sudah kembali sesuai urutan antrean. Masa pengambilan adalah <?= (int) $reservationDays ?> hari.</p>
        </div>
    </div>
    <div class="toolbar">
        <div class="tabs">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= url('admin/reservations.php?status=' . urlencode($key)) ?>" class="<?= $status === $key ? 'active' : '' ?>" <?= $status === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table reservation-admin-table">
            <thead>
                <tr><th>Pemustaka</th><th>Koleksi</th><th>Diajukan</th><th>Status</th><th>Informasi eksemplar</th><th>Tindakan</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $reservation): ?>
                <tr>
                    <td>
                        <?= e($reservation['member_name']) ?><br>
                        <small class="muted"><?= e($reservation['member_code']) ?></small><br>
                        <small><?= e($reservation['user_email']) ?></small>
                    </td>
                    <td>
                        <?= e($reservation['book_title']) ?>
                        <?php if ($reservation['status'] === 'pending'): ?><br><small class="muted">Posisi antrean: <?= (int) $reservation['queue_position'] ?></small><?php endif; ?>
                    </td>
                    <td><?= e(date('d M Y, H:i', strtotime($reservation['created_at']))) ?></td>
                    <td><span class="badge <?= $reservation['status'] === 'ready' || $reservation['status'] === 'fulfilled' ? 'badge-ok' : (in_array($reservation['status'], ['cancelled', 'expired'], true) ? 'badge-off' : 'badge-warn') ?>"><?= e($statusLabels[$reservation['status']] ?? $reservation['status']) ?></span></td>
                    <td>
                        <?php if ($reservation['status'] === 'ready'): ?>
                            Barcode <?= e($reservation['copy_barcode'] ?: 'tidak tersedia') ?><br>
                            <small class="muted">Batas ambil <?= $reservation['expires_at'] ? e(date('d M Y, H:i', strtotime($reservation['expires_at']))) : '—' ?></small>
                        <?php elseif ($reservation['status'] === 'pending'): ?>
                            <?= (int) $reservation['available_copies'] ?> eksemplar tersedia
                        <?php else: ?>
                            <?= e($reservation['processor_name'] ?: '—') ?>
                        <?php endif; ?>
                    </td>
                    <td class="reservation-admin-actions">
                        <?php if ($reservation['status'] === 'pending'): ?>
                            <form method="post" action="<?= url('admin/reservations.php') ?>" data-confirm="Siapkan buku ini untuk pemustaka sesuai urutan antrean?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                <input type="hidden" name="decision" value="ready">
                                <button class="button button-primary" type="submit">Siapkan</button>
                            </form>
                            <form method="post" action="<?= url('admin/reservations.php') ?>" data-confirm="Batalkan reservasi ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                <input type="hidden" name="decision" value="cancelled">
                                <button class="button button-ghost" type="submit">Batalkan</button>
                            </form>
                        <?php elseif ($reservation['status'] === 'ready'): ?>
                            <?php if ($reservation['copy_barcode']): ?>
                                <a class="button button-primary" href="<?= url('admin/loans.php?action=create&member_identity=' . urlencode((string) $reservation['member_code']) . '&copy_barcode=' . urlencode((string) $reservation['copy_barcode'])) ?>">Catat peminjaman</a>
                            <?php endif; ?>
                            <form method="post" action="<?= url('admin/reservations.php') ?>" data-confirm="Batalkan reservasi siap diambil dan kembalikan eksemplar ke stok tersedia?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">
                                <input type="hidden" name="decision" value="cancelled">
                                <button class="button button-ghost" type="submit">Batalkan</button>
                            </form>
                        <?php else: ?>
                            <span class="muted">Tidak ada tindakan</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="muted">Tidak ada reservasi pada status ini.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
