<?php
// [PEMWEB] Tab keuangan merangkum tagihan, tunggakan, transaksi, dan tindakan verifikasi.
/** @var array<string, mixed> $dashboardData Data tagihan dan transaksi dari controller. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var array<string, mixed> $tabelFilter Konfigurasi filter dari dashboard pemilik. */
$financeSections = [
    'bills' => ['label' => 'Tagihan penyewa', 'count' => count($dashboardData['bills'])],
    'overdue' => ['label' => 'Riwayat tunggakan', 'count' => count($dashboardData['overdue_history'])],
    'transactions' => ['label' => 'Riwayat pembayaran', 'count' => count($dashboardData['transactions'])],
];
$financeSection = $_GET['finance_section'] ?? 'bills';
if (!is_string($financeSection) || !isset($financeSections[$financeSection])) {
    $financeSection = 'bills';
}
$filterSubtabName = 'finance_section';
$filterSubtabValue = $financeSection;
?>

<!-- [PEMWEB] Kartu ringkasan menunjukkan jumlah tagihan, transaksi, dan saldo tertunda. -->
<section class="stat-grid finance-stats">
    <article class="stat-card">
        <span class="stat-icon icon-blue">▤</span>
        <div>
            <span class="stat-label">Total tagihan</span>
            <strong><?= count($dashboardData['bills']) ?></strong>
            <small>Seluruh periode</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-green">✓</span>
        <div>
            <span class="stat-label">Transaksi tercatat</span>
            <strong><?= count($dashboardData['transactions']) ?></strong>
            <small>Riwayat pembayaran</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-red">Rp</span>
        <div>
            <span class="stat-label">Belum lunas</span>
            <strong class="stat-money"><?= $money($dashboardData['stats']['outstanding']) ?></strong>
            <small>Tagihan tertunda</small>
        </div>
    </article>
</section>

<nav class="inner-tabs" aria-label="Navigasi tagihan dan pembayaran">
    <?php foreach ($financeSections as $sectionKey => $section): ?>
        <a
            class="inner-tab<?= $financeSection === $sectionKey ? ' is-active' : '' ?>"
            href="?tab=finance&amp;finance_section=<?= $e($sectionKey) ?>"
            <?= $financeSection === $sectionKey ? 'aria-current="page"' : '' ?>
        >
            <span><?= $e($section['label']) ?></span>
            <small class="inner-tab-count"><?= (int) $section['count'] ?></small>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($financeSection === 'bills'): ?>
