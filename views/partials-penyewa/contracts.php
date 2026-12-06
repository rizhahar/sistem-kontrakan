<?php
/** @var array<string, mixed> $tenantData Data kontrak penyewa dari controller. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
?>

<?php if (!$tenantData['contracts']): ?>
    <section class="panel empty-state">
        <span>▤</span>
        <strong>Belum ada kontrak sewa</strong>
        <p>Informasi kontrak akan tersedia setelah data sewa tercatat.</p>
    </section>
<?php else: ?>
    <div class="contract-grid">
        <?php foreach ($tenantData['contracts'] as $contract): ?>
            <article class="panel contract-card">
                <div class="contract-card-head">
                    <span class="unit-thumb">⌂</span>
                    <span class="status <?= $statusClass($contract['status_kontrak']) ?>">
                        <?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?>
                    </span>
                </div>

                <h2><?= $e($contract['nama_unit']) ?></h2>
                <p class="unit-address">⌖ <?= $e($contract['alamat']) ?></p>
                <div class="contract-price">
                    <?= $money($contract['harga_sewa']) ?>
                    <small>/ bulan</small>
                </div>

                <div class="contract-dates">
                    <div>
                        <span>Mulai sewa</span>
                        <strong><?= $date($contract['tanggal_mulai']) ?></strong>
                    </div>
                    <div>
                        <span>Berakhir</span>
                        <strong><?= $date($contract['tanggal_berakhir']) ?></strong>
                    </div>
                </div>

                <div class="owner-contact">
                    <span>Kontak pemilik</span>
                    <strong><?= $e($contract['nama_pemilik'] ?: 'Belum tersedia') ?></strong>
                    <small><?= $e($contract['hp_pemilik'] ?: 'Kontak belum tersedia') ?></small>
                </div>

                <div class="contract-footer">
                    <span>Tagihan <?= $e($contract['jadwal_tagihan'] ?: '—') ?></span>
                    <span>Jatuh tempo <?= $date($contract['tanggal_jatuh_tempo']) ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
