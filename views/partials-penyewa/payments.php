<?php
// [PEMWEB] Tab pembayaran menampilkan tagihan, riwayat, dan checkout sesuai metode bayar.
/** @var callable $money Formatter nominal dari template induk. */
/** @var array<string, mixed> $tenantData Data tagihan dan transaksi dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */

// [PEMWEB] Checkout hanya dibuka untuk tagihan terpilih yang masih memiliki sisa pembayaran.
// Form pembayaran hanya dibuka untuk tagihan yang dipilih, bukan di setiap baris tabel.
$selectedBill = null;
$selectedBillRemaining = 0.0;
$requestedBillId = filter_var($_GET['pay'] ?? null, FILTER_VALIDATE_INT);
if ($requestedBillId !== false && $requestedBillId !== null) {
    foreach ($tenantData['bills'] as $candidateBill) {
        $candidateRemaining = max(
            0,
            (float) $candidateBill['total_tagihan'] - (float) ($candidateBill['total_terbayar'] ?? 0)
        );
        if ((int) $candidateBill['id_tagihan'] === $requestedBillId
            && $candidateBill['status_tagihan'] !== 'lunas'
            && empty($candidateBill['ada_pending'])
            && $candidateRemaining > 0
        ) {
            $selectedBill = $candidateBill;
            $selectedBillRemaining = $candidateRemaining;
            break;
        }
    }
}

$paymentSections = [
    'bills' => ['label' => 'Daftar tagihan', 'count' => count($tenantData['bills'])],
];
if ($selectedBill !== null) {
    $paymentSections['checkout'] = ['label' => 'Form pembayaran'];
}
$paymentSections['overdue'] = [
    'label' => 'Riwayat tunggakan',
    'count' => count($tenantData['overdue_history']),
];
$paymentSections['history'] = [
    'label' => 'Riwayat pembayaran',
    'count' => count($tenantData['transactions']),
];
$paymentSection = $_GET['payment_section'] ?? ($selectedBill !== null ? 'checkout' : 'bills');
if (!is_string($paymentSection) || !isset($paymentSections[$paymentSection])) {
    $paymentSection = 'bills';
}
?>

<section class="stat-grid finance-stats">
    <article class="stat-card">
        <span class="stat-icon icon-red">Rp</span>
        <div>
            <span class="stat-label">Total tertunda</span>
            <strong class="stat-money"><?= $money($tenantData['stats']['outstanding']) ?></strong>
            <small><?= (int) $tenantData['stats']['unpaid_count'] ?> tagihan</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-blue">▤</span>
        <div>
            <span class="stat-label">Total tagihan</span>
            <strong><?= count($tenantData['bills']) ?></strong>
            <small>Semua periode</small>
        </div>
    </article>
    <article class="stat-card">
        <span class="stat-icon icon-green">✓</span>
        <div>
            <span class="stat-label">Riwayat transaksi</span>
            <strong><?= count($tenantData['transactions']) ?></strong>
            <small>Pembayaran tercatat</small>
        </div>
    </article>
</section>

<nav class="inner-tabs" aria-label="Navigasi tagihan dan pembayaran">
    <?php foreach ($paymentSections as $sectionKey => $section): ?>
        <a
            class="inner-tab<?= $paymentSection === $sectionKey ? ' is-active' : '' ?>"
            href="?tab=payments&amp;payment_section=<?= $e($sectionKey) ?><?= $sectionKey === 'checkout'
                ? '&amp;pay=' . (int) $selectedBill['id_tagihan']
                : '' ?>"
            <?= $paymentSection === $sectionKey ? 'aria-current="page"' : '' ?>
        >
            <span><?= $e($section['label']) ?></span>
            <?php if (isset($section['count'])): ?>
                <small class="inner-tab-count"><?= (int) $section['count'] ?></small>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($paymentSection === 'bills'): ?>
