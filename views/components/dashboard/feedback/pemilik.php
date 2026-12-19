<?php
// [PEMWEB] Partial ini merender error pemuatan dan pesan aksi yang relevan dengan tab pemilik.
/** @var bool $loadError */
/** @var string $applicationMessage */
/** @var string $applicationMessageType */
/** @var string $tab */
/** @var string $unitMessage */
/** @var string $unitMessageType */
/** @var string $paymentMessage */
/** @var string $paymentMessageType */
/** @var callable $e */
?>
<!-- Pesan pemilik dikumpulkan di sini agar kondisi feedback tidak memenuhi layout utama. -->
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
<?php if ($tab === 'units' && $unitMessage !== ''): ?>
    <div class="alert alert-<?= $e($unitMessageType) ?>" role="status">
        <?= $e($unitMessage) ?>
    </div>
<?php endif; ?>
<?php if ($tab === 'finance' && $paymentMessage !== ''): ?>
    <div class="alert alert-<?= $e($paymentMessageType) ?>" role="status">
        <?= $e($paymentMessage) ?>
    </div>
<?php endif; ?>
