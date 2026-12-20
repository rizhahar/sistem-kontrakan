<?php
// [PEMWEB] Tabel ini memperlihatkan kontak penyewa dan status kontrak unit mereka.
/** @var array<string, mixed> $dashboardData Data penyewa yang disiapkan controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var array<string, mixed> $tabelFilter Konfigurasi filter dari dashboard pemilik. */
?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Penyewa kontrakan</h2>
            <p>Kontak penyewa dengan kontrak aktif atau pengakhiran yang masih diproses.</p>
        </div>
        <span class="table-count"><?= count($dashboardData['tenants']) ?> penyewa</span>
    </div>

    <?php
    // [PEMWEB][DAA] Gunakan filter bersama dengan konfigurasi khusus data penyewa.
    $filterKey = 'tenants';
    $filterTab = 'tenants';
    $filterConfig = $tabelFilter['tenants'];
    require __DIR__ . '/filter-form.php';
    ?>

    <?php if (!$dashboardData['tenants']): ?>
        <div class="empty-state">
            <span>♙</span>
            <strong>Belum ada data penyewa</strong>
            <p>Penyewa dengan kontrak selesai tetap dapat dilihat pada tab Kontrak sewa.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama penyewa</th>
                        <th>Kontak</th>
                        <th>Unit</th>
                        <th>Status kontrak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dashboardData['tenants'] as $tenant): ?>
                        <tr>
                            <td><strong><?= $e($tenant['nama']) ?></strong></td>
                            <td>
                                <?= $e($tenant['email']) ?>
                                <small><?= $e($tenant['no_hp']) ?></small>
                            </td>
                            <td><?= $e($tenant['nama_unit']) ?></td>
                            <td>
                                <span class="status <?= $statusClass($tenant['status_kontrak']) ?>">
                                    <?= $e(str_replace('_', ' ', $tenant['status_kontrak'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
