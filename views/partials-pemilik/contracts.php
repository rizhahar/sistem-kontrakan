<?php
// [PEMWEB] Partial menampilkan kontrak, perpanjangan, serta keputusan pengakhiran sewa.
/** @var array<string, mixed> $dashboardData Data kontrak dan pengakhiran dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var array<string, mixed> $tabelFilter Konfigurasi filter dari dashboard pemilik. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Kontrak sewa</h2>
            <p>Perpanjang kontrak aktif dan pantau jadwal tagihan otomatis.</p>
        </div>
        <span class="table-count"><?= count($dashboardData['contracts']) ?> kontrak</span>
    </div>

    <?php
    // [PEMWEB][DAA] Gunakan filter bersama dengan konfigurasi khusus kontrak.
    $filterKey = 'contracts';
    $filterTab = 'contracts';
    $filterConfig = $tabelFilter['contracts'];
    require __DIR__ . '/filter-form.php';
    ?>

    <?php if (!$dashboardData['contracts']): ?>
        <div class="empty-state">
            <span>▤</span>
            <strong>Belum ada kontrak sewa</strong>
            <p>Kontrak akan dibuat setelah pengajuan penyewa disetujui.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Unit</th>
                        <th>Periode sewa</th>
                        <th>Harga sewa</th>
                        <th>Jadwal tagihan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['contracts'] as $contract): ?>
                        <tr>
                            <td><strong><?= $e($contract['nama_penyewa'] ?: 'Penyewa') ?></strong></td>
                            <td><?= $e($contract['nama_unit']) ?></td>
                            <td>
                                <?= $date($contract['tanggal_mulai']) ?>
                                <small>s/d <?= $date($contract['tanggal_berakhir']) ?></small>
                            </td>
                            <td><?= $money($contract['harga_sewa']) ?></td>
                            <td><?= $e($contract['jadwal_tagihan'] ?: '—') ?></td>
                            <td>
                                <span class="status <?= $statusClass($contract['status_kontrak']) ?>">
                                    <?= $e(str_replace('_', ' ', $contract['status_kontrak'])) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($contract['status_kontrak'] === 'aktif'): ?>
                                    <form
                                        method="post"
                                        action="kontrak-action.php"
                                        onsubmit="return confirm('Perpanjang kontrak dan buat tagihan untuk bulan tambahan?');"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="extend_contract">
                                        <input type="hidden" name="id_kontrak_sewa" value="<?= (int) $contract['id_kontrak_sewa'] ?>">
                                        <input
                                            type="hidden"
                                            name="tanggal_berakhir_sebelumnya"
                                            value="<?= $e($contract['tanggal_berakhir']) ?>"
                                        >
                                        <label>
                                            Tambah bulan (maks. 60)
                                            <input type="number" name="jumlah_bulan" min="1" max="60" value="1" required>
                                        </label>
                                        <button class="button button-outline button-small" type="submit">Perpanjang</button>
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
    <p class="form-help">Perpanjangan hanya tersedia untuk kontrak aktif. Tagihan tambahan dibuat otomatis dengan prorata bila periodenya tidak penuh.</p>
</section>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Pengajuan pengakhiran sewa</h2>
            <p>Persetujuan mensyaratkan tagihan sampai tanggal keluar lunas.</p>
        </div>
    </div>

    <?php if (!$dashboardData['termination_requests']): ?>
        <div class="empty-state">
            <span>✓</span>
            <strong>Belum ada pengajuan pengakhiran</strong>
            <p>Pengajuan dari penyewa akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa / unit</th>
                        <th>Tanggal pengajuan</th>
                        <th>Rencana keluar</th>
                        <th>Alasan</th>
                        <th>Kewajiban saat pengajuan</th>
                        <th>Status / keputusan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['termination_requests'] as $request): ?>
                        <tr>
                            <td>
                                <strong><?= $e($request['nama_penyewa'] ?: 'Penyewa') ?></strong>
                                <small><?= $e($request['nama_unit']) ?></small>
                            </td>
                            <td><?= $date($request['tanggal_pengajuan']) ?></td>
                            <td><?= $date($request['tanggal_rencana_keluar']) ?></td>
                            <td><?= $e($request['alasan']) ?></td>
                            <td><?= $money($request['total_kewajiban'] ?? 0) ?></td>
                            <td>
                                <span class="status <?= $statusClass($request['status_pengakhiran']) ?>">
                                    <?= $e(str_replace('_', ' ', $request['status_pengakhiran'])) ?>
                                </span>
                                <?php if (!empty($request['catatan_pemilik'])): ?>
                                    <small><?= $e($request['catatan_pemilik']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($request['status_pengakhiran'] === 'pending'): ?>
                                    <div class="inline-actions">
                                        <form
                                            method="post"
                                            action="kontrak-action.php"
                                            onsubmit="return confirm('Setujui pengakhiran? Tagihan setelah tanggal keluar yang belum memiliki pembayaran/riwayat akan dihapus.');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="action" value="approve_termination">
                                            <input type="hidden" name="id_pengakhiran" value="<?= (int) $request['id_pengakhiran'] ?>">
                                            <input type="text" name="catatan_pemilik" maxlength="5000" placeholder="Catatan (opsional)" aria-label="Catatan persetujuan">
                                            <button class="button button-primary button-small" type="submit">Setujui</button>
                                        </form>
                                        <form method="post" action="kontrak-action.php">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="action" value="reject_termination">
                                            <input type="hidden" name="id_pengakhiran" value="<?= (int) $request['id_pengakhiran'] ?>">
                                            <textarea name="catatan_pemilik" rows="2" maxlength="5000" placeholder="Alasan menolak" aria-label="Alasan penolakan" required></textarea>
                                            <button class="button button-quiet button-small" type="submit">Tolak</button>
                                        </form>
                                    </div>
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
