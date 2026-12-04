<?php

class HomeController
{
    public function show(): void
    {
        $dashboardByRole = [
            'pemilik' => 'pemilik/dashboard.php',
            'penyewa' => 'penyewa/dashboard.php',
        ];
        $role = $_SESSION['user']['role'] ?? '';
        $userName = (string) ($_SESSION['user']['nama'] ?? '');
        $dashboardUrl = $dashboardByRole[$role] ?? null;
        $e = static function ($value): string {
            return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
        };

        require __DIR__ . '/../views/home.php';
    }
}
