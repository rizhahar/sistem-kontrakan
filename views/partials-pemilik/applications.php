<?php
// [PEMWEB] Tabel pengajuan memuat detail calon penyewa dan tindakan setuju atau tolak.
/** @var array<string, mixed> $dashboardData Data pengajuan pemilik dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var array<string, mixed> $tabelFilter Konfigurasi filter dari dashboard pemilik. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Daftar pengajuan</h2>
            <p>Periksa detail calon penyewa sebelum memberi keputusan.</p>
        </div>
        <span class="table-count">
            <?= count($dashboardData['applications']) ?> pengajuan
        </span>
    </div>

    <?php
    // [PEMWEB][DAA] Gunakan filter bersama dengan konfigurasi khusus pengajuan.
    $filterKey = 'applications';
    $filterTab = 'applications';
    $filterConfig = $tabelFilter['applications'];
    require __DIR__ . '/filter-form.php';
    ?>

    <?php if (!$dashboardData['applications']): ?>
        <div class="empty-state">
            <span>✉</span>
            <strong>Belum ada pengajuan sewa</strong>
            <p>Pengajuan baru akan muncul di halaman ini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Penyewa</th>
                        <th>Unit</th>
                        <th>Mulai sewa</th>
                        <th>Durasi</th>
                        <th>Tanggal masuk</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['applications'] as $application): ?>
                        <?php
                        $applicationStatus = (string) ($application['status_pengajuan'] ?? '');
                        $isWaiting = in_array(
                            $applicationStatus,
                            ['pending', 'menunggu', 'menunggu_konfirmasi'],
                            true
                        );
                        $displayStatus = $isWaiting ? 'pending' : $applicationStatus;
                        ?>
                        <tr data-application-row="<?= (int) $application['id_pengajuan'] ?>">
                            <td class="application-person">
                                <strong><?= $e($application['nama_penyewa'] ?: 'Penyewa') ?></strong>
                                <small>
                                    <?= $e($application['email'] ?? '') ?>
                                    <?= !empty($application['no_hp']) ? ' · ' . $e($application['no_hp']) : '' ?>
                                </small>
                            </td>
                            <td><?= $e($application['nama_unit']) ?></td>
                            <td><?= $date($application['tanggal_mulai']) ?></td>
                            <td><?= (int) $application['durasi'] ?> bulan</td>
                            <td><?= $date($application['tanggal_pengajuan']) ?></td>
                            <td>
                                <span class="status application-status <?= $statusClass($displayStatus) ?>">
                                    <?= $e($isWaiting ? 'Menunggu' : str_replace('_', ' ', $applicationStatus)) ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-row review-actions">
                                    <?php if ($isWaiting): ?>
                                        <form method="post" action="pengajuan-action.php">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="action" value="approve_application">
                                            <input
                                                type="hidden"
                                                name="id_pengajuan"
                                                value="<?= (int) $application['id_pengajuan'] ?>"
                                            >
                                            <button
                                                class="button button-primary button-small"
                                                type="submit"
                                                onclick="return confirm('Setujui pengajuan ini dan buat kontrak serta tagihan pertama?')"
                                            >
                                                Terima
                                            </button>
                                        </form>

                                        <details class="reject-application">
                                            <summary class="button button-quiet button-small">Tolak</summary>
                                            <form method="post" action="pengajuan-action.php">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="action" value="reject_application">
                                                <input
                                                    type="hidden"
                                                    name="id_pengajuan"
                                                    value="<?= (int) $application['id_pengajuan'] ?>"
                                                >
                                                <label
                                                    class="visually-hidden"
                                                    for="reject-reason-<?= (int) $application['id_pengajuan'] ?>"
                                                >
                                                    Alasan penolakan
                                                </label>
                                                <textarea
                                                    id="reject-reason-<?= (int) $application['id_pengajuan'] ?>"
                                                    name="alasan_penolakan"
                                                    rows="2"
                                                    maxlength="500"
                                                    required
                                                    placeholder="Alasan penolakan"
                                                ></textarea>
                                                <button class="button button-outline button-small" type="submit">
                                                    Kirim penolakan
                                                </button>
                                            </form>
                                        </details>
                                    <?php else: ?>
                                        <span class="action-complete">Selesai</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
