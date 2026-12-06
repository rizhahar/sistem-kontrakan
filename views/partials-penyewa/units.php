<?php
/** @var array<string, mixed> $tenantData Data unit penyewa dari controller. */
/** @var callable $statusClass Formatter status dari template induk. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
/** @var bool $hasActiveContract Penanda kontrak aktif milik penyewa. */
?>
                <div class="section-toolbar">
                    <div>
                        <h2>Unit di kontrakan ini</h2>
                        <p><?= count($tenantData['units']) ?> unit dikelola oleh pemilik.</p>
                    </div>
                </div>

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
