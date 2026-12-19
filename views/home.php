<?php
// [PEMWEB] Template portal publik untuk pengenalan kontrakan, galeri, denah, dan daftar unit.
/** @var string $userName */
/** @var string|null $dashboardUrl */
/** @var string $userRole */
/** @var bool $unitLoadError */
/** @var Closure $e */
/** @var array $units */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem informasi untuk mengelola unit, penyewa, kontrak, dan pembayaran kontrakan.">
    <title>KontrakanKu - Sistem Informasi Kontrakan</title>
    <link rel="stylesheet" href="assets/css/portal.css">
    <link rel="stylesheet" href="assets/css/theme.css">
</head>
<body>
    <header class="portal-header">
        <nav class="portal-nav container" aria-label="Navigasi utama">
            <a class="brand" href="index.php" aria-label="KontrakanKu, beranda">
                <span class="brand-mark">K</span>
                <span>Kontrakan<span class="brand-accent">Ku</span></span>
            </a>
            <div class="portal-links">
                <a href="#blok">Foto kontrakan</a>
                <a href="#denah">Denah</a>
                <a href="#cara-sewa">Cara sewa</a>
                <a href="#informasi">Daftar unit</a>
            </div>
            <div class="portal-actions">
                <?php if ($dashboardUrl !== null): ?>
                    <span class="welcome-text">Halo, <?= $e($userName) ?></span>
                    <a class="button button-outline" href="<?= $e($dashboardUrl) ?>">Buka dashboard <span>→</span></a>
                <?php else: ?>
                    <a class="login-link" href="index.php?page=login">Masuk</a>
                    <a class="button button-primary button-small" href="index.php?page=registrasi">Daftar sebagai penyewa</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main>
        <!-- [PEMWEB] Hero memperkenalkan portal dan memberi pintasan sesuai status login. -->
        <section class="portal-hero">
            <div class="container hero-layout">
                <div class="hero-copy">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> KONTRAKAN PAK RASUM · BLOK A–C</span>
                    <h1>Ruang nyaman untuk pulang, <span>sewa lebih mudah.</span></h1>
                    <p class="hero-description">Kenali suasana kontrakan, lihat contoh unit dan fasilitasnya, lalu lanjutkan pengajuan melalui portal penyewa.</p>
                    <div class="hero-actions">
                        <?php if ($dashboardUrl !== null): ?>
                            <a class="button button-primary" href="<?= $e($dashboardUrl) ?>">Buka dashboard <span>→</span></a>
                            <a class="button button-outline" href="#informasi">Lihat unit</a>
                        <?php else: ?>
                            <a class="button button-primary" href="#informasi">Lihat unit <span>↓</span></a>
                            <a class="button button-outline" href="index.php?page=registrasi">Daftar sebagai penyewa</a>
                        <?php endif; ?>
                    </div>
                    <div class="scope-note">
                        <span class="scope-icon">✓</span>
                        <span>Informasi unit, alur pengajuan, dan pengelolaan sewa dalam satu portal.</span>
                    </div>
                </div>
                <div class="hero-visual">
                    <figure class="hero-photo-main">
                        <img
                            src="assets/img/Unit%20Blok%20A.jpeg"
                            alt="Suasana area kontrakan Blok A"
                            fetchpriority="high"
                        >
                        <figcaption class="hero-photo-caption">
                            <span>Kontrakan Pak Rasum</span>
                            <strong>Suasana Blok A–C</strong>
                        </figcaption>
                    </figure>
                    <figure class="hero-photo-secondary">
                        <img src="assets/img/Unit%20Blok%20C.jpeg" alt="Area luar kontrakan Blok C">
                        <figcaption>Area Blok C</figcaption>
                    </figure>
                    <div class="hero-photo-note">
                        <span class="hero-photo-note-icon">⌂</span>
                        <span><strong>Kenali unitnya</strong><small>Harga dan fasilitas</small></span>
                    </div>
                </div>
            </div>
        </section>

        <!-- [PEMWEB] Galeri area bersama dan denah memakai pemicu lightbox dari portal.js. -->
        <section class="block-preview-section" id="blok">
            <div class="container">
                <div class="section-heading">
                    <span class="section-kicker">LIHAT LINGKUNGAN</span>
                    <h2>Kenali area kontrakan sebelum memilih unit</h2>
                    <p>Foto lorong dan area bersama di Blok A, B, dan C agar calon penyewa mendapat gambaran suasana kontrakan.</p>
                </div>
                <div class="block-preview-grid">
                    <figure class="block-preview-card">
                        <button
                            class="photo-zoom-button"
                            type="button"
                            data-photo-zoom
                            aria-label="Perbesar foto Blok A"
                        >
                            <img
                                src="assets/img/Unit%20Blok%20A.jpeg"
                                alt="Lorong dan pintu unit pada Blok A"
                                loading="lazy"
                                decoding="async"
                            >
                            <span class="photo-zoom-hint" aria-hidden="true">⌕ Perbesar</span>
                        </button>
                        <figcaption><strong>Blok A</strong><span>Lorong depan unit</span></figcaption>
                    </figure>
                    <figure class="block-preview-card">
                        <button
                            class="photo-zoom-button"
                            type="button"
                            data-photo-zoom
                            aria-label="Perbesar foto Blok B"
                        >
                            <img
                                src="assets/img/Unit%20Blok%20B.jpeg"
                                alt="Deretan unit dan area parkir di Blok B"
                                loading="lazy"
                                decoding="async"
                            >
                            <span class="photo-zoom-hint" aria-hidden="true">⌕ Perbesar</span>
                        </button>
                        <figcaption><strong>Blok B</strong><span>Deretan unit dan parkir</span></figcaption>
                    </figure>
                    <figure class="block-preview-card">
                        <button
                            class="photo-zoom-button"
                            type="button"
                            data-photo-zoom
                            aria-label="Perbesar foto Blok C"
                        >
                            <img
                                src="assets/img/Unit%20Blok%20C.jpeg"
                                alt="Tampak luar Blok C dengan halaman bersama"
                                loading="lazy"
                                decoding="async"
                            >
                            <span class="photo-zoom-hint" aria-hidden="true">⌕ Perbesar</span>
                        </button>
                        <figcaption><strong>Blok C</strong><span>Area luar dan halaman</span></figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <!-- Denah per blok dapat diperbesar melalui lightbox yang sama dengan galeri foto. -->
        <section class="floorplan-section" id="denah">
            <div class="container">
                <div class="section-heading">
                    <span class="section-kicker">DENAH KONTRAKAN</span>
                    <h2>Lihat tata letak setiap blok</h2>
                    <p>Pilih denah Blok A, B, atau C untuk melihat posisi unit dan pembagian ruangnya.</p>
                </div>
                <div class="floorplan-grid">
                    <figure class="floorplan-card">
                        <button class="photo-zoom-button floorplan-zoom-button" type="button" data-photo-zoom aria-label="Perbesar denah Blok A">
                            <img class="floorplan-image" src="assets/img/Denah%20KontrakanKu_A.jpg" alt="Denah kontrakan Blok A, unit KTR-A001 sampai KTR-A005" loading="lazy" decoding="async">
                            <span class="photo-zoom-hint" aria-hidden="true">⌕ Perbesar denah</span>
                        </button>
                        <figcaption><strong>Blok A</strong><span>5 unit kontrakan</span></figcaption>
                    </figure>
                    <figure class="floorplan-card">
                        <button class="photo-zoom-button floorplan-zoom-button" type="button" data-photo-zoom aria-label="Perbesar denah Blok B">
                            <img class="floorplan-image" src="assets/img/Denah%20KontrakanKu_B.jpg" alt="Denah kontrakan Blok B, unit KTR-B001 sampai KTR-B005" loading="lazy" decoding="async">
                            <span class="photo-zoom-hint" aria-hidden="true">⌕ Perbesar denah</span>
                        </button>
                        <figcaption><strong>Blok B</strong><span>5 unit kontrakan</span></figcaption>
                    </figure>
                    <figure class="floorplan-card">
                        <button class="photo-zoom-button floorplan-zoom-button" type="button" data-photo-zoom aria-label="Perbesar denah Blok C">
                            <img class="floorplan-image" src="assets/img/Denah%20KontrakanKu_C.jpg" alt="Denah kontrakan Blok C, unit KTR-C001 sampai KTR-C003" loading="lazy" decoding="async">
                            <span class="photo-zoom-hint" aria-hidden="true">⌕ Perbesar denah</span>
                        </button>
                        <figcaption><strong>Blok C</strong><span>3 unit kontrakan</span></figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <!-- [PEMWEB] Panduan merangkum urutan pendaftaran, pemilihan unit, dan pengajuan. -->
        <section class="rental-guide-section" id="cara-sewa">
            <div class="container">
                <div class="section-heading">
                    <span class="section-kicker">ALUR PENYEWA</span>
                    <h2>Cara mengajukan sewa</h2>
                    <p>Ikuti tiga langkah berikut untuk melihat unit dan mengirim pengajuan kepada pemilik.</p>
                </div>
                <div class="feature-grid rental-step-grid">
                    <article class="feature-card rental-step-card">
                        <span class="feature-icon icon-blue">01</span>
                        <h3>Daftar sebagai penyewa</h3>
                        <p>Buat akun penyewa, lalu masuk untuk membuka portal dan melihat informasi kontrakan.</p>
                    </article>
                    <article class="feature-card rental-step-card">
                        <span class="feature-icon icon-orange">02</span>
                        <h3>Pilih unit tersedia</h3>
                        <p>Periksa harga, deskripsi, fasilitas, dan status unit sebelum menentukan pilihan.</p>
                    </article>
                    <article class="feature-card rental-step-card">
                        <span class="feature-icon icon-green">03</span>
                        <h3>Kirim pengajuan sewa</h3>
                        <p>Isi rencana mulai dan durasi sewa. Pemilik akan meninjau pengajuanmu.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- [PEMWEB] Daftar unit menampilkan data publik dan CTA sesuai peran pengguna. -->
        <section class="feature-section rental-info-section" id="informasi">
            <div class="container">
                <div class="section-heading">
                    <span class="section-kicker">DAFTAR UNIT</span>
                    <h2>Unit kontrakan yang tersedia</h2>
                    <p>Lihat harga, alamat, deskripsi, dan fasilitas unit yang bisa diajukan.</p>
                </div>

                <?php if ($unitLoadError): ?>
                    <p class="public-unit-empty" role="status">Informasi unit belum dapat dimuat. Silakan coba lagi nanti.</p>
                <?php elseif (!$units): ?>
                    <p class="public-unit-empty" role="status">Belum ada unit yang tersedia saat ini.</p>
                <?php else: ?>
                    <!-- Carousel menampilkan maksimal tiga kartu sekaligus agar daftar tetap ringkas. -->
                    <div class="public-unit-carousel" data-unit-carousel>
                        <div class="public-unit-carousel-header">
                            <span class="public-unit-count"><?= count($units) ?> unit tersedia</span>
                            <?php if (count($units) > 1): ?>
                                <div class="public-unit-carousel-controls" data-unit-carousel-controls aria-label="Navigasi unit" hidden>
                                    <button class="unit-carousel-button" type="button" data-unit-carousel-prev aria-label="Lihat unit sebelumnya" aria-controls="public-unit-carousel-track" disabled>←</button>
                                    <button class="unit-carousel-button" type="button" data-unit-carousel-next aria-label="Lihat unit berikutnya" aria-controls="public-unit-carousel-track">→</button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="public-unit-grid" id="public-unit-carousel-track" data-unit-carousel-track tabindex="0" aria-label="Daftar unit tersedia">
                        <?php foreach ($units as $unit): ?>
                            <article class="public-unit-card">
                                <div class="public-unit-cover">
                                    <img
                                        class="public-unit-photo"
                                        src="<?= $e($unit['foto']) ?>"
                                        alt="Suasana area <?= $e($unit['blok']) ?>"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                    <!-- Status kartu mengikuti data unit yang tersedia dari database. -->
                                    <span class="public-unit-status is-available"><?= $e(ucfirst((string) ($unit['status_unit'] ?? 'tersedia'))) ?></span>
                                    <span class="public-unit-block-label"><?= $e($unit['blok']) ?></span>
                                </div>
                                <div class="public-unit-content">
                                    <p class="public-unit-price">
                                        Rp <?= number_format((float) ($unit['harga_sewa'] ?? 0), 0, ',', '.') ?>
                                        <span>/ bulan</span>
                                    </p>
                                    <h3><?= $e($unit['nama_unit'] ?? 'Unit kontrakan') ?></h3>
                                    <p class="public-unit-address">
                                        <?= $e($unit['alamat'] ?? 'Alamat belum dicantumkan') ?>
                                    </p>
                                    <p class="public-unit-description">
                                        <?= $e(($unit['deskrip'] ?? '') ?: 'Deskripsi unit belum tersedia.') ?>
                                    </p>
                                    <div class="public-unit-facilities">
                                        <strong>Fasilitas</strong>
                                        <p><?= $e(($unit['fasilitas'] ?? '') ?: 'Informasi fasilitas belum tersedia.') ?></p>
                                    </div>
                                    <!-- Tautan meneruskan ID unit agar pengguna kembali ke pilihan yang sama setelah autentikasi. -->
                                    <div class="public-unit-actions">
                                        <?php if ($userRole === 'penyewa'): ?>
                                            <a class="button button-primary button-small" href="penyewa/dashboard.php?tab=apply&amp;unit_id=<?= (int) $unit['id_kontrakan'] ?>">Ajukan sewa</a>
                                        <?php elseif ($userRole === ''): ?>
                                            <a class="button button-primary button-small" href="index.php?page=login&amp;unit_id=<?= (int) $unit['id_kontrakan'] ?>">Ajukan sewa</a>
                                        <?php else: ?>
                                            <span class="public-unit-owner-note">Pengajuan hanya tersedia untuk akun penyewa.</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <article class="rental-location-card" id="lokasi">
                    <span class="feature-icon icon-blue location-icon" aria-hidden="true">⌖</span>
                    <div class="location-copy">
                        <span class="location-kicker">LOKASI CONTOH</span>
                        <h3>Jl. Galuh Mas Raya No. 45</h3>
                        <p class="location-area">Telukjambe Timur, Karawang</p>
                        <span class="location-note">Alamat contoh — bisa diganti dengan lokasi sebenarnya.</span>
                    </div>
                    <a
                        class="button button-outline location-link"
                        href="https://www.google.com/maps/search/?api=1&amp;query=Jl.+Galuh+Mas+Raya+No.+45%2C+Telukjambe+Timur%2C+Karawang"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Lihat contoh lokasi kontrakan di Google Maps"
                    >
                        Lihat di Google Maps <span aria-hidden="true">↗</span>
                    </a>
                </article>
            </div>
        </section>
    </main>

    <footer class="portal-footer">
        <div class="container footer-content">
            <a class="brand" href="index.php">
                <span class="brand-mark">K</span>
                <span>Kontrakan<span class="brand-accent">Ku</span></span>
            </a>
            <p>Sistem informasi pengelolaan kontrakan.</p>
            <span>© <?= date('Y') ?> KontrakanKu</span>
        </div>
    </footer>

    <dialog class="photo-lightbox" aria-labelledby="photo-lightbox-caption">
        <div class="photo-lightbox-content">
            <button class="photo-lightbox-close" type="button" aria-label="Tutup foto">&times;</button>
            <img src="" alt="">
            <p id="photo-lightbox-caption" class="photo-lightbox-caption"></p>
        </div>
    </dialog>
    <script src="assets/js/portal.js" defer></script>
</body>
</html>
