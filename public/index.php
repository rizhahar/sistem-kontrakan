<?php

// [PEMWEB] Router HTTP utama: pilih halaman dari GET `page`, lalu tampilkan responsnya.
// [PEMWEB] Mulai session agar halaman autentikasi dapat membaca status login.
session_start();

$page = (string) ($_GET['page'] ?? 'home');

// [PEMWEB][PBO] Setiap rute menyerahkan pengambilan data dan tampilan ke controller terkait.
switch ($page) {
    case 'home':
        require_once __DIR__ . '/../Controller/HomeController.php';
        (new HomeController())->show();
        break;

    // Halaman login dan registrasi memakai satu controller halaman autentikasi.
    case 'login':
    case 'registrasi':
        require_once __DIR__ . '/../Controller/AuthPageController.php';
        (new AuthPageController())->show($page);
        break;

    // GET `page` yang tidak terdaftar tidak diarahkan ke file lain.
    default:
        http_response_code(404);
        exit('Halaman tidak ditemukan.');
}
