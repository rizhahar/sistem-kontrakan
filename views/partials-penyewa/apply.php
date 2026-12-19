<?php
// [PEMWEB] Form pengajuan sewa memilih unit tersedia dan mengirim rencana masa sewa.
/** @var bool $hasActiveContract Penanda penyewa sudah memiliki kontrak aktif. */
/** @var array<string, mixed> $tenantData Data unit tersedia dari controller. */
/** @var string $csrfToken Token keamanan formulir. */
/** @var array<string, mixed> $formValues Nilai formulir yang dipertahankan setelah validasi. */
/** @var callable $e Fungsi escape dari template induk. */
/** @var callable $money Formatter nominal dari template induk. */
?>
                <section class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Form pengajuan sewa</h2>
                            <p>Pilih unit dan isi rencana masa sewa. Pemilik akan meninjau pengajuanmu.</p>
                        </div>
                    </div>

                    <?php if ($hasActiveContract): ?>
                        <div class="alert alert-error">Kamu masih memiliki kontrak aktif. Pengajuan baru bisa dibuat setelah kontrak tersebut selesai.</div>
                    <?php elseif (!$tenantData['available_units']): ?>
                        <div class="empty-state">
                            <span>⌂</span>
                            <strong>Belum ada unit yang tersedia</strong>
                            <p>Pengajuan bisa dibuat ketika pemilik menyediakan unit kontrakan.</p>
                        </div>
                    <?php else: ?>
                        <form class="application-form" method="post" action="pengajuan-action.php">
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            <input type="hidden" name="action" value="create_application">
                            <input type="hidden" name="jenis_pengajuan" value="sewa baru">

                            <div class="application-fields">
                                <div class="form-field form-field-wide">
                                    <label for="id_kontrakan">Unit kontrakan</label>
                                    <select id="id_kontrakan" name="id_kontrakan" required>
                                        <option value="">Pilih unit</option>
                                        <?php foreach ($tenantData['available_units'] as $unit): ?>
                                            <option value="<?= (int) $unit['id_kontrakan'] ?>" <?= $formValues['unit_id'] == $unit['id_kontrakan'] ? 'selected' : '' ?>>
                                                <?= $e($unit['nama_unit']) ?> — <?= $money($unit['harga_sewa']) ?> / bulan
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-field">
                                    <label for="tanggal_mulai">Rencana mulai sewa</label>
                                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" min="<?= date('Y-m-d') ?>" value="<?= $e($formValues['start_date']) ?>" required>
                                </div>
                                <div class="form-field">
                                    <label for="durasi">Durasi sewa</label>
                                    <div class="input-with-suffix">
                                        <input id="durasi" type="number" name="durasi" min="1" max="60" value="<?= $e($formValues['duration']) ?>" required>
                                        <span>bulan</span>
                                    </div>
                                </div>
                            </div>
                            <p class="form-help">Pengajuan belum menjadi kontrak sampai disetujui pemilik.</p>
                            <button class="button button-primary" type="submit">Kirim pengajuan</button>
                        </form>
                    <?php endif; ?>
                </section>
