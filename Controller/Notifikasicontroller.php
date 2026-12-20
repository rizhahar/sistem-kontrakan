<?php

require_once __DIR__ . '/../Model/Notifikasi.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Menyajikan dan memperbarui notifikasi milik akun berdasarkan session dan role. */
class Notifikasicontroller
{
    use AuthTrait;

    private Notifikasi $notifikasi;

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        $this->notifikasi = new Notifikasi($pdo);
    }

    // Hanya ambil notifikasi milik akun yang sedang login.
    // [PEMWEB] Kirim identitas session dan role ke model agar hasil tetap terikat ke penerima.
    public function index(): array
    {
        if (!$this->isLogin()) {
            return [];
        }

        $user = $this->getUserSession();
        return $this->notifikasi->getForUser(
            $this->currentUserId(),
            (string) ($user['role'] ?? '')
        );
    }

    // Tandai baca hanya untuk notifikasi milik role dan akun yang sedang login.
    public function tandaiDibaca(int $idNotifikasi): array
    {
        if (!$this->isLogin()) {
            return ['status' => false, 'pesan' => 'Akses ditolak.'];
        }

        $role = (string) ($this->getUserSession()['role'] ?? '');
        $berhasil = $this->notifikasi->tandaiDibaca(
            $idNotifikasi,
            $this->currentUserId(),
            $role
        );

        return $berhasil
            ? ['status' => true, 'pesan' => 'Notifikasi ditandai sudah dibaca.']
            : ['status' => false, 'pesan' => 'Notifikasi tidak ditemukan atau tidak dapat diperbarui.'];
    }
}
