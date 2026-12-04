<?php

require_once __DIR__ . '/../Model/Notifikasi.php';
require_once __DIR__ . '/../Model/AuthTrait.php';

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
}
