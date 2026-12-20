<?php
// [PEMWEB][DAA] Komponen filter bersama mempertahankan parameter pencarian tabel aktif.
/** @var string $filterKey Kunci konfigurasi filter. */
/** @var string $filterTab Tab dashboard untuk URL. */
/** @var array<string, mixed> $filterConfig Konfigurasi filter untuk tabel aktif. */
/** @var array<string, array<string, mixed>> $filterState Filter yang sudah dinormalisasi dashboard. */
/** @var callable $e Fungsi escape dari template induk. */
$nilaiFilterForm = $filterState[$filterKey];
$prefiksFilterForm = $e($filterKey);
?>
<!-- [PEMWEB][DAA] Form reusable mengirim filter tabel lewat GET; nilai terpilih dipertahankan setelah render. -->
<form class="filter-bar filter-bar-table" method="get" action="">
    <input type="hidden" name="tab" value="<?= $e($filterTab) ?>">
    <?php if (!empty($filterSubtabName) && !empty($filterSubtabValue)): ?>
        <input
            type="hidden"
            name="<?= $e($filterSubtabName) ?>"
            value="<?= $e($filterSubtabValue) ?>"
        >
    <?php endif; ?>
    <div class="filter-field filter-keyword">
        <label for="<?= $prefiksFilterForm ?>-keyword">Cari</label>
        <input
            id="<?= $prefiksFilterForm ?>-keyword"
            type="search"
            name="<?= $prefiksFilterForm ?>_keyword"
            placeholder="Kata kunci..."
            value="<?= $e($nilaiFilterForm['keyword']) ?>"
        >
    </div>
    <?php if (!empty($filterConfig['status_opsi'])): ?>
        <div class="filter-field">
            <label for="<?= $prefiksFilterForm ?>-status">Status</label>
            <select id="<?= $prefiksFilterForm ?>-status" name="<?= $prefiksFilterForm ?>_status">
                <option value="">Semua status</option>
                <?php foreach ($filterConfig['status_opsi'] as $opsiStatus): ?>
                    <option
                        value="<?= $e($opsiStatus) ?>"
                        <?= $nilaiFilterForm['status'] === $opsiStatus ? 'selected' : '' ?>
                    ><?= $e($filterConfig['status_label'][$opsiStatus] ?? $opsiStatus) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="filter-field">
        <label for="<?= $prefiksFilterForm ?>-urutan">Urutkan</label>
        <select id="<?= $prefiksFilterForm ?>-urutan" name="<?= $prefiksFilterForm ?>_urutan">
            <?php foreach ($filterConfig['urutan'] as $kunciUrutan => $opsiUrutan): ?>
                <option
                    value="<?= $e($kunciUrutan) ?>"
                    <?= $nilaiFilterForm['urutan'] === $kunciUrutan ? 'selected' : '' ?>
                ><?= $e($opsiUrutan['label']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-actions">
        <button class="button button-primary" type="submit">Cari</button>
        <a
            class="button button-outline"
            href="?tab=<?= $e($filterTab) ?><?= !empty($filterSubtabName) && !empty($filterSubtabValue)
                ? '&amp;' . rawurlencode($filterSubtabName) . '=' . rawurlencode($filterSubtabValue)
                : '' ?>"
        >Reset</a>
    </div>
</form>
