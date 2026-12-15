<section class="hero-section" id="beranda">
    <div class="hero-shell">
        <div class="hero-copy">
            <p class="eyebrow eyebrow--light"><span></span> TEMPAT CERITA MENEMUKAN PEMBACANYA</p>
            <h1>Di antara halaman, ada <em>dunia</em> yang menunggu.</h1>
            <p class="hero-description">Temukan bacaan yang mengusik rasa ingin tahu, menenangkan pikiran, dan membawamu ke tempat-tempat yang belum pernah kamu kunjungi.</p>

            <div class="hero-actions">
                <a class="button button-primary" href="<?= url('koleksi.php') ?>">Jelajahi koleksi <span aria-hidden="true">↗</span></a>
                <a class="text-link" href="#tentang">Tentang Aksara Maca <span>→</span></a>
            </div>

            <form class="search-panel" method="get" action="<?= url('pencarian.php') ?>" aria-label="Cari buku di katalog">
                <label class="search-field">
                    <span class="sr-only">Cari buku</span>
                    <input type="search" name="q" placeholder="Cari judul buku, penulis, atau topik..." aria-label="Cari judul buku, penulis, atau topik">
                </label>
                <button type="submit" class="button button-secondary">Cari</button>
            </form>

        </div>
        <figure class="hero-visual">
            <img src="https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&amp;fit=crop&amp;w=1400&amp;q=85" alt="Ruang baca dengan rak buku kayu tinggi dan pencahayaan hangat">
            <figcaption><span lang="jv">ꦩꦕꦩꦁꦼꦂꦠꦺꦤꦶꦭꦤ꧀ꦔꦿꦼꦩ꧀ꦧꦏ</span><span>Maca, Mangerteni, lan Ngrembaka</span></figcaption>
        </figure>
    </div>
</section>

<?php if (!empty($renewalNotifications)): ?>
    <section class="user-renewal-notifications section-shell" aria-labelledby="renewal-notifications-title">
        <div class="section-header">
            <div>
                <p class="eyebrow"><span></span> Pembaruan akun</p>
                <h2 id="renewal-notifications-title">Status Perpanjangan</h2>
            </div>
            <a class="text-link" href="<?= url('peminjaman-saya.php') ?>">Peminjaman Saya <span aria-hidden="true">→</span></a>
        </div>
        <div class="renewal-home-list">
            <?php foreach ($renewalNotifications as $notice): ?>
                <article class="renewal-home-item <?= $notice['status'] === 'approved' ? 'is-approved' : 'is-rejected' ?>" role="status">
                    <strong><?= $notice['status'] === 'approved' ? 'Disetujui' : 'Ditolak' ?></strong>
                    <span><?= e($notice['book_title']) ?></span>
                    <?php if ($notice['status'] === 'approved'): ?>
                        <span>Perpanjangan <?= (int) $notice['approved_days'] ?> hari. Jatuh tempo baru <?= e(date('d M Y', strtotime($notice['due_date']))) ?>.</span>
                    <?php elseif (!empty($notice['rejection_reason'])): ?>
                        <span><?= e($notice['rejection_reason']) ?></span>
                    <?php else: ?>
                        <span>Jatuh tempo tidak berubah.</span>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="stats-bar" aria-label="Statistik Aksara Maca">
    <div class="stats-bar__item">
        <strong data-count="<?= (int) $stats['titles'] ?>"><?= (int) $stats['titles'] ?></strong>
        <span>Koleksi buku &amp; manuskrip</span>
    </div>
    <div class="stats-bar__item">
        <strong data-count="<?= (int) $stats['copies'] ?>"><?= (int) $stats['copies'] ?></strong>
        <span>Eksemplar tersedia</span>
    </div>
    <div class="stats-bar__item">
        <strong data-count="<?= (int) $stats['categories'] ?>"><?= (int) $stats['categories'] ?></strong>
        <span>Kategori</span>
    </div>
    <div class="stats-bar__item">
        <strong data-count="<?= (int) $stats['members'] ?>"><?= (int) $stats['members'] ?></strong>
        <span>Anggota aktif</span>
    </div>
</section>

