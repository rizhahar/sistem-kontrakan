<?php
/**
 * Form pencarian reusable untuk tabel dashboard pemilik.
 * Variabel: $filterKey (kunci config), $filterTab (tab URL),
 * $filterConfig, $filterState, $e (escape dari template induk).
 */
$nilaiFilterForm = $filterState[$filterKey];
$prefiksFilterForm = $e($filterKey);
?>
<form class="filter-bar filter-bar-table" method="get" action="">
    <input type="hidden" name="tab" value="<?= $e($filterTab) ?>">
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
        <a class="button button-outline" href="?tab=<?= $e($filterTab) ?>">Reset</a>
    </div>
</form>
