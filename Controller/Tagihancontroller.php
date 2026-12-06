<?php

require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/Alokasi_pembayaran.php';
require_once __DIR__ . '/../Trait/AuthTrait.php';

class Tagihancontroller
{
    use AuthTrait;

    private Tagihan $tagihan;
    private Sewa $sewa;
    private Kontrakan $kontrakan;
    private AlokasiPembayaran $alokasi;

    public function __construct()
    {
        $this->startSession();
        $this->tagihan   = new Tagihan;
        $this->sewa      = new Sewa;
        $this->kontrakan = new Kontrakan;
        $this->alokasi   = new AlokasiPembayaran;
    }

    //pemilik: daftar semua tagihan
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        return array_map(
            [$this, 'hitungSisa'],
            $this->tagihan->getAllForPemilik()
        );
    }

    //penyewa: daftar tagihan miliknya
    public function milikSaya(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        return array_map(
            [$this, 'hitungSisa'],
            $this->tagihan->getByPenyewa((int) $_SESSION['id_user'])
        );
    }

    //detail 1 tagihan (pemilik, atau penyewa yang memiliki tagihan itu)
    public function detail(int $idTagihan): array|false
    {
        if (!$this->isLogin()) {
            return false;
        }

        $data = $this->tagihan->getDetailTagihan($idTagihan);
        if (!$data) {
            return false;
        }

        $boleh = $this->hasRole('pemilik')
              || ($this->hasRole('penyewa')
                  && (int) $data['id_user_penyewa'] === (int) $_SESSION['id_user']);

        return $boleh ? $this->hitungSisa($data) : false;
    }

    //pemilik: membuat tagihan baru untuk kontrak aktif (misal tagihan bulan berikutnya)
    public function buat(int $idKontrakSewa, array $data): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $kontrak = $this->sewa->getById($idKontrakSewa);
        if (!$kontrak) {
            return ['status' => false, 'pesan' => 'Kontrak tidak ditemukan'];
        }

        $unit = $this->kontrakan->getById((int) $kontrak['id_kontrakan']);
        if (!$unit || (int) $unit['id_user_pemilik'] !== (int) $_SESSION['id_user']) {
            return ['status' => false, 'pesan' => 'Kontrak tidak ditemukan'];
        }

        if ($kontrak['status_kontrak'] !== 'aktif') {
            return ['status' => false, 'pesan' => 'Kontrak tidak aktif'];
        }

        $mulai      = trim($data['periode_mulai'] ?? '');
        $akhir      = trim($data['periode_akhir'] ?? '');
        $jatuhTempo = trim($data['tanggal_jatuh_tempo'] ?? '');

        foreach ([$mulai, $akhir, $jatuhTempo] as $tgl) {
            if (!$this->tanggalValid($tgl)) {
                return ['status' => false, 'pesan' => 'Format tanggal tidak valid'];
            }
        }

        if ($akhir <= $mulai) {
            return ['status' => false, 'pesan' => 'Periode akhir harus setelah periode mulai'];
        }

        if ($mulai < $kontrak['tanggal_mulai'] || $akhir > $kontrak['tanggal_berakhir']) {
            return ['status' => false, 'pesan' => 'Periode tagihan di luar masa kontrak'];
        }

        // nominal default = harga sewa kontrak
        $total = isset($data['total_tagihan']) && $data['total_tagihan'] !== ''
            ? (float) $data['total_tagihan']
            : (float) $kontrak['harga_sewa'];

        if ($total <= 0) {
            return ['status' => false, 'pesan' => 'Total tagihan tidak valid'];
        }

        // cegah periode tumpang tindih (misal kontrak lunas_awal sudah menagih seluruh durasi)
        foreach ($this->tagihan->getAllForPemilik() as $t) {
            if ((int) $t['id_kontrak_sewa'] !== $idKontrakSewa) {
                continue;
            }
            if ($mulai < $t['periode_akhir'] && $akhir > $t['periode_mulai']) {
                return ['status' => false, 'pesan' => 'Periode ini sudah memiliki tagihan'];
            }
        }

        $ok = $this->tagihan->buatTagihan([
            'id_kontrak_sewa'     => $idKontrakSewa,
            'periode_mulai'       => $mulai,
            'periode_akhir'       => $akhir,
            'tanggal_jatuh_tempo' => $jatuhTempo,
            'total_tagihan'       => $total,
        ]);

        return $ok
            ? ['status' => true,  'pesan' => 'Tagihan berhasil dibuat']
            : ['status' => false, 'pesan' => 'Gagal membuat tagihan'];
    }

    //helper: hitung total terbayar & sisa dari tabel alokasi (hanya transaksi 'terima')
    private function hitungSisa(array $tagihan): array
    {
        $terbayar = $this->alokasi->getTotalTerbayarTagihan((int) $tagihan['id_tagihan']);

        $tagihan['total_terbayar'] = $terbayar;
        $tagihan['sisa_tagihan']   = max(0, (float) $tagihan['total_tagihan'] - $terbayar);

        return $tagihan;
    }

    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
}