<section class="categories section-shell" id="koleksi">
    <div class="section-header">
        <div>
            <p class="eyebrow"><span></span> Jelajah katalog</p>
            <h2>Jelajahi Koleksi Kami</h2>
        </div>
        <p>Dari bacaan sehari-hari hingga karya yang menyimpan jejak pengetahuan dan kebudayaan.</p>
    </div>

    <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-tile" href="<?= url('pencarian.php?kategori=' . urlencode($category['slug'])) ?>">
                <span class="category-mark" aria-hidden="true" lang="jv"><?= e($category['symbol'] ?: 'ꦄ') ?></span>
                <span class="category-name"><?= e($category['name']) ?></span>
                <span class="category-description"><?= e($category['description'] ?: 'Jelajahi koleksi dalam kategori ini.') ?></span>
                <span class="category-link">Buka koleksi <span aria-hidden="true">→</span></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="featured section-shell" id="koleksi-pilihan">
    <div class="section-header">
        <div>
            <p class="eyebrow"><span></span> Koleksi pilihan</p>
            <h2>Koleksi Pilihan</h2>
            <p>Temukan cerita, gagasan, dan pengetahuan yang layak untuk dijelajahi.</p>
        </div>
        <a class="text-link" href="<?= url('koleksi.php') ?>">Lihat semua koleksi <span>→</span></a>
    </div>

    <div class="book-grid">
        <?php foreach ($latest as $book): ?>
            <?php \App\Core\View::partial('catalog/_card', ['book' => $book]); ?>
        <?php endforeach; ?>
    </div>
</section>

<section class="featured section-shell popular-books" id="buku-terpopuler">
    <div class="section-header">
        <div>
            <p class="eyebrow"><span></span> Paling banyak dipinjam</p>
            <h2>Buku Terpopuler</h2>
            <p>Buku yang paling sering dipinjam oleh pemustaka Aksara Maca.</p>
        </div>
        <a class="text-link" href="<?= url('koleksi.php') ?>">Jelajahi katalog <span aria-hidden="true">→</span></a>
    </div>
    <?php if ($popularBooks): ?>
        <div class="book-grid">
            <?php foreach ($popularBooks as $book): ?>
                <?php \App\Core\View::partial('catalog/_card', ['book' => $book]); ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty-state" role="status"><span>▤</span><p>Belum ada data peminjaman untuk menentukan buku terpopuler.</p></div>
    <?php endif; ?>
</section>

<section class="about section-shell" id="tentang">
    <div class="section-header">
        <div>
            <p class="eyebrow"><span></span> Tentang Aksara Maca</p>
            <h2>Maca, Mangerteni, lan Ngrembaka</h2>
        </div>
    </div>

    <div class="about-intro">
        <p>Aksara Maca adalah ruang bagi cerita, pengetahuan, dan gagasan untuk menemukan pembacanya. Kami percaya bahwa setiap halaman membuka kemungkinan untuk memahami dunia, mengenal budaya, dan bertumbuh bersama.</p>
        <a class="text-link" href="<?= url('koleksi.php') ?>">Selengkapnya <span aria-hidden="true">→</span></a>
    </div>

    <div class="about-goals">
        <h3>Tujuan Perpustakaan</h3>
        <ol>
            <li>Menyediakan koleksi informasi yang relevan, berkualitas, dan sesuai dengan kebutuhan pengguna.</li>
            <li>Mendorong budaya maca sebagai bagian dari kegiatan belajar dan pengembangan pengetahuan.</li>
            <li>Meningkatkan akses terhadap kawruh melalui layanan perpustakaan yang mudah, nyaman, dan ramah bagi pengguna.</li>
            <li>Mendukung pengembangan diri dan kreativitas pengguna melalui pemanfaatan berbagai sumber informasi.</li>
            <li>Melestarikan aksara lan kawruh sebagai bagian dari upaya menjaga pengetahuan dan budaya.</li>
        </ol>
    </div>

    <blockquote class="about-philosophy">
        <span class="philosophy-label">Filosofi Aksara Maca</span>
        <p>Aksara Maca terinspirasi dari filosofi Jawa “memayu hayuning bawana”, yang mengajarkan untuk menjaga dan menciptakan kehidupan yang selaras dan bermanfaat bagi sesama. Filosofi ini menjadi dasar bagi Aksara Maca dalam memandang pengetahuan sebagai sesuatu yang bukan hanya untuk disimpan, tetapi juga dipelajari, dibagikan, dan dimanfaatkan dalam kehidupan sehari-hari.</p>
        <cite>Memayu hayuning bawana</cite>
        <span class="philosophy-watermark" aria-hidden="true" lang="jv">ꦩꦼꦩꦪꦸꦲꦪꦸꦤꦶꦁꦧꦮꦤ</span>
    </blockquote>
