<?php
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var string $userName */
/** @var array<string, mixed> $dashboardData */
/** @var bool $loadError */
/** @var string $unitMessage */
/** @var string $unitMessageType */

// Fungsi kecil ini hanya untuk merapikan angka dan tanggal di halaman.
$money = function ($amount): string {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
};
$date = function ($value): string {
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime((string) $value);
    return $timestamp ? date('d M Y', $timestamp) : '—';
};
// Tentukan warna label berdasarkan status dari database.
$statusClass = function ($status): string {
    $status = strtolower((string) $status);
    if (in_array($status, ['aktif', 'tersedia', 'lunas', 'disetujui', 'terverifikasi', 'dibaca'], true)) {
        return 'status-success';
    }
    if (in_array($status, ['pending', 'menunggu', 'menunggu_konfirmasi', 'belum_bayar', 'belum_dibaca', 'pengajuan_berhenti'], true)) {
        return 'status-warning';
    }
    if (in_array($status, ['menunggak', 'ditolak'], true)) {
        return 'status-danger';
    }
    return 'status-neutral';
};
$tabDescriptions = [
    'overview' => ['Dashboard pemilik', 'Pantau unit, pengajuan, dan pemasukan kontrakanmu.'],
    'units' => ['Kontrakan saya', 'Kelola daftar unit dan ketersediaan kontrakan.'],
    'applications' => ['Pengajuan sewa', 'Tinjau calon penyewa dan permohonan masuk.'],
    'tenants' => ['Data penyewa', 'Lihat penyewa yang sedang dan pernah tinggal di unitmu.'],
    'contracts' => ['Kontrak sewa', 'Pantau periode sewa dan status kontrak aktif.'],
    'finance' => ['Tagihan & pembayaran', 'Pantau tagihan dan riwayat transaksi penyewa.'],
    'notifications' => ['Notifikasi', 'Informasi terbaru terkait aktivitas kontrakanmu.'],
    'profile' => ['Profil pemilik', 'Informasi akun yang digunakan untuk mengelola kontrakan.'],
];
[$pageTitle, $pageSubtitle] = $tabDescriptions[$tab];
$initial = strtoupper(substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard pemilik KontrakanKu.">
    <title><?= $e($pageTitle) ?> - KontrakanKu</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-shell">
    <aside class="sidebar" id="dashboard-sidebar">
        <a class="brand" href="../index.php" aria-label="KontrakanKu, beranda">
            <span class="brand-mark">K</span>
            <span>Kontrakan<span class="brand-accent">Ku</span></span>
        </a>
        <div class="side-caption">MENU PEMILIK</div>
        <nav class="side-nav" aria-label="Menu pemilik">
            <?php foreach ($tabList as $key => $label): ?>
                <a class="side-link <?= $tab === $key ? 'is-active' : '' ?>" href="?tab=<?= $e($key) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon" aria-hidden="true"><?= ['overview' => '⌂', 'units' => '▦', 'applications' => '↗', 'tenants' => '♙', 'contracts' => '▤', 'finance' => 'Rp', 'notifications' => '♧', 'profile' => '○'][$key] ?></span>
                    <span><?= $e($label) ?></span>
                    <?php if ($key === 'applications' && $dashboardData['stats']['pending'] > 0): ?>
                        <span class="nav-count"><?= (int) $dashboardData['stats']['pending'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-help">
                <span class="help-icon">?</span>
                <strong>Butuh bantuan?</strong>
                <span>Ini tampilan awal untuk ditinjau.</span>
            </div>
            <a class="side-link" href="../index.php"><span class="nav-icon">↩</span><span>Kembali ke beranda</span></a>
            <form method="post" action="../logout.php">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <button class="side-link side-button" type="submit"><span class="nav-icon">⇥</span><span>Keluar</span></button>
            </form>
        </div>
    </aside>
    <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup navigasi" hidden></button>

    <main class="dashboard-main">
        <header class="topbar">
            <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="dashboard-sidebar" aria-expanded="true" aria-label="Tutup navigasi">
                <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
            </button>
            <div class="mobile-brand"><span class="brand-mark">K</span><strong>Kontrakan<span class="brand-accent">Ku</span></strong></div>
            <div class="topbar-note"><span class="online-dot"></span> Area pemilik</div>
            <a class="user-chip" href="?tab=profile">
                <span class="avatar"><?= $e($initial) ?></span>
                <span class="user-chip-copy"><strong><?= $e($userName) ?></strong><small>Pemilik</small></span>
                <span class="user-chevron">⌄</span>
            </a>
        </header>

        <div class="page-content">
            <div class="page-heading">
                <div>
                    <span class="eyebrow">RUANG KERJA PEMILIK</span>
                    <h1><?= $e($pageTitle) ?></h1>
                    <p><?= $e($pageSubtitle) ?></p>
                </div>
                <span class="prototype-label"><span></span> Versi prototipe</span>
            </div>

            <?php if ($loadError): ?>
                <div class="alert alert-error" role="alert"><strong>Data belum bisa dimuat.</strong> Periksa koneksi database dan pastikan struktur database sesuai dengan dump terbaru.</div>
            <?php endif; ?>
            <?php if ($applicationMessage !== ''): ?>
                <div class="alert alert-<?= $e($applicationMessageType) ?>" role="status"><?= $e($applicationMessage) ?></div>
            <?php endif; ?>
            <?php if ($tab === 'units' && $unitMessage !== ''): ?>
                <div class="alert alert-<?= $e($unitMessageType) ?>" role="status"><?= $e($unitMessage) ?></div>
            <?php endif; ?>
            <div class="prototype-note"><strong>Catatan:</strong> Data unit tersimpan di database dan unit berstatus tersedia dapat dilihat serta diajukan oleh penyewa.</div>

            <?php if ($tab === 'overview'): ?>
                <section class="welcome-card">
                    <div class="welcome-copy">
                        <span class="welcome-kicker">SELAMAT DATANG KEMBALI</span>
                        <h2>Halo, <?= $e($userName) ?> 👋</h2>
                        <p>Ini ringkasan aktivitas kontrakanmu. Semoga semua urusan sewa berjalan lancar.</p>
                    </div>
                    <div class="welcome-art" aria-hidden="true"><span class="sun"></span><span class="house">⌂</span><span class="plant">♧</span></div>
                </section>

                <section class="stat-grid" aria-label="Ringkasan data">
                    <article class="stat-card"><span class="stat-icon icon-blue">▦</span><div><span class="stat-label">Total unit</span><strong><?= (int) $dashboardData['stats']['units'] ?></strong><small>Unit terdaftar</small></div></article>
                    <article class="stat-card"><span class="stat-icon icon-green">⌂</span><div><span class="stat-label">Unit tersedia</span><strong><?= (int) $dashboardData['stats']['available'] ?></strong><small>Siap disewakan</small></div></article>
                    <article class="stat-card"><span class="stat-icon icon-orange">↗</span><div><span class="stat-label">Pengajuan baru</span><strong><?= (int) $dashboardData['stats']['pending'] ?></strong><small>Perlu ditinjau</small></div></article>
                    <article class="stat-card"><span class="stat-icon icon-red">Rp</span><div><span class="stat-label">Tagihan tertunda</span><strong class="stat-money"><?= $money($dashboardData['stats']['outstanding']) ?></strong><small>Belum lunas</small></div></article>
                </section>

                <section class="content-grid">
                    <article class="panel panel-wide">
                        <div class="panel-heading"><div><h2>Pengajuan terbaru</h2><p>Permohonan sewa yang masuk</p></div><a class="text-link" href="?tab=applications">Lihat semua <span>→</span></a></div>
                        <?php if (!$dashboardData['applications']): ?>
                            <div class="empty-state"><span>✉</span><strong>Belum ada pengajuan</strong><p>Pengajuan dari calon penyewa akan tampil di sini.</p></div>
                        <?php else: ?>
                            <div class="table-wrap"><table><thead><tr><th>Calon penyewa</th><th>Unit</th><th>Tanggal masuk</th><th>Status</th></tr></thead><tbody>
                                <?php foreach (array_slice($dashboardData['applications'], 0, 5) as $application): ?>
                                    <tr><td><strong><?= $e($application['nama_penyewa'] ?: 'Penyewa') ?></strong><small><?= $e($application['email'] ?? '') ?></small></td><td><?= $e($application['nama_unit']) ?></td><td><?= $date($application['tanggal_pengajuan']) ?></td><td><span class="status <?= $statusClass($application['status_pengajuan']) ?>"><?= $e(($application['status_pengajuan'] ?? '') === 'pending' ? 'Menunggu' : str_replace('_', ' ', $application['status_pengajuan'])) ?></span></td></tr>
                                <?php endforeach; ?>
                            </tbody></table></div>
                        <?php endif; ?>
                    </article>
                    <article class="panel">
                        <div class="panel-heading"><div><h2>Daftar unit</h2><p>Ringkasan ketersediaan</p></div><a class="text-link" href="?tab=units">Semua unit <span>→</span></a></div>
                        <?php if (!$dashboardData['units']): ?>
                            <div class="empty-state"><span>⌂</span><strong>Belum ada unit</strong><p>Daftarkan kontrakan untuk mulai mengelola sewa.</p></div>
                        <?php else: ?>
                            <div class="compact-list">
                                <?php foreach (array_slice($dashboardData['units'], 0, 4) as $unit): ?>
                                    <div class="compact-item"><span class="unit-thumb">⌂</span><span class="compact-copy"><strong><?= $e($unit['nama_unit']) ?></strong><small><?= $money($unit['harga_sewa']) ?> / bulan</small></span><span class="status <?= $statusClass($unit['status_unit']) ?>"><?= $e($unit['status_unit']) ?></span></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <a class="button button-primary button-full" href="unit-form.php?mode=add">+ Tambah unit</a>
                    </article>
                </section>

            <?php elseif ($tab === 'units'): ?>
                <div class="section-toolbar">
                    <div>
                        <h2>Semua unit kontrakan</h2>
                        <p><span id="unit-count"><?= count($dashboardData['units']) ?></span> unit terdaftar pada akun ini.</p>
                    </div>
                    <a class="button button-primary" href="unit-form.php?mode=add">+ Tambah unit</a>
                </div>

                <section class="block-gallery" aria-labelledby="block-gallery-title">
                    <div class="block-gallery-heading">
                        <div>
                            <span class="eyebrow">FOTO AREA BERSAMA</span>
                            <h2 id="block-gallery-title">Blok kontrakan</h2>
                            <p>Gambaran area dan lorong blok, bukan foto masing-masing unit.</p>
                        </div>
                    </div>
                    <div class="block-gallery-grid">
                        <figure class="block-photo">
                            <img src="../assets/img/Unit%20Blok%20A.jpeg" alt="Lorong dan pintu unit pada Blok A" loading="lazy" decoding="async">
                            <figcaption>Blok A</figcaption>
                        </figure>
                        <figure class="block-photo">
                            <img src="../assets/img/Unit%20Blok%20B.jpeg" alt="Deretan unit dan area parkir di Blok B" loading="lazy" decoding="async">
                            <figcaption>Blok B</figcaption>
                        </figure>
                        <figure class="block-photo">
                            <img src="../assets/img/Unit%20Blok%20C.jpeg" alt="Tampak luar Blok C dengan halaman bersama" loading="lazy" decoding="async">
                            <figcaption>Blok C</figcaption>
                        </figure>
                    </div>
                </section>

                <?php if (!$dashboardData['units']): ?>
                    <div class="panel empty-state" id="unit-empty-state">
                        <span>⌂</span>
                        <strong>Belum ada unit kontrakan</strong>
                        <p>Tambahkan unit untuk mengisi nama, harga, fasilitas, dan deskripsinya.</p>
                    </div>
                <?php endif; ?>

                <div class="unit-grid" id="owner-unit-grid">
                    <?php foreach ($dashboardData['units'] as $unit): ?>
                        <article class="unit-card" data-unit-card
                            data-unit-id="<?= (int) $unit['id_kontrakan'] ?>"
                            data-unit-name="<?= $e($unit['nama_unit']) ?>"
                            data-unit-address="<?= $e($unit['alamat']) ?>"
                            data-unit-description="<?= $e($unit['deskrip'] ?? '') ?>"
                            data-unit-price="<?= $e($unit['harga_sewa']) ?>"
                            data-unit-facilities="<?= $e($unit['fasilitas'] ?? '') ?>">
                            <div class="unit-cover">
                                <span class="cover-house">⌂</span>
                                <span class="status <?= $statusClass($unit['status_unit']) ?>"><?= $e($unit['status_unit']) ?></span>
                            </div>
                            <div class="unit-card-body">
                                <h3 data-unit-name-text><?= $e($unit['nama_unit']) ?></h3>
                                <p class="unit-address" data-unit-address-text>⌖ <?= $e($unit['alamat']) ?></p>
                                <strong class="unit-price"><span data-unit-price-text><?= $money($unit['harga_sewa']) ?></span><small> / bulan</small></strong>
                                <p class="unit-description" data-unit-description-text><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></p>
                                <div class="facility-text"><span>Fasilitas</span><p data-unit-facilities-text><?= $e($unit['fasilitas'] ?: 'Belum ada detail fasilitas.') ?></p></div>
                                <details class="unit-details">
                                    <summary>Lihat detail unit</summary>
                                    <dl>
                                        <div><dt>Nama unit</dt><dd data-unit-detail-name><?= $e($unit['nama_unit']) ?></dd></div>
                                        <div><dt>Alamat</dt><dd data-unit-detail-address><?= $e($unit['alamat']) ?></dd></div>
                                        <div><dt>Deskripsi</dt><dd data-unit-detail-description><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></dd></div>
                                        <div><dt>Fasilitas</dt><dd data-unit-detail-facilities><?= $e($unit['fasilitas'] ?: 'Belum ada detail fasilitas.') ?></dd></div>
                                    </dl>
                                </details>
                                <div class="card-actions">
                                    <a class="button button-outline button-small" href="unit-form.php?mode=edit&id=<?= (int) $unit['id_kontrakan'] ?>">Ubah informasi</a>
                                    <form method="post" action="?tab=units" class="unit-status-form">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="unit_status">
                                        <input type="hidden" name="unit_id" value="<?= (int) $unit['id_kontrakan'] ?>">
                                        <?php if (($unit['status_unit'] ?? '') === 'disewa'): ?>
                                            <span class="form-help">Status disewa mengikuti kontrak aktif.</span>
                                        <?php else: ?>
                                            <label class="visually-hidden" for="unit-status-<?= (int) $unit['id_kontrakan'] ?>">Status unit</label>
                                            <select id="unit-status-<?= (int) $unit['id_kontrakan'] ?>" name="status_unit">
                                                <option value="tersedia" <?= $unit['status_unit'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                                <option value="perbaikan" <?= $unit['status_unit'] === 'perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                                            </select>
                                            <button class="button button-outline button-small" type="submit">Simpan status</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($tab === 'applications'): ?>
                <section class="panel"><div class="panel-heading"><div><h2>Daftar pengajuan</h2><p>Periksa detail calon penyewa sebelum memberi keputusan.</p></div><span class="table-count"><?= count($dashboardData['applications']) ?> pengajuan</span></div>
                    <?php if (!$dashboardData['applications']): ?><div class="empty-state"><span>✉</span><strong>Belum ada pengajuan sewa</strong><p>Pengajuan baru akan muncul di halaman ini.</p></div><?php else: ?>
                        <div class="table-wrap"><table><thead><tr><th>Penyewa</th><th>Unit</th><th>Mulai sewa</th><th>Durasi</th><th>Tanggal masuk</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                            <?php foreach ($dashboardData['applications'] as $application): ?>
                                <?php
                                $applicationStatus = (string) ($application['status_pengajuan'] ?? '');
                                $canReview = $applicationStatus === 'pending';
                                ?>
                                <tr data-application-row="<?= (int) $application['id_pengajuan'] ?>">
                                    <td class="application-person">
                                        <strong><?= $e($application['nama_penyewa'] ?: 'Penyewa') ?></strong>
                                        <small><?= $e($application['email'] ?? '') ?><?= !empty($application['no_hp']) ? ' · ' . $e($application['no_hp']) : '' ?></small>
                                    </td>
                                    <td><?= $e($application['nama_unit']) ?></td>
                                    <td><?= $date($application['tanggal_mulai']) ?></td>
                                    <td><?= (int) $application['durasi'] ?> bulan</td>
                                    <td><?= $date($application['tanggal_pengajuan']) ?></td>
                                    <td><span class="status application-status <?= $statusClass($applicationStatus) ?>"><?= $e(str_replace('_', ' ', $applicationStatus)) ?></span></td>
                                    <td>
                                        <div class="action-row review-actions">
                                            <?php if ($canReview): ?>
                                                <form method="post" action="?tab=applications">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="action" value="approve_application">
                                                    <input type="hidden" name="id_pengajuan" value="<?= (int) $application['id_pengajuan'] ?>">
                                                    <button class="button button-primary button-small" type="submit" onclick="return confirm('Setujui pengajuan ini dan buat kontrak serta tagihan pertama?')">Terima</button>
                                                </form>
                                                <details class="reject-application">
                                                    <summary class="button button-quiet button-small">Tolak</summary>
                                                    <form method="post" action="?tab=applications">
                                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                        <input type="hidden" name="action" value="reject_application">
                                                        <input type="hidden" name="id_pengajuan" value="<?= (int) $application['id_pengajuan'] ?>">
                                                        <label class="visually-hidden" for="reject-reason-<?= (int) $application['id_pengajuan'] ?>">Alasan penolakan</label>
                                                        <textarea id="reject-reason-<?= (int) $application['id_pengajuan'] ?>" name="alasan_penolakan" rows="2" maxlength="500" required placeholder="Alasan penolakan"></textarea>
                                                        <button class="button button-outline button-small" type="submit">Kirim penolakan</button>
                                                    </form>
                                                </details>
                                            <?php else: ?>
                                                <span class="action-complete">Selesai</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </section>

            <?php elseif ($tab === 'tenants'): ?>
                <section class="panel"><div class="panel-heading"><div><h2>Penyewa kontrakan</h2><p>Kontak penyewa yang memiliki kontrak pada unitmu.</p></div><span class="table-count"><?= count($dashboardData['tenants']) ?> penyewa</span></div>
                    <?php if (!$dashboardData['tenants']): ?><div class="empty-state"><span>♙</span><strong>Belum ada data penyewa</strong><p>Data penyewa akan terisi setelah pengajuan sewa disetujui.</p></div><?php else: ?>
                        <div class="table-wrap"><table><thead><tr><th>Nama penyewa</th><th>Kontak</th><th>Unit</th><th>Status kontrak</th></tr></thead><tbody>
                            <?php foreach ($dashboardData['tenants'] as $tenant): ?><tr><td><strong><?= $e($tenant['nama']) ?></strong></td><td><?= $e($tenant['email']) ?><small><?= $e($tenant['no_hp']) ?></small></td><td><?= $e($tenant['nama_unit']) ?></td><td><span class="status <?= $statusClass($tenant['status_kontrak']) ?>"><?= $e(str_replace('_', ' ', $tenant['status_kontrak'])) ?></span></td></tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </section>

            <?php elseif ($tab === 'contracts'): ?>
                <section class="panel"><div class="panel-heading"><div><h2>Kontrak sewa</h2><p>Data kontrak dan periode sewa setiap unit.</p></div><span class="table-count"><?= count($dashboardData['contracts']) ?> kontrak</span></div>
                    <?php if (!$dashboardData['contracts']): ?><div class="empty-state"><span>▤</span><strong>Belum ada kontrak sewa</strong><p>Kontrak akan dibuat setelah pengajuan penyewa disetujui.</p></div><?php else: ?>
                        <div class="table-wrap"><table><thead><tr><th>Penyewa</th><th>Unit</th><th>Periode sewa</th><th>Harga sewa</th><th>Jadwal tagihan</th><th>Status</th></tr></thead><tbody>
                            <?php foreach ($dashboardData['contracts'] as $contract): ?><tr><td><strong><?= $e($contract['nama_penyewa'] ?: 'Penyewa') ?></strong></td><td><?= $e($contract['nama_unit']) ?></td><td><?= $date($contract['tanggal_mulai']) ?><small>s/d <?= $date($contract['tanggal_berakhir']) ?></small></td><td><?= $money($contract['harga_sewa']) ?></td><td><?= $e($contract['jadwal_tagihan'] ?: '—') ?></td><td><span class="status <?= $statusClass($contract['status_kontrak']) ?>"><?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?></span></td></tr><?php endforeach; ?>
                        </tbody></table></div>
                    <?php endif; ?>
                </section>

            <?php elseif ($tab === 'finance'): ?>
                <section class="stat-grid finance-stats"><article class="stat-card"><span class="stat-icon icon-blue">▤</span><div><span class="stat-label">Total tagihan</span><strong><?= count($dashboardData['bills']) ?></strong><small>Seluruh periode</small></div></article><article class="stat-card"><span class="stat-icon icon-green">✓</span><div><span class="stat-label">Transaksi tercatat</span><strong><?= count($dashboardData['transactions']) ?></strong><small>Riwayat pembayaran</small></div></article><article class="stat-card"><span class="stat-icon icon-red">Rp</span><div><span class="stat-label">Belum lunas</span><strong class="stat-money"><?= $money($dashboardData['stats']['outstanding']) ?></strong><small>Tagihan tertunda</small></div></article></section>
                <section class="panel finance-panel"><div class="panel-heading"><div><h2>Tagihan penyewa</h2><p>Status dan tanggal jatuh tempo tagihan.</p></div></div>
                    <?php if (!$dashboardData['bills']): ?><div class="empty-state"><span>Rp</span><strong>Belum ada tagihan</strong><p>Data tagihan kontrak akan tampil di sini.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Penyewa</th><th>Unit</th><th>Periode</th><th>Jatuh tempo</th><th>Jumlah</th><th>Status</th></tr></thead><tbody>
                        <?php foreach ($dashboardData['bills'] as $bill): ?><tr><td><strong><?= $e($bill['nama_penyewa'] ?: 'Penyewa') ?></strong></td><td><?= $e($bill['nama_unit']) ?></td><td><?= $date($bill['periode_mulai']) ?><small>s/d <?= $date($bill['periode_akhir']) ?></small></td><td><?= $date($bill['tanggal_jatuh_tempo']) ?></td><td><strong><?= $money($bill['total_tagihan']) ?></strong></td><td><span class="status <?= $statusClass($bill['status_tagihan']) ?>"><?= $e(str_replace('_', ' ', $bill['status_tagihan'])) ?></span></td></tr><?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>
                <section class="panel finance-panel"><div class="panel-heading"><div><h2>Riwayat pembayaran</h2><p>Transaksi yang dicatat oleh penyewa.</p></div></div>
                    <?php if (!$dashboardData['transactions']): ?><div class="empty-state"><span>↗</span><strong>Belum ada transaksi</strong><p>Transaksi pembayaran akan tampil di sini.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Penyewa</th><th>Tanggal</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead><tbody>
                        <?php foreach ($dashboardData['transactions'] as $transaction): ?><tr><td><?= $e($transaction['nama_penyewa'] ?: 'Penyewa') ?></td><td><?= $date($transaction['tanggal_bayar']) ?></td><td><?= $e($transaction['metode_pembayaran']) ?></td><td><strong><?= $money($transaction['nominal']) ?></strong></td><td><span class="status <?= $statusClass($transaction['status_transaksi']) ?>"><?= $e(str_replace('_', ' ', $transaction['status_transaksi'])) ?></span></td></tr><?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>

            <?php elseif ($tab === 'notifications'): ?>
                <section class="panel"><div class="panel-heading"><div><h2>Aktivitas terbaru</h2><p>Informasi dan pengingat untuk akun pemilik.</p></div><span class="table-count"><?= count($dashboardData['notifications']) ?> notifikasi</span></div>
                    <?php if (!$dashboardData['notifications']): ?><div class="empty-state"><span>♧</span><strong>Belum ada notifikasi</strong><p>Notifikasi baru akan tampil di sini.</p></div><?php else: ?><div class="notification-list">
                        <?php foreach ($dashboardData['notifications'] as $notification): ?><article class="notification-item"><span class="notification-icon">♧</span><div class="notification-copy"><div class="notification-title"><h3><?= $e($notification['judul']) ?></h3><span class="status <?= $statusClass($notification['status_baca']) ?>"><?= $e(str_replace('_', ' ', $notification['status_baca'])) ?></span></div><p><?= $e($notification['pesan']) ?></p><small><?= $date($notification['tanggal_dibuat']) ?></small></div></article><?php endforeach; ?>
                    </div><?php endif; ?>
                </section>

            <?php else: ?>
                <section class="profile-layout">
                    <article class="panel profile-card"><div class="profile-avatar"><?= $e($initial) ?></div><h2><?= $e($userName) ?></h2><span class="role-pill">Pemilik kontrakan</span><p>Profil akun yang terdaftar di KontrakanKu.</p></article>
                    <article class="panel">
                        <div class="panel-heading"><div><h2>Informasi akun</h2><p>Perbarui data akun yang digunakan saat masuk.</p></div></div>
                        <?php if ($profileMessage !== ''): ?><div class="alert alert-<?= $e($profileMessageType) ?>" role="status"><?= $e($profileMessage) ?></div><?php endif; ?>
                        <!-- Form ini mengirim perubahan profil ke Usercontroller setelah token CSRF dicek. -->
                        <form class="application-form" method="post" action="?tab=profile">
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="application-fields">
                                <div class="form-field form-field-wide"><label for="profile-name">Nama lengkap</label><input id="profile-name" name="nama" type="text" maxlength="100" required value="<?= $e($profileData['nama'] ?? '') ?>"></div>
                                <div class="form-field"><label for="profile-email">Email</label><input id="profile-email" name="email" type="email" maxlength="100" required value="<?= $e($profileData['email'] ?? '') ?>"></div>
                                <div class="form-field"><label for="profile-phone">Nomor telepon</label><input id="profile-phone" name="no_hp" type="tel" maxlength="15" value="<?= $e($profileData['no_hp'] ?? '') ?>"></div>
                            </div>
                            <button class="button button-primary" type="submit">Simpan perubahan</button>
                        </form>
                    </article>
                </section>
            <?php endif; ?>

            <footer class="dashboard-footer"><span>© <?= date('Y') ?> KontrakanKu</span><span>Dashboard pemilik · Prototipe awal</span></footer>
        </div>
    </main>
</div>

<script src="../assets/js/dashboard.js" defer></script>
</body>
</html>
