<?php
// [PEMWEB] Daftar aktivitas menampilkan status baca dan aksi untuk menandai notifikasi.
/** @var array<string, mixed> $dashboardData Data notifikasi pemilik dari controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $date Formatter tanggal dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var string $notificationMessage Pesan hasil aksi notifikasi. */
/** @var string $notificationMessageType Jenis pesan hasil aksi. */
/** @var int $unreadNotificationCount Jumlah notifikasi belum dibaca. */
?>

<?php if ($notificationMessage !== ''): ?>
    <div class="alert alert-<?= $e($notificationMessageType) ?>" role="status">
        <?= $e($notificationMessage) ?>
    </div>
<?php endif; ?>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Aktivitas terbaru</h2>
            <p>Informasi dan pengingat untuk akun pemilik.</p>
        </div>
        <span class="table-count">
            <?= (int) $unreadNotificationCount ?> belum dibaca
        </span>
    </div>

    <?php if (!$dashboardData['notifications']): ?>
        <div class="empty-state">
            <span>♧</span>
            <strong>Belum ada notifikasi</strong>
            <p>Notifikasi baru akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="notification-list">
            <?php foreach ($dashboardData['notifications'] as $notification): ?>
                <article class="notification-item">
                    <span class="notification-icon">♧</span>
                    <div class="notification-copy">
                        <div class="notification-title">
                            <h3><?= $e($notification['judul']) ?></h3>
                            <span class="status <?= $statusClass($notification['status_baca']) ?>">
                                <?= $e(str_replace('_', ' ', $notification['status_baca'])) ?>
                            </span>
                        </div>
                        <p><?= $e($notification['pesan']) ?></p>
                        <small><?= $date($notification['tanggal_dibuat']) ?></small>
                        <?php if ($notification['status_baca'] === 'belum_dibaca'): ?>
                            <form method="post" action="notifikasi-action.php">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <input type="hidden" name="action" value="mark_notification_read">
                                <input type="hidden" name="id_notifikasi" value="<?= (int) $notification['id_notifikasi'] ?>">
                                <button class="button button-outline button-small" type="submit">Tandai sudah dibaca</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
