<?php
// [PEMWEB] Kartu unit mendukung pengelolaan detail dan status unit milik pemilik.
/** @var array<string, mixed> $dashboardData Data dashboard yang disiapkan controller. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var array<string, mixed> $unitFilter Filter pencarian dari controller. */
?>
                <div class="section-toolbar">
                    <div>
                        <h2>Semua unit kontrakan</h2>
                        <p><span id="unit-count"><?= count($dashboardData['units']) ?></span> unit terdaftar pada akun ini.</p>
                    </div>
                    <a class="button button-primary" href="unit-form.php?mode=add">+ Tambah unit</a>
                </div>

                <!-- [PEMWEB][DAA] Form GET mengirim kata kunci, status, rentang harga, dan urutan ke dashboard. -->
                <form class="filter-bar" method="get" action="">
                    <input type="hidden" name="tab" value="units">
                    <div class="filter-field filter-keyword">
                        <label for="owner-keyword">Cari unit</label>
                        <input id="owner-keyword" type="search" name="keyword" placeholder="Nama, alamat, atau fasilitas" value="<?= $e($unitFilter['keyword']) ?>">
                    </div>
                    <div class="filter-field">
                        <label for="owner-status">Status</label>
                        <select id="owner-status" name="status">
                            <option value="">Semua status</option>
                            <?php foreach (['tersedia' => 'Tersedia', 'disewa' => 'Disewa', 'perbaikan' => 'Perbaikan'] as $value => $label): ?>
                                <option value="<?= $e($value) ?>" <?= $unitFilter['status'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="owner-min">Harga min</label>
                        <input id="owner-min" type="number" min="0" step="10000" name="harga_min" placeholder="0" value="<?= $e($unitFilter['harga_min'] ?? '') ?>">
                    </div>
                    <div class="filter-field">
                        <label for="owner-max">Harga maks</label>
                        <input id="owner-max" type="number" min="0" step="10000" name="harga_max" placeholder="Tanpa batas" value="<?= $e($unitFilter['harga_max'] ?? '') ?>">
                    </div>
                    <div class="filter-field">
                        <label for="owner-urutan">Urutkan</label>
                        <select id="owner-urutan" name="urutan">
                            <?php foreach (['terbaru' => 'Terbaru', 'nama_asc' => 'Nama A–Z', 'nama_desc' => 'Nama Z–A', 'harga_asc' => 'Harga rendah dulu', 'harga_desc' => 'Harga tinggi dulu'] as $value => $label): ?>
                                <option value="<?= $e($value) ?>" <?= $unitFilter['urutan'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <button class="button button-primary" type="submit">Cari</button>
                        <a class="button button-outline" href="?tab=units">Reset</a>
                    </div>
                </form>
                <p class="filter-result">Menampilkan <?= count($dashboardData['units']) ?> unit<?= $unitFilter['keyword'] !== '' ? ' untuk "' . $e($unitFilter['keyword']) . '"' : '' ?>.</p>

                <section class="block-gallery" aria-labelledby="block-gallery-title">
                    <div class="block-gallery-heading">
                        <div>
                            <span class="eyebrow">FOTO AREA BERSAMA</span>
                            <h2 id="block-gallery-title">Blok kontrakan</h2>
                            <p>Gambaran area dan lorong blok, bukan foto masing-masing unit.</p>
                        </div>
                    </div>
                    <div class="block-gallery-grid">
                        <figure class="block-photo">
                            <img src="../assets/img/Unit%20Blok%20A.jpeg" alt="Lorong dan pintu unit pada Blok A" loading="lazy" decoding="async">
                            <figcaption>Blok A</figcaption>
                        </figure>
                        <figure class="block-photo">
                            <img src="../assets/img/Unit%20Blok%20B.jpeg" alt="Deretan unit dan area parkir di Blok B" loading="lazy" decoding="async">
                            <figcaption>Blok B</figcaption>
                        </figure>
                        <figure class="block-photo">
                            <img src="../assets/img/Unit%20Blok%20C.jpeg" alt="Tampak luar Blok C dengan halaman bersama" loading="lazy" decoding="async">
                            <figcaption>Blok C</figcaption>
                        </figure>
                    </div>
                </section>

                <?php if (!$dashboardData['units']): ?>
                    <div class="panel empty-state" id="unit-empty-state">
                        <span>⌂</span>
                        <strong>Belum ada unit kontrakan</strong>
                        <p>Tambahkan unit untuk mengisi nama, harga, fasilitas, dan deskripsinya.</p>
                    </div>
                <?php endif; ?>

                <div class="unit-grid" id="owner-unit-grid">
                    <?php foreach ($dashboardData['units'] as $unit): ?>
                        <article class="unit-card" data-unit-card
                            data-unit-id="<?= (int) $unit['id_kontrakan'] ?>"
                            data-unit-name="<?= $e($unit['nama_unit']) ?>"
                            data-unit-address="<?= $e($unit['alamat']) ?>"
                            data-unit-description="<?= $e($unit['deskrip'] ?? '') ?>"
                            data-unit-price="<?= $e($unit['harga_sewa']) ?>"
                            data-unit-facilities="<?= $e($unit['fasilitas'] ?? '') ?>">
                            <div class="unit-cover">
                                <span class="cover-house">⌂</span>
                                <span class="status <?= $statusClass($unit['status_unit']) ?>"><?= $e($unit['status_unit']) ?></span>
                            </div>
                            <div class="unit-card-body">
                                <h3 data-unit-name-text><?= $e($unit['nama_unit']) ?></h3>
                                <p class="unit-address" data-unit-address-text>⌖ <?= $e($unit['alamat']) ?></p>
                                <strong class="unit-price"><span data-unit-price-text><?= $money($unit['harga_sewa']) ?></span><small> / bulan</small></strong>
                                <p class="unit-description" data-unit-description-text><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></p>
                                <div class="facility-text">
                                    <span>Fasilitas</span>
                                    <p data-unit-facilities-text>
                                        <?= $e($unit['fasilitas'] ?: 'Belum ada detail fasilitas.') ?>
                                    </p>
                                </div>
                                <details class="unit-details">
                                    <summary>Lihat detail unit</summary>
                                    <dl>
                                        <div>
                                            <dt>Nama unit</dt>
                                            <dd data-unit-detail-name><?= $e($unit['nama_unit']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Alamat</dt>
                                            <dd data-unit-detail-address><?= $e($unit['alamat']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Deskripsi</dt>
                                            <dd data-unit-detail-description>
                                                <?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?>
                                            </dd>
                                        </div>
                                        <div>
                                            <dt>Fasilitas</dt>
                                            <dd data-unit-detail-facilities>
                                                <?= $e($unit['fasilitas'] ?: 'Belum ada detail fasilitas.') ?>
                                            </dd>
                                        </div>
                                    </dl>
                                </details>
                                <div class="card-actions">
                                    <a
                                        class="button button-outline button-small"
                                        href="unit-form.php?mode=edit&id=<?= (int) $unit['id_kontrakan'] ?>"
                                    >
                                        Ubah informasi
                                    </a>
                                    <form method="post" action="unit-action.php" class="unit-status-form">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="action" value="unit_status">
                                        <input type="hidden" name="unit_id" value="<?= (int) $unit['id_kontrakan'] ?>">
                                        <?php if (($unit['status_unit'] ?? '') === 'disewa'): ?>
                                            <span class="form-help">Status disewa mengikuti kontrak aktif.</span>
                                        <?php else: ?>
                                            <label class="visually-hidden" for="unit-status-<?= (int) $unit['id_kontrakan'] ?>">Status unit</label>
                                            <select id="unit-status-<?= (int) $unit['id_kontrakan'] ?>" name="status_unit">
                                                <option value="tersedia" <?= $unit['status_unit'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                                <option value="perbaikan" <?= $unit['status_unit'] === 'perbaikan' ? 'selected' : '' ?>>Perbaikan</option>
                                            </select>
                                            <button class="button button-outline button-small" type="submit">Simpan status</button>
                                        <?php endif; ?>
                                    </form>
                                    <?php if (($unit['status_unit'] ?? '') !== 'disewa'): ?>
                                        <form
                                            method="post"
                                            action="hapus-unit.php"
                                            onsubmit="return confirm('Hapus unit ini? Unit yang memiliki pengajuan atau riwayat kontrak tidak dapat dihapus.');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="action" value="unit_delete">
                                            <input type="hidden" name="unit_id" value="<?= (int) $unit['id_kontrakan'] ?>">
                                            <button class="button button-quiet button-small" type="submit">Hapus unit</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="prototype-note"><strong>Catatan:</strong> Data unit tersimpan di database dan unit berstatus tersedia dapat dilihat serta diajukan oleh penyewa.</div>