<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Daftar tagihan</h2>
            <p>Tagihan yang lewat jatuh tempo ditandai menunggak tanpa tambahan denda.</p>
        </div>
    </div>

    <?php if (!$tenantData['bills']): ?>
        <div class="empty-state">
            <span>Rp</span>
            <strong>Belum ada tagihan</strong>
            <p>Tagihan akan tampil jika sudah diterbitkan.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Periode</th>
                        <th>Jatuh tempo</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenantData['bills'] as $bill): ?>
                        <?php
                        $sisaTagihan = max(
                            0,
                            (float) $bill['total_tagihan'] - (float) ($bill['total_terbayar'] ?? 0)
                        );
                        $awalPeriode = new DateTimeImmutable($bill['periode_mulai']);
                        $akhirPeriode = new DateTimeImmutable($bill['periode_akhir']);
                        $isProrata = $awalPeriode->format('d') !== '01'
                            || $akhirPeriode->format('d') !== $akhirPeriode->format('t');
                        ?>
                        <tr>
                            <td><strong><?= $e($bill['nama_unit']) ?></strong></td>
                            <td>
                                <?= $date($bill['periode_mulai']) ?>
                                <small>s/d <?= $date($bill['periode_akhir']) ?></small>
                                <?php if ($isProrata): ?>
                                    <small class="bill-proration-label">Tagihan prorata</small>
                                <?php endif; ?>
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
                                    <a
                                        class="button button-outline button-small"
                                        href="?tab=payments&amp;payment_section=checkout&amp;pay=<?= (int) $bill['id_tagihan'] ?>#payment-form"
                                    >
                                        Bayar tagihan
                                    </a>
                                <?php elseif (!empty($bill['ada_pending'])): ?>
                                    <span>Menunggu verifikasi</span>
                                <?php else: ?>
                                    <span>Tagihan lunas</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php elseif ($paymentSection === 'overdue'): ?>
