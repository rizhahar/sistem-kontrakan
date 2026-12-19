<?php
// [PEMWEB] Portal unit menampilkan informasi, galeri blok, dan jalur pengajuan unit tersedia.
/** @var array<string, mixed> $tenantData Data unit penyewa dari controller. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var bool $hasActiveContract Penanda kontrak aktif milik penyewa. */
/** @var array<string, mixed> $unitFilter Filter pencarian dari controller. */
?>
                <div class="section-toolbar">
                    <div>
                        <h2>Unit di kontrakan ini</h2>
                        <p><?= count($tenantData['units']) ?> unit dikelola oleh pemilik.</p>
                    </div>
                </div>

                <!-- [PEMWEB][DAA] Form GET mengirim kriteria unit ke controller untuk difilter dan diurutkan. -->
                <form class="filter-bar" method="get" action="">
                    <input type="hidden" name="tab" value="units">
                    <div class="filter-field filter-keyword">
                        <label for="tenant-keyword">Cari unit</label>
                        <input id="tenant-keyword" type="search" name="keyword" placeholder="Nama, alamat, atau fasilitas" value="<?= $e($unitFilter['keyword']) ?>">
                    </div>
                    <div class="filter-field">
                        <label for="tenant-status">Status</label>
                        <select id="tenant-status" name="status">
                            <option value="">Semua status</option>
                            <?php foreach (['tersedia' => 'Tersedia', 'disewa' => 'Disewa', 'perbaikan' => 'Perbaikan'] as $value => $label): ?>
                                <option value="<?= $e($value) ?>" <?= $unitFilter['status'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-field">
                        <label for="tenant-min">Harga min</label>
                        <input id="tenant-min" type="number" min="0" step="10000" name="harga_min" placeholder="0" value="<?= $e($unitFilter['harga_min'] ?? '') ?>">
                    </div>
                    <div class="filter-field">
                        <label for="tenant-max">Harga maks</label>
                        <input id="tenant-max" type="number" min="0" step="10000" name="harga_max" placeholder="Tanpa batas" value="<?= $e($unitFilter['harga_max'] ?? '') ?>">
                    </div>
                    <div class="filter-field">
                        <label for="tenant-urutan">Urutkan</label>
                        <select id="tenant-urutan" name="urutan">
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
                <p class="filter-result">Menampilkan <?= count($tenantData['units']) ?> unit<?= $unitFilter['keyword'] !== '' ? ' untuk "' . $e($unitFilter['keyword']) . '"' : '' ?>.</p>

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

                <?php if (!$tenantData['units']): ?>
                    <section class="panel empty-state">
                        <span>⌂</span>
                        <strong>Informasi unit belum tersedia</strong>
                        <p>Daftar unit akan tampil setelah pemilik mengisinya.</p>
                    </section>
                <?php else: ?>
                    <div class="unit-grid">
                        <?php foreach ($tenantData['units'] as $unit): ?>
                            <article class="unit-card">
                                <div class="unit-cover">
                                    <span class="cover-house">⌂</span>
                                    <span class="status <?= $statusClass($unit['status_unit']) ?>"><?= $e($unit['status_unit']) ?></span>
                                </div>
                                <div class="unit-card-body">
                                    <h3><?= $e($unit['nama_unit']) ?></h3>
                                    <p class="unit-address">⌖ <?= $e($unit['alamat']) ?></p>
                                    <strong class="unit-price"><?= $money($unit['harga_sewa']) ?><small> / bulan</small></strong>
                                    <p class="unit-description"><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></p>
                                    <div class="facility-text">
                                        <span>Fasilitas</span>
                                        <p><?= $e($unit['fasilitas'] ?: 'Informasi fasilitas belum tersedia.') ?></p>
                                    </div>
                                    <details class="unit-details">
                                        <summary>Lihat detail unit</summary>
                                        <dl>
                                            <div><dt>Deskripsi</dt><dd><?= $e($unit['deskrip'] ?: 'Deskripsi unit belum diisi.') ?></dd></div>
                                            <div><dt>Fasilitas</dt><dd><?= $e($unit['fasilitas'] ?: 'Informasi fasilitas belum tersedia.') ?></dd></div>
                                        </dl>
                                    </details>
                                    <?php if ($unit['status_unit'] === 'tersedia' && !$hasActiveContract): ?>
                                        <a class="button button-primary button-full" href="?tab=apply&unit_id=<?= (int) $unit['id_kontrakan'] ?>">Ajukan sewa</a>
                                    <?php elseif ($unit['status_unit'] === 'tersedia'): ?>
                                        <button class="button button-outline button-full" type="button" disabled>Kontrak aktif sudah ada</button>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
