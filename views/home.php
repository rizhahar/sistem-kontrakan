<?php
/** @var string $userName */
/** @var string|null $dashboardUrl */
/** @var Closure $e */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem informasi untuk mengelola unit, penyewa, kontrak, dan pembayaran kontrakan.">
    <title>KontrakanKu - Sistem Informasi Kontrakan</title>
    <link rel="stylesheet" href="assets/css/portal.css">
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
                <a href="#cara-sewa">Cara sewa</a>
                <a href="#informasi">Informasi kontrakan</a>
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
        <section class="portal-hero">
            <div class="container hero-layout">
                <div class="hero-copy">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> SISTEM INFORMASI KONTRAKAN</span>
                    <h1>Urus kontrakanmu, <span>lebih teratur.</span></h1>
                    <p class="hero-description">Satu sistem untuk pemilik mengelola unit dan penyewa memantau pengajuan, kontrak, serta pembayaran.</p>
                    <div class="hero-actions">
                        <?php if ($dashboardUrl !== null): ?>
                            <a class="button button-primary" href="<?= $e($dashboardUrl) ?>">Masuk ke dashboard <span>→</span></a>
                        <?php else: ?>
                            <a class="button button-primary" href="index.php?page=login">Masuk ke sistem <span>→</span></a>
                            <a class="button button-outline" href="index.php?page=registrasi">Daftar akun penyewa</a>
                        <?php endif; ?>
                    </div>
                    <div class="scope-note">
                        <span class="scope-icon">✓</span>
                        <span>Dibuat khusus untuk pengelolaan kontrakan ini, bukan marketplace properti.</span>
                    </div>
                </div>
                <div class="hero-visual" aria-hidden="true">
                    <div class="visual-orbit orbit-one"></div>
                    <div class="visual-orbit orbit-two"></div>
                    <div class="visual-house-card">
                        <div class="house-scene">
                            <span class="scene-sun"></span>
                            <span class="scene-cloud cloud-one"></span>
                            <span class="scene-cloud cloud-two"></span>
                            <div class="scene-house">
                                <span class="scene-window"></span>
                                <span class="scene-door"></span>
                                <span class="scene-window"></span>
                            </div>
                            <span class="scene-ground"></span>
                        </div>
                        <div class="visual-caption">
                            <span class="caption-icon">⌂</span>
                            <span>
                                <strong>Kontrakan terkelola</strong>
                                <small>Unit · Penyewa · Pembayaran</small>
                            </span>
                            <span class="caption-check">✓</span>
                        </div>
                    </div>
                    <div class="float-card float-contract">
                        <span class="float-icon">▤</span>
                        <span>
                            <strong>Kontrak</strong>
                            <small>Tercatat rapi</small>
                        </span>
                    </div>
                    <div class="float-card float-payment">
                        <span class="float-icon">Rp</span>
                        <span>
                            <strong>Pembayaran</strong>
                            <small>Mudah dipantau</small>
                        </span>
                    </div>
                </div>
            </div>
        </section>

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

        <section class="feature-section rental-info-section" id="informasi">
            <div class="container">
                <div class="section-heading">
                    <span class="section-kicker">INFORMASI KONTRAKAN</span>
                    <h2>Temukan unit yang sesuai kebutuhanmu</h2>
                    <p>
                        Berikut gambaran umum unit dan fasilitas kontrakan. Detail harga,
                        ketersediaan, dan fasilitas dapat dilihat pada informasi masing-masing unit.
                    </p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card">
                        <span class="feature-icon icon-blue">⌂</span>
                        <span class="feature-number">01</span>
                        <h3>Pilihan tipe unit</h3>
                        <p>Tersedia contoh unit dengan 1 hingga 2 kamar tidur, cocok untuk kebutuhan tinggal yang berbeda.</p>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon icon-orange">＋</span>
                        <span class="feature-number">02</span>
                        <h3>Fasilitas beragam</h3>
                        <p>
                            Contoh fasilitas meliputi kamar mandi, dapur, area parkir, dan pilihan
                            sumber air atau listrik yang berbeda di tiap unit.
                        </p>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon icon-green">⌖</span>
                        <span class="feature-number">03</span>
                        <h3>Area kontrakan</h3>
                        <p>Galeri menampilkan suasana area bersama dan beberapa unit di Blok A, B, dan C.</p>
                    </article>
                </div>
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