<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Tagihan penyewa</h2>
            <p>Tagihan yang lewat jatuh tempo ditandai menunggak tanpa tambahan denda.</p>
        </div>
    </div>

    <?php
    // [PEMWEB][DAA] Terapkan filter bersama pada tabel tagihan di tab keuangan.
    $filterKey = 'bills';
    $filterTab = 'finance';
    $filterConfig = $tabelFilter['bills'];
    require __DIR__ . '/filter-form.php';
    ?>

    <?php if (!$dashboardData['bills']): ?>
        <div class="empty-state">
            <span>Rp</span>
            <strong>Belum ada tagihan</strong>
            <p>Data tagihan kontrak akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Unit</th>
                        <th>Periode</th>
                        <th>Jatuh tempo</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['bills'] as $bill): ?>
                        <?php
                        $sisaTagihan = max(
                            0,
                            (float) $bill['total_tagihan'] - (float) ($bill['total_terbayar'] ?? 0)
                        );
                        ?>
                        <tr>
                            <td><strong><?= $e($bill['nama_penyewa'] ?: 'Penyewa') ?></strong></td>
                            <td><?= $e($bill['nama_unit']) ?></td>
                            <td>
                                <?= $date($bill['periode_mulai']) ?>
                                <small>s/d <?= $date($bill['periode_akhir']) ?></small>
                            </td>
                            <td><?= $date($bill['tanggal_jatuh_tempo']) ?></td>
                            <td>
                                <strong><?= $money($bill['total_tagihan']) ?></strong>
                                <small>Sisa <?= $money($sisaTagihan) ?></small>
                            </td>
                            <td>
                                <span class="status <?= $statusClass($bill['status_tagihan']) ?>">
                                    <?= $e(str_replace('_', ' ', $bill['status_tagihan'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($bill['status_tagihan'] !== 'lunas' && empty($bill['ada_pending']) && $sisaTagihan > 0): ?>
                                    <?php /* Pemilik mencatat tunai hanya setelah uang diterima langsung. */ ?>
                                    <form
                                        method="post"
                                        action="pembayaran-action.php"
                                        onsubmit="return confirm('Pastikan uang tunai sudah diterima. Catat pembayaran ini?')"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="record_cash">
                                        <input type="hidden" name="finance_section" value="bills">
                                        <input type="hidden" name="id_tagihan" value="<?= (int) $bill['id_tagihan'] ?>">
                                        <input
                                            type="hidden"
                                            name="nominal"
                                            value="<?= $e(number_format($sisaTagihan, 2, '.', '')) ?>"
                                        >
                                        <button class="button button-primary button-small" type="submit">
                                            Catat cash
                                        </button>
                                    </form>
                                <?php elseif (!empty($bill['ada_pending'])): ?>
                                    <small>Selesaikan verifikasi yang tertunda dahulu.</small>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php elseif ($financeSection === 'overdue'): ?>
<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Riwayat tunggakan</h2>
            <p>Catatan saat tagihan berubah menjadi menunggak. Tidak ada denda.</p>
        </div>
    </div>

    <?php
    // [PEMWEB][DAA] Terapkan filter bersama pada riwayat tunggakan.
    $filterKey = 'overdue_history';
    $filterTab = 'finance';
    $filterConfig = $tabelFilter['overdue_history'];
    require __DIR__ . '/filter-form.php';
    ?>

    <?php if (!$dashboardData['overdue_history']): ?>
        <div class="empty-state">
            <span>✓</span>
            <strong>Belum ada riwayat tunggakan</strong>
            <p>Riwayat akan tercatat di sini jika tagihan melewati jatuh tempo.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal dicatat</th>
                        <th>Penyewa</th>
                        <th>Unit</th>
                        <th>Jatuh tempo</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['overdue_history'] as $history): ?>
                        <tr>
                            <td><?= $date($history['tanggal_tindakan']) ?></td>
                            <td><?= $e($history['nama_penyewa'] ?: 'Penyewa') ?></td>
                            <td><?= $e($history['nama_unit']) ?></td>
                            <td><?= $date($history['tanggal_jatuh_tempo']) ?></td>
                            <td>
                                <span class="status <?= $statusClass($history['status_tagihan']) ?>">
                                    <?= $e(str_replace('_', ' ', $history['status_tagihan'])) ?>
                                </span>
                            </td>
                            <td><?= $e($history['catatan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php else: ?>
<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Riwayat pembayaran</h2>
            <p>Transaksi yang dicatat oleh penyewa.</p>
        </div>
    </div>

    <?php
    // [PEMWEB][DAA] Terapkan filter bersama pada riwayat transaksi.
    $filterKey = 'transactions';
    $filterTab = 'finance';
    $filterConfig = $tabelFilter['transactions'];
    require __DIR__ . '/filter-form.php';
    ?>

    <?php if (!$dashboardData['transactions']): ?>
        <div class="empty-state">
            <span>↗</span>
            <strong>Belum ada transaksi</strong>
            <p>Transaksi pembayaran akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Tanggal</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Bukti</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['transactions'] as $transaction): ?>
                        <tr>
                            <td><?= $e($transaction['nama_penyewa'] ?: 'Penyewa') ?></td>
                            <td><?= $date($transaction['tanggal_bayar']) ?></td>
                            <td><?= $e($transaction['metode_pembayaran']) ?></td>
                            <td><strong><?= $money($transaction['nominal']) ?></strong></td>
                            <td>
                                <?php
                                $buktiValid = preg_match(
                                    '#^storage/payment-proofs/[a-f0-9]{32}\.(jpg|png|pdf)$#',
                                    (string) $transaction['bukti_pembayaran']
                                ) === 1;
                                ?>
                                <?php if ($buktiValid): ?>
                                    <a
                                        href="../bukti-pembayaran.php?id=<?= (int) $transaction['id_transaksi'] ?>"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        Lihat bukti
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status <?= $statusClass($transaction['status_transaksi']) ?>">
                                    <?= $e(str_replace('_', ' ', $transaction['status_transaksi'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($transaction['status_transaksi'] === 'menunggu_verifikasi'): ?>
                                    <?php /* Hanya transaksi pending yang bisa diputuskan pemilik. */ ?>
                                    <form method="post" action="pembayaran-action.php" class="inline-actions">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="verify_payment">
                                        <input type="hidden" name="finance_section" value="transactions">
                                        <input
                                            type="hidden"
                                            name="id_transaksi"
                                            value="<?= (int) $transaction['id_transaksi'] ?>"
                                        >
                                        <button
                                            class="button button-primary button-small"
                                            type="submit"
                                            name="keputusan"
                                            value="terima"
                                        >
                                            Terima
                                        </button>
                                        <button
                                            class="button button-quiet button-small"
                                            type="submit"
                                            name="keputusan"
                                            value="tolak"
                                            onclick="return confirm('Tolak bukti pembayaran ini?')"
                                        >
                                            Tolak
                                        </button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
