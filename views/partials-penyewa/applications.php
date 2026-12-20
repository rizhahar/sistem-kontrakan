<?php
// [PEMWEB] Riwayat pengajuan menampilkan status permohonan dan aksi pembatalan yang masih pending.
/** @var array<string, mixed> $tenantData Data pengajuan penyewa dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Riwayat pengajuan</h2>
            <p>Permohonan sewa yang tercatat pada akunmu.</p>
        </div>
        <div class="panel-heading-actions">
            <span class="table-count">
                <?= count($tenantData['applications']) ?> pengajuan
            </span>
            <a class="button button-primary button-small" href="?tab=apply">
                + Ajukan sewa
            </a>
        </div>
    </div>

    <?php if (!$tenantData['applications']): ?>
        <div class="empty-state">
            <span>↗</span>
            <strong>Belum ada pengajuan sewa</strong>
            <p>Jika kamu mengajukan sewa, statusnya akan muncul di sini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Harga / bulan</th>
                        <th>Tanggal pengajuan</th>
                        <th>Rencana mulai</th>
                        <th>Durasi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tenantData['applications'] as $application): ?>
                        <?php
                        $applicationStatus = (string) ($application['status_pengajuan'] ?? '');
                        $isWaiting = in_array(
                            $applicationStatus,
                            ['pending', 'menunggu', 'menunggu_konfirmasi'],
                            true
                        );
                        $displayStatus = $isWaiting ? 'pending' : $applicationStatus;
                        ?>
                        <tr>
                            <td>
                                <strong><?= $e($application['nama_unit'] ?: 'Unit kontrakan') ?></strong>
                                <?php if ($applicationStatus === 'ditolak' && !empty($application['alasan_penolakan'])): ?>
                                    <small class="rejection-reason">
                                        Catatan: <?= $e($application['alasan_penolakan']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td><?= $money($application['harga_sewa']) ?></td>
                            <td><?= $date($application['tanggal_pengajuan']) ?></td>
                            <td><?= $date($application['tanggal_mulai']) ?></td>
                            <td><?= (int) $application['durasi'] ?> bulan</td>
                            <td>
                                <span class="status <?= $statusClass($displayStatus) ?>">
                                    <?= $e($isWaiting ? 'Menunggu' : str_replace('_', ' ', $applicationStatus)) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isWaiting): ?>
                                    <form
                                        method="post"
                                        action="pengajuan-action.php"
                                        onsubmit="return confirm('Batalkan pengajuan ini?')"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="cancel_application">
                                        <input
                                            type="hidden"
                                            name="id_pengajuan"
                                            value="<?= (int) $application['id_pengajuan'] ?>"
                                        >
                                        <button class="button button-quiet button-small" type="submit">
                                            Batalkan
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span>—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
