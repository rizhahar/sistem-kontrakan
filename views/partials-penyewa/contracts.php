<?php
// [PEMWEB] Kartu kontrak menampilkan periode, kontak pemilik, dan formulir pengakhiran sewa.
/** @var array<string, mixed> $tenantData Data kontrak dan pengakhiran penyewa. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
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
            <?php
            // [PEMWEB][PBO] Objek DateTimeImmutable membaca batas hari pada periode tagihan.
            $latestTermination = null;
            foreach ($tenantData['termination_requests'] as $terminationRequest) {
                if ((int) $terminationRequest['id_kontrak_sewa'] === (int) $contract['id_kontrak_sewa']) {
                    $latestTermination = $terminationRequest;
                    break;
                }
            }

            $exitDates = [];
            foreach ($tenantData['bills'] as $bill) {
                if ((int) $bill['id_kontrak_sewa'] === (int) $contract['id_kontrak_sewa']
                    && $bill['periode_mulai'] >= date('Y-m-d')
                    && $bill['periode_mulai'] < $contract['tanggal_berakhir']
                ) {
                    $exitDates[$bill['periode_mulai']] = $bill['periode_mulai'];
                }
            }
            if ($contract['tanggal_berakhir'] >= date('Y-m-d')) {
                $exitDates[$contract['tanggal_berakhir']] = $contract['tanggal_berakhir'];
            }
            sort($exitDates);
            ?>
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

                <?php if ($latestTermination !== null): ?>
                    <div class="alert alert-<?= $latestTermination['status_pengakhiran'] === 'ditolak' ? 'error' : 'success' ?>" role="status">
                        Pengajuan pengakhiran tanggal <?= $date($latestTermination['tanggal_rencana_keluar']) ?>:
                        <?= $e(str_replace('_', ' ', $latestTermination['status_pengakhiran'])) ?>.
                        <?php if (!empty($latestTermination['catatan_pemilik'])): ?>
                            <span><?= $e($latestTermination['catatan_pemilik']) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($contract['status_kontrak'] === 'aktif'
                    && ($latestTermination['status_pengakhiran'] ?? '') !== 'pending'
                ): ?>
                    <form method="post" action="pengakhiran-action.php" class="termination-request-form">
                        <h3>Ajukan pengakhiran sewa</h3>
                        <?php if ($exitDates): ?>
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <input type="hidden" name="action" value="request_termination">
                            <input type="hidden" name="id_kontrak_sewa" value="<?= (int) $contract['id_kontrak_sewa'] ?>">

                            <div class="termination-request-fields">
                                <label for="termination-date-<?= (int) $contract['id_kontrak_sewa'] ?>">
                                    <span>Tanggal keluar</span>
                                    <select
                                        id="termination-date-<?= (int) $contract['id_kontrak_sewa'] ?>"
                                        name="tanggal_rencana_keluar"
                                        required
                                    >
                                        <option value="">Pilih tanggal</option>
                                        <?php foreach ($exitDates as $exitDate): ?>
                                            <option value="<?= $e($exitDate) ?>">
                                                <?= $date($exitDate) ?>
                                                <?= $exitDate === $contract['tanggal_berakhir'] ? '(akhir kontrak)' : '(awal periode tagihan)' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label for="termination-reason-<?= (int) $contract['id_kontrak_sewa'] ?>">
                                    <span>Alasan pengakhiran</span>
                                    <textarea
                                        id="termination-reason-<?= (int) $contract['id_kontrak_sewa'] ?>"
                                        name="alasan"
                                        rows="3"
                                        maxlength="5000"
                                        data-auto-resize
                                        placeholder="Tuliskan alasan pengakhiran sewa"
                                        required
                                    ></textarea>
                                </label>
                            </div>

                            <p class="form-help">Tanggal keluar mengikuti awal periode tagihan atau akhir kontrak. Tagihan sampai tanggal keluar harus lunas sebelum pemilik menyetujui.</p>
                            <button class="button button-primary" type="submit">Kirim pengajuan</button>
                        <?php else: ?>
                            <p class="form-help">Belum ada tanggal pengakhiran yang tersedia untuk kontrak ini.</p>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
