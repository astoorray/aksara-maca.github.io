<section class="section-wrap borrower-member-card">
    <div class="section-heading">
        <div>
            <p class="eyebrow"><span></span> Akun pemustaka</p>
            <h1>Kartu Anggota Saya</h1>
        </div>
        <a class="text-link" href="<?= url('index.php#layanan') ?>">← Kembali ke layanan</a>
    </div>

    <?php if ($member !== null): ?>
        <article class="member-card-print" aria-label="Kartu anggota <?= e($member['name']) ?>">
            <header class="member-card-heading">
                <img class="member-card-logo" src="<?= asset('images/logo-aksara-maca.png') ?>" alt="">
                <div><strong>Perpustakaan Aksara Maca</strong><small>KARTU ANGGOTA</small></div>
            </header>
            <div class="member-card-identity">
                <?php if (!empty($member['photo_file']) && preg_match('~^members/[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)$~i', (string) $member['photo_file'])): ?>
                    <img class="member-card-photo" src="<?= e(url('uploads/' . ltrim((string) $member['photo_file'], '/'))) ?>" alt="Foto <?= e($member['name']) ?>">
                <?php else: ?>
                    <div class="member-card-photo member-card-photo--empty" aria-hidden="true"><?= e(strtoupper(substr($member['name'], 0, 1))) ?></div>
                <?php endif; ?>
                <div class="member-card-details">
                    <small>Nama anggota</small><strong><?= e($member['name']) ?></strong>
                    <small>Nomor anggota</small><strong class="member-card-code"><?= e($member['member_code']) ?></strong>
                    <small>Status</small><strong><?= e(ucfirst($member['status'])) ?><?= !empty($member['expires_at']) ? ' · Berlaku s.d. ' . tanggal($member['expires_at']) : '' ?></strong>
                </div>
            </div>
            <footer class="member-card-barcode">
                <?= code39_svg((string) $member['member_code'], 'Barcode Code 39 untuk anggota ' . (string) $member['member_code'], 28) ?? '' ?>
                <span><?= e($member['member_code']) ?></span>
            </footer>
        </article>
    <?php else: ?>
        <div class="empty-state" role="status">
            <span aria-hidden="true">▣</span>
            <p>Data kartu anggota belum terhubung dengan akun Anda. Silakan hubungi petugas perpustakaan.</p>
        </div>
    <?php endif; ?>
</section>
