<?php
/** @var callable $money Formatter nominal dari template induk. */
/** @var array<string, mixed> $tenantData Data tagihan dan transaksi dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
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

<section class="panel finance-panel">
    <div class="panel-heading">
        <div>
            <h2>Daftar tagihan</h2>
            <p>Tagihan dan status pembayaran kontrakanmu.</p>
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
                        ?>
                        <tr>
                            <td><strong><?= $e($bill['nama_unit']) ?></strong></td>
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
                                    <?php /* Form meneruskan data tagihan, metode, tanggal, token, dan bukti ke dashboard. */ ?>
                                    <form
                                        method="post"
                                        action="?tab=payments"
                                        enctype="multipart/form-data"
                                        data-payment-form
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="pay_bill">
                                        <input
                                            type="hidden"
                                            name="id_tagihan"
                                            value="<?= (int) $bill['id_tagihan'] ?>"
                                        >

                                        <label>
                                            Metode pembayaran
                                            <select name="metode_pembayaran" data-payment-method required>
                                                <option value="qris">QRIS</option>
                                                <option value="tunai">Tunai langsung ke pemilik</option>
                                            </select>
                                        </label>

                                        <?php /* Panel QR menampilkan penerima dan sisa tagihan untuk dibayar. */ ?>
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
                                                <p>
                                                    Bayar sesuai nominal di formulir (maksimal <?= $money($sisaTagihan) ?>), lalu unggah bukti.
                                                    Sisa tagihan tetap tercatat sampai seluruh pembayaran diverifikasi.
                                                </p>
                                            </div>
                                        </div>

                                        <?php /* Pilihan tunai dicatat pemilik sesudah uang diterima langsung. */ ?>
                                        <div class="cash-payment-panel" data-cash-panel aria-live="polite" hidden>
                                            <strong>Pembayaran tunai</strong>
                                            <p>
                                                Bayar langsung kepada pemilik. Pemilik akan mencatat pembayaran setelah uang diterima.
                                                Jangan kirim bukti QRIS untuk pembayaran tunai.
                                            </p>
                                        </div>

                                        <?php /* Tanggal, bukti, dan tombol ini hanya aktif untuk metode QRIS. */ ?>
                                        <div data-qris-only>
                                            <section class="payment-amount-panel" aria-label="Formulir nominal pembayaran">
                                                <h3>Formulir pembayaran</h3>
                                                <p>Nominal harus sama dengan sisa tagihan. Bukti akan menunggu verifikasi pemilik sebelum tagihan dinyatakan lunas.</p>
                                                <div class="payment-quick-choice">
                                                    <span>Pilihan cepat</span>
                                                    <button
                                                        class="button button-outline button-small"
                                                        type="button"
                                                        data-fill-remaining
                                                        data-remaining="<?= $e(number_format($sisaTagihan, 2, '.', '')) ?>"
                                                    >
                                                        Bayar sisa tagihan · <?= $money($sisaTagihan) ?>
                                                    </button>
                                                </div>
                                                <label class="payment-amount-field">
                                                    <span>Rp</span>
                                                    <input
                                                        type="number"
                                                        name="nominal"
                                                        min="0.01"
                                                        max="<?= $e(number_format($sisaTagihan, 2, '.', '')) ?>"
                                                        step="0.01"
                                                        value="<?= $e(number_format($sisaTagihan, 2, '.', '')) ?>"
                                                        readonly
                                                        aria-label="Nominal pembayaran"
                                                        data-payment-field
                                                        required
                                                    >
                                                </label>
                                            </section>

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
                                            <button
                                                class="button button-primary button-small"
                                                type="submit"
                                                data-qris-submit
                                            >
                                                Kirim bukti QRIS
                                            </button>
                                        </div>
                                    </form>
                                <?php /* Satu pengajuan pending per tagihan mencegah bukti pembayaran ganda. */ ?>
                                <?php elseif (!empty($bill['ada_pending'])): ?>
                                    <span>Menunggu verifikasi pemilik</span>
                                <?php else: ?>
                                    <span>Tagihan sudah lunas</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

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

<div class="prototype-note">
    <strong>Portal penyewa:</strong>
    pembayaran QRIS menunggu verifikasi pemilik. Pembayaran tunai dicatat pemilik setelah uang diterima langsung.
</div>
