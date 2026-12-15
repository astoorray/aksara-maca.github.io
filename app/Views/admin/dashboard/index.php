<?php
$active = (int) ($loanStats['active'] ?? 0);
$over = (int) ($loanStats['overdue'] ?? 0);
$monthlyMax = max(1, max(array_column($loanActivity, 'total')));
?>
<div class="stat-grid <?= !empty($isAdmin) ? 'stat-grid--admin' : '' ?>">
    <div class="stat"><span>Data bibliografi</span><strong><?= (int) $bookStats['titles'] ?></strong><small><?= (int) $bookStats['copies'] ?> eksemplar</small></div>
    <div class="stat"><span>Tersedia di rak</span><strong><?= (int) $bookStats['available'] ?></strong><small>dari <?= (int) $bookStats['copies'] ?> eksemplar</small></div>
    <div class="stat"><span>Sedang dipinjam</span><strong><?= $active ?></strong><small class="<?= $over ? 'text-warn' : '' ?>"><?= $over ?> terlambat</small></div>
    <div class="stat"><span>Anggota terdaftar</span><strong><?= (int) $members ?></strong><small><?= (int) $cats ?> kategori</small></div>
    <?php if (!empty($isAdmin)): ?>
        <div class="stat"><span>Pengguna terdaftar</span><strong><?= (int) ($accountStats['total'] ?? 0) ?></strong><small>Semua akun sistem</small></div>
        <div class="stat"><span>Petugas aktif</span><strong><?= (int) ($accountStats['staff'] ?? 0) ?></strong><small>Akun berstatus aktif</small></div>
    <?php endif; ?>
</div>

<div class="stat-grid dashboard-stat-grid">
    <div class="stat"><span>Anggota aktif</span><strong><?= (int) $activeMembers ?></strong><small>dari <?= (int) $members ?> anggota</small></div>
    <div class="stat"><span>Transaksi bulan ini</span><strong><?= (int) ($loanStats['monthly_transactions'] ?? 0) ?></strong><small>transaksi peminjaman</small></div>
    <div class="stat"><span>Eksemplar kembali</span><strong><?= (int) ($loanStats['monthly_returns'] ?? 0) ?></strong><small>dikembalikan bulan ini</small></div>
    <div class="stat"><span>Reservasi menunggu</span><strong><?= (int) $pendingReservations ?></strong><small><a class="text-link" href="<?= url('admin/reservations.php') ?>">Buka antrean reservasi →</a></small></div>
</div>

<div class="panel-grid dashboard-insights">
    <section class="panel">
        <div class="panel-head"><h2>Tren peminjaman</h2><span class="muted">6 bulan terakhir</span></div>
        <div class="dashboard-bars">
            <?php foreach ($loanActivity as $month): ?>
                <?php $width = (int) round(((int) $month['total'] / $monthlyMax) * 100); ?>
                <div class="dashboard-bar-row">
                    <strong><?= e($month['label']) ?></strong>
                    <div class="dashboard-bar-track"><span style="width: <?= $width ?>%"></span></div>
                    <span><?= (int) $month['total'] ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><h2>Buku terpopuler</h2></div>
        <?php if (!$popularBooks): ?>
            <p class="muted">Belum ada riwayat peminjaman untuk menentukan buku terpopuler.</p>
        <?php else: ?>
            <ol class="dashboard-ranking">
                <?php foreach ($popularBooks as $book): ?>
                    <li>
                        <strong><?= e($book['title']) ?></strong>
                        <span><?= e($book['author']) ?> · <?= (int) $book['loan_count'] ?> kali dipinjam</span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>

<div class="panel-grid">
    <section class="panel">
        <div class="panel-head"><h2>Peminjaman terbaru</h2><a class="text-link" href="<?= url('admin/loans.php') ?>">Semua →</a></div>
        <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Buku</th><th>Anggota</th><th>Jatuh tempo</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $r):
                $lateDays = (int) $r['is_overdue'] === 1 ? (int) floor((time() - strtotime($r['due_date'])) / 86400) : 0;
                $returnedLateDays = (int) ($r['returned_late_days'] ?? 0);
                $loanFinePerDay = (float) ($r['fine_per_day'] ?? 500); ?>
                <tr>
                    <td><?= e($r['book_title']) ?></td>
                    <td><?= e($r['member_name']) ?></td>
                    <td><?= tanggal($r['due_date']) ?></td>
                    <td><?php if ($r['status'] === 'kembali'): ?>
                            <?php if ($returnedLateDays > 0): ?>
                                <span class="badge badge-off">Kembali terlambat <?= $returnedLateDays ?> hari</span><br><small class="text-warn">Denda <?= rupiah($r['fine']) ?></small>
                            <?php else: ?><span class="badge badge-ok">Kembali</span><?php endif; ?>
                        <?php elseif ($lateDays > 0): ?>
                            <span class="badge badge-off">Terlambat <?= $lateDays ?> hari</span><br><small class="text-warn">Denda ± <?= rupiah($lateDays * $loanFinePerDay) ?></small>
                        <?php else: ?><span class="badge badge-warn">Sedang dipinjam</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td colspan="4" class="muted">Belum ada transaksi.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Perlu ditagih</h2></div>
        <?php if (!$overdue): ?>
            <p class="muted">Tidak ada peminjaman yang terlambat. ✦</p>
        <?php else: ?>
            <ul class="plain-list">
            <?php foreach ($overdue as $o): $days = (int) floor((time() - strtotime($o['due_date'])) / 86400); ?>
                <li><strong><?= e($o['member_name']) ?></strong><span><?= e($o['book_title']) ?></span><small class="text-warn">terlambat <?= $days ?> hari</small></li>
            <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="quick-actions">
            <a class="button button-primary" href="<?= url('admin/loans.php?action=create') ?>">Catat peminjaman <span>↗</span></a>
            <a class="button button-ghost" href="<?= url('admin/books.php?action=create') ?>">Tambah buku</a>
            <a class="button button-ghost" href="<?= url('admin/data-tools.php?section=reports') ?>">Laporan</a>
        </div>
    </section>
</div>
