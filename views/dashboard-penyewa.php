<?php
/** @var array<string, string> $tabList */
/** @var string $tab */
/** @var callable $e */
/** @var string $csrfToken */
/** @var string $userName */
/** @var array<string, mixed> $tenantData */
/** @var bool $loadError */
/** @var bool $hasActiveContract */

/** @var array<string, string> $formValues */
/** @var string $applicationMessage */
/** @var string $applicationMessageType */

// Fungsi kecil untuk menampilkan nominal dan tanggal dengan rapi.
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
// Tentukan warna label berdasarkan status yang dikirim controller.
$statusClass = function ($status): string {
    $status = strtolower((string) $status);
    if (in_array($status, ['aktif', 'lunas', 'disetujui', 'terverifikasi', 'dibaca'], true)) {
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
    'overview' => ['Dashboard penyewa', 'Ringkasan informasi sewa dan aktivitas akunmu.'],
    'units' => ['Unit kontrakan', 'Lihat unit-unit yang dikelola pada kontrakan ini.'],
    'apply' => ['Ajukan sewa', 'Isi formulir untuk mengajukan sewa unit kontrakan.'],
    'applications' => ['Pengajuan saya', 'Pantau status permohonan sewa yang tercatat di sistem ini.'],
    'contracts' => ['Kontrak sewa', 'Lihat detail masa sewa dan informasi kontrakmu.'],
    'payments' => ['Tagihan & pembayaran', 'Pantau tagihan dan riwayat pembayaran kontrakanmu.'],
    'notifications' => ['Notifikasi', 'Informasi terbaru dari pengelolaan kontrakan.'],
    'profile' => ['Profil penyewa', 'Informasi akun penyewa yang terdaftar di sistem.'],
];
[$pageTitle, $pageSubtitle] = $tabDescriptions[$tab];
$initial = strtoupper(substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard penyewa KontrakanKu.">
    <title><?= $e($pageTitle) ?> - KontrakanKu</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<div class="dashboard-shell">
    <aside class="sidebar" id="dashboard-sidebar">
        <a class="brand" href="../index.php" aria-label="KontrakanKu, beranda"><span class="brand-mark">K</span><span>Kontrakan<span class="brand-accent">Ku</span></span></a>
        <div class="side-caption">MENU PENYEWA</div>
        <nav class="side-nav" aria-label="Menu penyewa">
            <?php foreach ($tabList as $key => $label): ?>
                <a class="side-link <?= $tab === $key ? 'is-active' : '' ?>" href="?tab=<?= $e($key) ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                    <span class="nav-icon" aria-hidden="true"><?= ['overview' => '⌂', 'units' => '▦', 'apply' => '+', 'applications' => '↗', 'contracts' => '▤', 'payments' => 'Rp', 'notifications' => '♧', 'profile' => '○'][$key] ?></span>
                    <span><?= $e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-help"><span class="help-icon">?</span><strong>Butuh bantuan?</strong><span>Hubungi pemilik kontrakan untuk pertanyaan terkait sewa.</span></div>
            <a class="side-link" href="../index.php"><span class="nav-icon">↩</span><span>Beranda sistem</span></a>
            <form method="post" action="../logout.php"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><button class="side-link side-button" type="submit"><span class="nav-icon">⇥</span><span>Keluar</span></button></form>
        </div>
    </aside>
    <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup navigasi" hidden></button>

    <main class="dashboard-main">
        <header class="topbar">
            <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="dashboard-sidebar" aria-expanded="true" aria-label="Tutup navigasi">
                <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
            </button>
            <div class="mobile-brand"><span class="brand-mark">K</span><strong>Kontrakan<span class="brand-accent">Ku</span></strong></div>
            <div class="topbar-note"><span class="online-dot"></span> Portal penyewa</div>
            <a class="user-chip" href="?tab=profile"><span class="avatar"><?= $e($initial) ?></span><span class="user-chip-copy"><strong><?= $e($userName) ?></strong><small>Penyewa</small></span><span class="user-chevron">⌄</span></a>
        </header>

        <div class="page-content">
            <div class="page-heading"><div><span class="eyebrow">PORTAL PENYEWA</span><h1><?= $e($pageTitle) ?></h1><p><?= $e($pageSubtitle) ?></p></div><span class="prototype-label"><span></span> Versi prototipe</span></div>
            <?php if ($loadError): ?><div class="alert alert-error" role="alert"><strong>Data belum bisa dimuat.</strong> Periksa koneksi database dan pastikan struktur database sesuai dengan dump terbaru.</div><?php endif; ?>
            <?php if ($applicationMessage !== ''): ?><div class="alert alert-<?= $e($applicationMessageType) ?>" role="status"><?= $e($applicationMessage) ?></div><?php endif; ?>
            <div class="prototype-note"><strong>Portal penyewa:</strong> halaman ini menampilkan informasi pengajuan, kontrak, dan pembayaran untuk kontrakan yang dikelola sistem ini. Pembayaran online belum aktif.</div>

            <?php if ($tab === 'overview'): ?>
                <section class="welcome-card tenant-welcome"><div class="welcome-copy"><span class="welcome-kicker">INFORMASI SEWA DALAM SATU TEMPAT</span><h2>Halo, <?= $e($userName) ?> 👋</h2><p>Pantau perkembangan pengajuan, masa kontrak, dan tagihan kontrakanmu dari dashboard ini.</p><div class="hero-actions"><a class="button button-light button-small" href="?tab=contracts">Lihat kontrak</a><a class="button button-light button-small" href="?tab=apply">Ajukan sewa</a></div></div><div class="welcome-art" aria-hidden="true"><span class="sun"></span><span class="house">⌂</span><span class="plant">♧</span></div></section>
                <section class="stat-grid tenant-stats" aria-label="Ringkasan aktivitas"><article class="stat-card"><span class="stat-icon icon-blue">▤</span><div><span class="stat-label">Kontrak aktif</span><strong><?= (int) $tenantData['stats']['active_contracts'] ?></strong><small>Sedang berjalan</small></div></article><article class="stat-card"><span class="stat-icon icon-orange">↗</span><div><span class="stat-label">Pengajuan</span><strong><?= count($tenantData['applications']) ?></strong><small>Riwayat permohonan</small></div></article><article class="stat-card"><span class="stat-icon icon-green">♧</span><div><span class="stat-label">Notifikasi</span><strong><?= count($tenantData['notifications']) ?></strong><small>Informasi akun</small></div></article><article class="stat-card"><span class="stat-icon icon-red">Rp</span><div><span class="stat-label">Belum dibayar</span><strong class="stat-money"><?= $money($tenantData['stats']['outstanding']) ?></strong><small><?= (int) $tenantData['stats']['unpaid_count'] ?> tagihan</small></div></article></section>

                <section class="content-grid">
                    <article class="panel"><div class="panel-heading"><div><h2>Kontrak saya</h2><p>Informasi sewa yang sedang tercatat.</p></div><a class="text-link" href="?tab=contracts">Lihat semua <span>→</span></a></div>
                        <?php if (!$tenantData['contracts']): ?><div class="empty-state"><span>▤</span><strong>Belum ada kontrak</strong><p>Informasi kontrak akan tampil setelah kontrak sewa tercatat.</p></div><?php else: ?><div class="compact-list">
                            <?php foreach (array_slice($tenantData['contracts'], 0, 4) as $contract): ?><div class="compact-item"><span class="unit-thumb">⌂</span><span class="compact-copy"><strong><?= $e($contract['nama_unit']) ?></strong><small><?= $date($contract['tanggal_mulai']) ?> – <?= $date($contract['tanggal_berakhir']) ?></small></span><span class="status <?= $statusClass($contract['status_kontrak']) ?>"><?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?></span></div><?php endforeach; ?>
                        </div><?php endif; ?>
                    </article>
                    <article class="panel"><div class="panel-heading"><div><h2>Tagihan terbaru</h2><p>Informasi tagihan sewa</p></div><a class="text-link" href="?tab=payments">Lihat semua <span>→</span></a></div>
                        <?php if (!$tenantData['bills']): ?><div class="empty-state"><span>Rp</span><strong>Belum ada tagihan</strong><p>Tagihan akan tampil jika sudah diterbitkan.</p></div><?php else: ?><div class="compact-list">
                            <?php foreach (array_slice($tenantData['bills'], 0, 4) as $bill): ?><div class="compact-item"><span class="bill-thumb">Rp</span><span class="compact-copy"><strong><?= $money($bill['total_tagihan']) ?></strong><small><?= $e($bill['nama_unit']) ?> · tempo <?= $date($bill['tanggal_jatuh_tempo']) ?></small></span><span class="status <?= $statusClass($bill['status_tagihan']) ?>"><?= $e(str_replace('_', ' ', $bill['status_tagihan'])) ?></span></div><?php endforeach; ?>
                        </div><?php endif; ?>
                    </article>
                </section>

                <section class="panel"><div class="panel-heading"><div><h2>Pengajuan terakhir</h2><p>Status permohonan sewa yang tercatat di akunmu.</p></div><a class="text-link" href="?tab=applications">Lihat semua <span>→</span></a></div>
                    <?php if (!$tenantData['applications']): ?><div class="empty-state"><span>↗</span><strong>Belum ada pengajuan</strong><p>Belum ada permohonan sewa yang tercatat pada akun ini.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Unit</th><th>Tanggal pengajuan</th><th>Rencana mulai</th><th>Durasi</th><th>Status</th></tr></thead><tbody>
                        <?php foreach (array_slice($tenantData['applications'], 0, 5) as $application): ?><tr><td><strong><?= $e($application['nama_unit'] ?: 'Unit kontrakan') ?></strong></td><td><?= $date($application['tanggal_pengajuan']) ?></td><td><?= $date($application['tanggal_mulai']) ?></td><td><?= (int) $application['durasi'] ?> bulan</td><td><span class="status <?= $statusClass($application['status_pengajuan']) ?>"><?= $e(str_replace('_', ' ', $application['status_pengajuan'])) ?></span></td></tr><?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>

            <?php elseif ($tab === 'units'): ?>
                <div class="section-toolbar">
                    <div>
                        <h2>Unit di kontrakan ini</h2>
                        <p><?= count($tenantData['units']) ?> unit dikelola oleh pemilik.</p>
                    </div>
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

                <?php if (!$tenantData['units']): ?>
                    <section class="panel empty-state">
                        <span>⌂</span>
                        <strong>Informasi unit belum tersedia</strong>
                        <p>Daftar unit akan tampil setelah pemilik mengisinya.</p>
                    </section>
                <?php else: ?>
                    <div class="unit-grid">
                        <?php foreach ($tenantData['units'] as $unit): ?>
                            <article class="unit-card">
                                <div class="unit-cover">
                                    <span class="cover-house">⌂</span>
                                    <span class="status <?= $statusClass($unit['status_unit']) ?>"><?= $e($unit['status_unit']) ?></span>
                                </div>
                                <div class="unit-card-body">
                                    <h3><?= $e($unit['nama_unit']) ?></h3>
                                    <p class="unit-address">⌖ <?= $e($unit['alamat']) ?></p>
                                    <strong class="unit-price"><?= $money($unit['harga_sewa']) ?><small> / bulan</small></strong>
                                    <p class="unit-description"><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></p>
                                    <div class="facility-text">
                                        <span>Fasilitas</span>
                                        <p><?= $e($unit['fasilitas'] ?: 'Informasi fasilitas belum tersedia.') ?></p>
                                    </div>
                                    <details class="unit-details">
                                        <summary>Lihat detail unit</summary>
                                        <dl>
                                            <div><dt>Deskripsi</dt><dd><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></dd></div>
                                            <div><dt>Fasilitas</dt><dd><?= $e($unit['fasilitas'] ?: 'Informasi fasilitas belum tersedia.') ?></dd></div>
                                        </dl>
                                    </details>
                                    <?php if ($unit['status_unit'] === 'tersedia' && !$hasActiveContract): ?>
                                        <a class="button button-primary button-full" href="?tab=apply&unit_id=<?= (int) $unit['id_kontrakan'] ?>">Ajukan sewa</a>
                                    <?php elseif ($unit['status_unit'] === 'tersedia'): ?>
                                        <button class="button button-outline button-full" type="button" disabled>Kontrak aktif sudah ada</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($tab === 'apply'): ?>
                <section class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Form pengajuan sewa</h2>
                            <p>Pilih unit dan isi rencana masa sewa. Pemilik akan meninjau pengajuanmu.</p>
                        </div>
                    </div>

                    <?php if ($hasActiveContract): ?>
                        <div class="alert alert-error">Kamu masih memiliki kontrak aktif. Pengajuan baru bisa dibuat setelah kontrak tersebut selesai.</div>
                    <?php elseif (!$tenantData['available_units']): ?>
                        <div class="empty-state">
                            <span>⌂</span>
                            <strong>Belum ada unit yang tersedia</strong>
                            <p>Pengajuan bisa dibuat ketika pemilik menyediakan unit kontrakan.</p>
                        </div>
                    <?php else: ?>
                        <form class="application-form" method="post" action="?tab=apply">
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <input type="hidden" name="action" value="create_application">
                            <input type="hidden" name="jenis_pengajuan" value="sewa baru">

                            <div class="application-fields">
                                <div class="form-field form-field-wide">
                                    <label for="id_kontrakan">Unit kontrakan</label>
                                    <select id="id_kontrakan" name="id_kontrakan" required>
                                        <option value="">Pilih unit</option>
                                        <?php foreach ($tenantData['available_units'] as $unit): ?>
                                            <option value="<?= (int) $unit['id_kontrakan'] ?>" <?= $formValues['unit_id'] == $unit['id_kontrakan'] ? 'selected' : '' ?>>
                                                <?= $e($unit['nama_unit']) ?> — <?= $money($unit['harga_sewa']) ?> / bulan
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-field">
                                    <label for="tanggal_mulai">Rencana mulai sewa</label>
                                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" min="<?= date('Y-m-d') ?>" value="<?= $e($formValues['start_date']) ?>" required>
                                </div>
                                <div class="form-field">
                                    <label for="durasi">Durasi sewa</label>
                                    <div class="input-with-suffix">
                                        <input id="durasi" type="number" name="durasi" min="1" max="60" value="<?= $e($formValues['duration']) ?>" required>
                                        <span>bulan</span>
                                    </div>
                                </div>
                            </div>
                            <p class="form-help">Pengajuan belum menjadi kontrak sampai disetujui pemilik.</p>
                            <button class="button button-primary" type="submit">Kirim pengajuan</button>
                        </form>
                    <?php endif; ?>
                </section>

            <?php elseif ($tab === 'applications'): ?>
                <section class="panel"><div class="panel-heading"><div><h2>Riwayat pengajuan</h2><p>Permohonan sewa yang tercatat pada akunmu.</p></div><div class="panel-heading-actions"><span class="table-count"><?= count($tenantData['applications']) ?> pengajuan</span><a class="button button-primary button-small" href="?tab=apply">+ Ajukan sewa</a></div></div>
                    <?php if (!$tenantData['applications']): ?><div class="empty-state"><span>↗</span><strong>Belum ada pengajuan sewa</strong><p>Jika kamu mengajukan sewa, statusnya akan muncul di sini.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Unit</th><th>Harga / bulan</th><th>Tanggal pengajuan</th><th>Rencana mulai</th><th>Durasi</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                        <?php foreach ($tenantData['applications'] as $application): ?>
                            <tr>
                                <td><strong><?= $e($application['nama_unit'] ?: 'Unit kontrakan') ?></strong><?php if (($application['status_pengajuan'] ?? '') === 'ditolak' && !empty($application['alasan_penolakan'])): ?><small class="rejection-reason">Catatan: <?= $e($application['alasan_penolakan']) ?></small><?php endif; ?></td>
                                <td><?= $money($application['harga_sewa']) ?></td>
                                <td><?= $date($application['tanggal_pengajuan']) ?></td>
                                <td><?= $date($application['tanggal_mulai']) ?></td>
                                <td><?= (int) $application['durasi'] ?> bulan</td>
                                <td><span class="status <?= $statusClass($application['status_pengajuan']) ?>"><?= $e(str_replace('_', ' ', $application['status_pengajuan'])) ?></span></td>
                                <td>
                                    <?php if (($application['status_pengajuan'] ?? '') === 'pending'): ?>
                                        <form method="post" action="?tab=applications" onsubmit="return confirm('Batalkan pengajuan ini?')">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="action" value="cancel_application">
                                            <input type="hidden" name="id_pengajuan" value="<?= (int) $application['id_pengajuan'] ?>">
                                            <button class="button button-quiet button-small" type="submit">Batalkan</button>
                                        </form>
                                    <?php else: ?>
                                        <span>—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>

            <?php elseif ($tab === 'contracts'): ?>
                <?php if (!$tenantData['contracts']): ?><section class="panel empty-state"><span>▤</span><strong>Belum ada kontrak sewa</strong><p>Informasi kontrak akan tersedia setelah data sewa tercatat.</p></section><?php else: ?><div class="contract-grid">
                    <?php foreach ($tenantData['contracts'] as $contract): ?><article class="panel contract-card"><div class="contract-card-head"><span class="unit-thumb">⌂</span><span class="status <?= $statusClass($contract['status_kontrak']) ?>"><?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?></span></div><h2><?= $e($contract['nama_unit']) ?></h2><p class="unit-address">⌖ <?= $e($contract['alamat']) ?></p><div class="contract-price"><?= $money($contract['harga_sewa']) ?><small> / bulan</small></div><div class="contract-dates"><div><span>Mulai sewa</span><strong><?= $date($contract['tanggal_mulai']) ?></strong></div><div><span>Berakhir</span><strong><?= $date($contract['tanggal_berakhir']) ?></strong></div></div><div class="owner-contact"><span>Kontak pemilik</span><strong><?= $e($contract['nama_pemilik'] ?: 'Belum tersedia') ?></strong><small><?= $e($contract['hp_pemilik'] ?: 'Kontak belum tersedia') ?></small></div><div class="contract-footer"><span>Tagihan <?= $e($contract['jadwal_tagihan'] ?: '—') ?></span><span>Jatuh tempo <?= $date($contract['tanggal_jatuh_tempo']) ?></span></div></article><?php endforeach; ?>
                </div><?php endif; ?>

            <?php elseif ($tab === 'payments'): ?>
                <section class="stat-grid finance-stats"><article class="stat-card"><span class="stat-icon icon-red">Rp</span><div><span class="stat-label">Total tertunda</span><strong class="stat-money"><?= $money($tenantData['stats']['outstanding']) ?></strong><small><?= (int) $tenantData['stats']['unpaid_count'] ?> tagihan</small></div></article><article class="stat-card"><span class="stat-icon icon-blue">▤</span><div><span class="stat-label">Total tagihan</span><strong><?= count($tenantData['bills']) ?></strong><small>Semua periode</small></div></article><article class="stat-card"><span class="stat-icon icon-green">✓</span><div><span class="stat-label">Riwayat transaksi</span><strong><?= count($tenantData['transactions']) ?></strong><small>Pembayaran tercatat</small></div></article></section>
                <section class="panel finance-panel"><div class="panel-heading"><div><h2>Daftar tagihan</h2><p>Tagihan dan status pembayaran kontrakanmu.</p></div></div>
                    <?php if (!$tenantData['bills']): ?><div class="empty-state"><span>Rp</span><strong>Belum ada tagihan</strong><p>Tagihan akan tampil jika sudah diterbitkan.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Unit</th><th>Periode</th><th>Jatuh tempo</th><th>Total</th><th>Status</th><th>Pembayaran</th></tr></thead><tbody>
                        <?php foreach ($tenantData['bills'] as $bill): ?><tr><td><strong><?= $e($bill['nama_unit']) ?></strong></td><td><?= $date($bill['periode_mulai']) ?><small>s/d <?= $date($bill['periode_akhir']) ?></small></td><td><?= $date($bill['tanggal_jatuh_tempo']) ?></td><td><strong><?= $money($bill['total_tagihan']) ?></strong></td><td><span class="status <?= $statusClass($bill['status_tagihan']) ?>"><?= $e(str_replace('_', ' ', $bill['status_tagihan'])) ?></span></td><td><button class="button button-outline button-small" type="button" disabled>Bayar <small>Segera</small></button></td></tr><?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>
                <section class="panel finance-panel"><div class="panel-heading"><div><h2>Riwayat pembayaran</h2><p>Transaksi yang tercatat pada akunmu.</p></div></div>
                    <?php if (!$tenantData['transactions']): ?><div class="empty-state"><span>↗</span><strong>Belum ada pembayaran tercatat</strong><p>Riwayat transaksi akan muncul setelah pembayaran dilakukan.</p></div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Nominal</th><th>Metode</th><th>Status</th></tr></thead><tbody>
                        <?php foreach ($tenantData['transactions'] as $transaction): ?><tr><td><?= $date($transaction['tanggal_bayar']) ?></td><td><strong><?= $money($transaction['nominal']) ?></strong></td><td><?= $e($transaction['metode_pembayaran']) ?></td><td><span class="status <?= $statusClass($transaction['status_transaksi']) ?>"><?= $e(str_replace('_', ' ', $transaction['status_transaksi'])) ?></span></td></tr><?php endforeach; ?>
                    </tbody></table></div><?php endif; ?>
                </section>

            <?php elseif ($tab === 'notifications'): ?>
                <section class="panel"><div class="panel-heading"><div><h2>Informasi terbaru</h2><p>Pengingat dan informasi terkait kontrakan.</p></div><span class="table-count"><?= count($tenantData['notifications']) ?> notifikasi</span></div>
                    <?php if (!$tenantData['notifications']): ?><div class="empty-state"><span>♧</span><strong>Belum ada notifikasi</strong><p>Informasi baru akan tampil di sini.</p></div><?php else: ?><div class="notification-list">
                        <?php foreach ($tenantData['notifications'] as $notification): ?><article class="notification-item"><span class="notification-icon">♧</span><div class="notification-copy"><div class="notification-title"><h3><?= $e($notification['judul']) ?></h3><span class="status <?= $statusClass($notification['status_baca']) ?>"><?= $e(str_replace('_', ' ', $notification['status_baca'])) ?></span></div><p><?= $e($notification['pesan']) ?></p><small><?= $date($notification['tanggal_dibuat']) ?></small></div></article><?php endforeach; ?>
                    </div><?php endif; ?>
                </section>

            <?php else: ?>
                <section class="profile-layout">
                    <article class="panel profile-card"><div class="profile-avatar"><?= $e($initial) ?></div><h2><?= $e($userName) ?></h2><span class="role-pill">Penyewa</span><p>Akun penyewa yang terdaftar di sistem pengelolaan kontrakan.</p></article>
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

            <footer class="dashboard-footer"><span>© <?= date('Y') ?> KontrakanKu</span><span>Portal penyewa · Prototipe awal</span></footer>
        </div>
    </main>
</div>
<script src="../assets/js/dashboard.js" defer></script>
</body>
</html>
