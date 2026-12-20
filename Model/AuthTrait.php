<?php

/** [PBO][PEMWEB] Perilaku session dan pemeriksaan identitas/role yang dipakai ulang controller. */
trait AuthTrait
{
    // Pastikan session siap sebelum controller membaca identitas pengguna.
    protected function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // [PEMWEB] Ganti ID session setelah autentikasi untuk mencegah session fixation.
    protected function createSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = $user;
    }

    protected function isLogin(): bool
    {
        return (int) ($_SESSION['user']['id_user'] ?? 0) > 0;
    }

    protected function hasRole(string $role): bool
    {
        return $this->isLogin() && ($_SESSION['user']['role'] ?? '') === $role;
    }

    protected function currentUserId(): int
    {
        return (int) ($_SESSION['user']['id_user'] ?? 0);
    }

    protected function getUserSession(): array
    {
        return $_SESSION['user'] ?? [];
    }

    protected function destroySession(): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return true;
        }

        $_SESSION = [];
        session_destroy();
        return true;
    }
}