</section>

<section class="services section-shell" id="layanan">
    <div class="section-header">
        <div>
            <p class="eyebrow"><span></span> Layanan</p>
            <h2>Ruang untuk membaca dan bertumbuh.</h2>
        </div>
        <p>Informasi layanan dan akses yang tersedia bagi pemustaka Aksara Maca.</p>
    </div>
    <?php
    $minLoanDays = min($loanDays);
    $maxLoanDays = max($loanDays);
    $loanDayLabel = $minLoanDays === $maxLoanDays
        ? $minLoanDays . ' hari'
        : $minLoanDays . '–' . $maxLoanDays . ' hari, sesuai jenis anggota';
    $isStaff = \App\Core\Auth::check() && in_array(\App\Core\Auth::user()['role'] ?? '', ['admin', 'petugas'], true);
    $isBorrower = \App\Core\Auth::check() && (\App\Core\Auth::user()['role'] ?? '') === 'user';
    ?>
    <div class="service-grid service-grid--member-services">
        <article class="service-card">
            <span class="service-icon" aria-hidden="true">↔</span>
            <h3>Peminjaman, Pengembalian, dan Reservasi</h3>
            <p>Pilih koleksi yang tersedia di katalog, kemudian ikuti proses peminjaman melalui petugas. Jika seluruh eksemplar sedang dipinjam, ajukan reservasi dan ikuti antrean. Buku yang disiapkan perlu diambil dalam <?= (int) $reservationDays ?> hari.</p>
            <p>Durasi sistem saat ini: <?= e($loanDayLabel) ?>. Perpanjangan mengikuti kebijakan jenis anggota (maksimal <?= (int) $maxExtensionsPerLoan ?> kali, <?= (int) $maxExtensionDays ?> hari perpanjangan). Keterlambatan dicatat pada transaksi.</p>
            <a class="service-action" href="<?= url(\App\Core\Auth::check() && (\App\Core\Auth::user()['role'] ?? '') === 'user' ? 'peminjaman-saya.php' : 'pencarian.php') ?>"><?= \App\Core\Auth::check() && (\App\Core\Auth::user()['role'] ?? '') === 'user' ? 'Lihat peminjaman saya →' : 'Cari koleksi →' ?></a>
            <a class="service-action" href="<?= url($isStaff ? 'admin/reservations.php' : ($isBorrower ? 'reservasi.php' : 'login.php')) ?>"><?= $isStaff ? 'Kelola antrean reservasi →' : ($isBorrower ? 'Reservasi koleksi →' : 'Masuk untuk reservasi →') ?></a>
            <a class="service-action" href="<?= url('permohonan-layanan.php') ?>">Ajukan perpanjangan atau pengembalian →</a>
        </article>
        <article class="service-card">
            <span class="service-icon" aria-hidden="true">♙</span>
            <h3>Layanan Keanggotaan</h3>
            <p>Buat akun pemustaka menggunakan nama lengkap dan email. Petugas mengelola nomor, status, dan masa berlaku kartu anggota sesuai data yang tercatat di sistem.</p>
            <p>Gunakan nomor anggota untuk identifikasi saat bertransaksi. Pendaftaran akun tersedia bagi pemustaka; persyaratan administrasi tambahan dapat dikonfirmasi kepada petugas.</p>
            <a class="service-action" href="<?= url($isStaff ? 'admin/members.php' : ($isBorrower ? 'kartu-anggota-saya.php' : 'daftar.php')) ?>"><?= $isStaff ? 'Kelola data anggota →' : ($isBorrower ? 'Lihat kartu anggota saya →' : 'Daftar akun pemustaka →') ?></a>
        </article>
        <article class="service-card">
            <span class="service-icon" aria-hidden="true">✳</span>
            <h3>Layanan Literasi dan Informasi</h3>
            <p>Ikuti beragam kegiatan untuk mengenal Aksara Jawa, mengapresiasi sastra, membaca manuskrip, berdiskusi, dan mengemas pengetahuan lokal secara digital.</p>
            <p>Program literasi budaya dan pengetahuan Aksara Maca menghadirkan ruang belajar bersama bagi pemustaka dan komunitas.</p>
            <a class="service-action" href="<?= url('kegiatan-literasi.php') ?>">Kegiatan literasi informasi →</a>
            <a class="service-action" href="<?= url('ejurnal.php') ?>">Jelajahi E-Jurnal →</a>
        </article>
    </div>
