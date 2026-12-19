<?php

require_once __DIR__ . '/../Model/Alokasi_pembayaran.php';
require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/Transaksi.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

/** [PEMWEB] Mengatur riwayat alokasi pembayaran serta pemeriksaan akses tagihan/transaksi. */
class Alokasipembayarancontroller
{
    use AuthTrait;

    private AlokasiPembayaran $alokasi;
    private Tagihan $tagihan;
    private Transaksi $transaksi;

    public function __construct()
    {
        $this->startSession();
        $this->alokasi   = new AlokasiPembayaran;
        $this->tagihan   = new Tagihan;
        $this->transaksi = new Transaksi;
    }

    // riwayat pembayaran 1 tagihan (pemilik, atau penyewa yang memiliki tagihan itu)
    // [PEMWEB] Batasi riwayat dan total pembayaran pada tagihan yang boleh dilihat akun.
    public function riwayatTagihan(int $idTagihan): array
    {
        if (!$this->isLogin()) {
            return [];
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan) {
            return [];
        }

        $idUser = (int) $_SESSION['id_user'];
        $boleh  = $this->hasRole('pemilik') || ($this->hasRole('penyewa') && (int) $tagihan['id_user_penyewa'] === $idUser);

        if (!$boleh) {
            return [];
        }

        // dihitung dari tabel alokasi, bukan dari kolom jumlah_terbayar
        $terbayar = $this->alokasi->getTotalTerbayarTagihan($idTagihan);
        $tagihan['sisa_tagihan'] = max(0, (float) $tagihan['total_tagihan'] - $terbayar);

        return [
            'tagihan'        => $tagihan,
            'riwayat'        => $this->alokasi->getByTagihan($idTagihan),
            'total_terbayar' => $terbayar,
        ];
    }

    // tagihan apa saja yang dibayar oleh 1 transaksi
    // [PEMWEB] Tampilkan alokasi transaksi hanya kepada penyewa atau pemilik terkait.
    public function detailTransaksi(int $idTransaksi): array
    {
        if (!$this->isLogin()) {
            return [];
        }

        $tr = $this->transaksi->getById($idTransaksi);
        if (!$tr) {
            return [];
        }

        $idUser = (int) $_SESSION['id_user'];
        $boleh  = ($this->hasRole('pemilik') && (int) $tr['id_user_pemilik'] === $idUser) || ($this->hasRole('penyewa') && (int) $tr['id_user_penyewa'] === $idUser);

        if (!$boleh) {
            return [];
        }

        return [
            'transaksi' => $tr,
            'alokasi'   => $this->alokasi->getByTransaksi($idTransaksi),
        ];
    }

    // dipanggil sebelum penyewa membayar: boleh bayar jika belum ada transaksi pending
    public function bolehBayar(int $idTagihan): bool
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return false;
        }

        $tagihan = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$tagihan || (int) $tagihan['id_user_penyewa'] !== (int) $_SESSION['id_user']) {
            return false;
        }

        return !$this->alokasi->adaTransaksiPendingUntukTagihan($idTagihan);
    }
}