<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Riwayat tunggakan</h2>
            <p>Catatan tagihan yang pernah melewati jatuh tempo. Tidak ada denda.</p>
        </div>
    </div>

    <?php if (!$tenantData['overdue_history']): ?>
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
                        <th>Unit</th>
                        <th>Jatuh tempo</th>
                        <th>Status tagihan</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenantData['overdue_history'] as $history): ?>
                        <tr>
                            <td><?= $date($history['tanggal_tindakan']) ?></td>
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
<?php elseif ($paymentSection === 'checkout' && $selectedBill !== null): ?>
    <section class="panel finance-panel payment-checkout-panel" id="payment-form">
        <div class="panel-heading">
            <div>
                <h2>Form pembayaran</h2>
                <p>Periksa tagihan yang dipilih sebelum mengirim pembayaran.</p>
            </div>
            <a class="button button-quiet button-small" href="?tab=payments&amp;payment_section=bills">Tutup</a>
        </div>

        <div class="payment-checkout-summary">
            <div>
                <span>Unit</span>
                <strong><?= $e($selectedBill['nama_unit']) ?></strong>
            </div>
            <div>
                <span>Periode tagihan</span>
                <strong><?= $date($selectedBill['periode_mulai']) ?> – <?= $date($selectedBill['periode_akhir']) ?></strong>
            </div>
            <div>
                <span>Jatuh tempo</span>
                <strong><?= $date($selectedBill['tanggal_jatuh_tempo']) ?></strong>
            </div>
            <div>
                <span>Sisa yang harus dibayar</span>
                <strong><?= $money($selectedBillRemaining) ?></strong>
            </div>
        </div>

        <form
            class="payment-checkout-form"
            method="post"
            action="pembayaran-action.php"
            enctype="multipart/form-data"
            data-payment-form
        >
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            <input type="hidden" name="action" value="pay_bill">
            <input type="hidden" name="id_tagihan" value="<?= (int) $selectedBill['id_tagihan'] ?>">

            <label>
                Metode pembayaran
                <select name="metode_pembayaran" data-payment-method required>
                    <option value="qris">QRIS</option>
                    <option value="tunai">Tunai langsung ke pemilik</option>
                </select>
            </label>

            <div class="qris-payment-panel" data-qris-panel aria-live="polite">
                <img
                    class="qris-payment-image"
                    src="../assets/img/qris-pemilik.jpeg"
                    alt="QR pembayaran milik pemilik kontrakan"
                    loading="lazy"
                    decoding="async"
                >
                <div>
                    <strong>Scan QR pemilik untuk membayar</strong>
                    <p>Bayar sesuai nominal sisa tagihan, lalu unggah bukti. Pembayaran menunggu verifikasi pemilik.</p>
                </div>
            </div>

            <div class="cash-payment-panel" data-cash-panel aria-live="polite" hidden>
                <strong>Pembayaran tunai</strong>
                <p>Bayar langsung kepada pemilik. Pemilik akan mencatatnya setelah uang diterima. Tidak perlu mengirim bukti QRIS.</p>
            </div>

            <div data-qris-only>
                <section class="payment-amount-panel" aria-label="Nominal pembayaran">
                    <h3>Nominal pembayaran</h3>
                    <p>Nominal harus sama dengan sisa tagihan.</p>
                    <div class="payment-quick-choice">
                        <span>Pilihan cepat</span>
                        <button
                            class="button button-outline button-small"
                            type="button"
                            data-fill-remaining
                            data-remaining="<?= $e(number_format($selectedBillRemaining, 2, '.', '')) ?>"
                        >
                            Isi sisa tagihan · <?= $money($selectedBillRemaining) ?>
                        </button>
                    </div>
                    <label class="payment-amount-field">
                        <span>Rp</span>
                        <input
                            type="number"
                            name="nominal"
                            min="0.01"
                            max="<?= $e(number_format($selectedBillRemaining, 2, '.', '')) ?>"
                            step="0.01"
                            value="<?= $e(number_format($selectedBillRemaining, 2, '.', '')) ?>"
                            readonly
                            aria-label="Nominal pembayaran"
                            data-payment-field
                            required
                        >
                    </label>
                </section>

                <div class="payment-checkout-fields">
                    <label>
                        Tanggal bayar
                        <input
                            type="date"
                            name="tanggal_bayar"
                            max="<?= $e(date('Y-m-d')) ?>"
                            value="<?= $e(date('Y-m-d')) ?>"
                            data-payment-field
                            required
                        >
                    </label>
                    <label>
                        Bukti QRIS (JPG/PNG/PDF, maks. 5 MB)
                        <input
                            type="file"
                            name="bukti"
                            accept="image/jpeg,image/png,application/pdf"
                            data-payment-field
                            required
                        >
                    </label>
                </div>
                <button class="button button-primary" type="submit" data-qris-submit>Kirim bukti QRIS</button>
            </div>
        </form>
    </section>
    <div class="prototype-note">
        <strong>Portal penyewa:</strong>
        pembayaran QRIS menunggu verifikasi pemilik. Pembayaran tunai dicatat pemilik setelah uang diterima langsung.
    </div>
<?php elseif ($paymentSection === 'history'): ?>
<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Riwayat pembayaran</h2>
            <p>Transaksi yang tercatat pada akunmu.</p>
        </div>
    </div>

    <?php if (!$tenantData['transactions']): ?>
        <div class="empty-state">
            <span>↗</span>
            <strong>Belum ada pembayaran tercatat</strong>
            <p>Riwayat transaksi akan muncul setelah pembayaran dilakukan.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenantData['transactions'] as $transaction): ?>
                        <tr>
                            <td><?= $date($transaction['tanggal_bayar']) ?></td>
                            <td><strong><?= $money($transaction['nominal']) ?></strong></td>
                            <td><?= $e($transaction['metode_pembayaran']) ?></td>
                            <td>
                                <span class="status <?= $statusClass($transaction['status_transaksi']) ?>">
                                    <?= $e(str_replace('_', ' ', $transaction['status_transaksi'])) ?>
                                </span>
                                <?php
                                $buktiValid = preg_match(
                                    '#^storage/payment-proofs/[a-f0-9]{32}\.(jpg|png|pdf)$#',
                                    (string) $transaction['bukti_pembayaran']
                                ) === 1;
                                ?>
                                <?php if ($buktiValid): ?>
                                    <small>
                                        <a
                                            href="../bukti-pembayaran.php?id=<?= (int) $transaction['id_transaksi'] ?>"
                                            target="_blank"
                                            rel="noopener"
                                        >
                                            Lihat bukti
                                        </a>
                                    </small>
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