</section>

<section class="library-tools section-shell" aria-labelledby="library-tools-heading">
    <div class="section-header">
        <div><p class="eyebrow"><span></span> Akses cepat</p><h2 id="library-tools-heading">Katalog, layanan, dan partisipasi</h2></div>
        <p>Jelajahi layanan digital, berikan masukan, dan ikut membantu pengembangan koleksi Aksara Maca.</p>
    </div>
    <div class="service-grid service-grid--compact">
        <a class="service-card" href="<?= url('pencarian.php') ?>"><span class="service-icon" aria-hidden="true">⌕</span><h3>Pencarian Koleksi</h3><p>Cari judul, pengarang, ISBN, dan kategori koleksi.</p><span class="service-action">Cari koleksi →</span></a>
        <a class="service-card" href="<?= url('koleksi.php') ?>"><span class="service-icon" aria-hidden="true" lang="jv">ꦏ</span><h3>Katalog Pustaka</h3><p>Lihat detail bibliografi dan ketersediaan buku.</p><span class="service-action">Buka katalog →</span></a>
        <a class="service-card" href="<?= url('ejurnal.php') ?>"><span class="service-icon" aria-hidden="true">▤</span><h3>E-Jurnal</h3><p>Jelajahi artikel jurnal yang telah diterbitkan.</p><span class="service-action">Buka E-Jurnal →</span></a>
        <a class="service-card" href="<?= url('permohonan-layanan.php') ?>"><span class="service-icon" aria-hidden="true">↔</span><h3>Perpanjangan Buku</h3><p>Ajukan perpanjangan atau kirim pemberitahuan pengembalian untuk diperiksa petugas.</p><span class="service-action">Buka formulir layanan →</span></a>
        <a class="service-card" href="<?= url('rekomendasi-buku.php') ?>"><span class="service-icon" aria-hidden="true">✳</span><h3>Rekomendasi Buku</h3><p>Usulkan judul buku untuk dipertimbangkan dalam pengembangan koleksi.</p><span class="service-action">Kirim rekomendasi →</span></a>
        <a class="service-card" href="<?= url('kritik-saran.php') ?>"><span class="service-icon" aria-hidden="true">✉</span><h3>Kritik dan Saran</h3><p>Sampaikan pendapat tentang layanan dan website Aksara Maca.</p><span class="service-action">Kirim masukan →</span></a>
        <?php if ($isStaff): ?>
            <a class="service-card" href="<?= url('admin/books.php') ?>"><span class="service-icon" aria-hidden="true">✎</span><h3>Pengelolaan Bibliografi</h3><p>Kelola data koleksi buku di panel petugas.</p><span class="service-action">Kelola bibliografi →</span></a>
            <a class="service-card" href="<?= url('admin/journals.php') ?>"><span class="service-icon" aria-hidden="true">▤</span><h3>Input Jurnal</h3><p>Kelola artikel dan publikasi E-Jurnal.</p><span class="service-action">Kelola artikel →</span></a>
            <a class="service-card" href="<?= url('admin/member-card.php') ?>"><span class="service-icon" aria-hidden="true">▣</span><h3>Cetak Kartu Anggota</h3><p>Cari data anggota dan cetak kartu dari data yang tersimpan.</p><span class="service-action">Cari anggota →</span></a>
        <?php endif; ?>
    </div>
</section>
