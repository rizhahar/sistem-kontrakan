<?php
// [PEMWEB] Partial ini merender error pemuatan dan feedback pengajuan atau pembayaran penyewa.
/** @var bool $loadError */
/** @var string $applicationMessage */
/** @var string $applicationMessageType */
/** @var string $tab */
/** @var string $paymentMessage */
/** @var string $paymentMessageType */
/** @var callable $e */
?>
<!-- Pesan penyewa dikumpulkan di sini agar kondisi feedback tidak memenuhi layout utama. -->
<?php if ($loadError): ?>
    <div class="alert alert-error" role="alert">
        <strong>Data belum bisa dimuat.</strong>
        Periksa koneksi database dan pastikan struktur database sesuai dengan dump terbaru.
    </div>
<?php endif; ?>
<?php if ($applicationMessage !== ''): ?>
    <div
        class="alert alert-<?= $e($applicationMessageType) ?>"
        role="status"
    >
        <?= $e($applicationMessage) ?>
    </div>
<?php endif; ?>
<?php if ($tab === 'payments' && $paymentMessage !== ''): ?>
    <div class="alert alert-<?= $e($paymentMessageType) ?>" role="status">
        <?= $e($paymentMessage) ?>
    </div>
<?php endif; ?>
