<?php

require_once __DIR__ . '/../Model/Tagihan.php';
require_once __DIR__ . '/../Model/Sewa.php';
require_once __DIR__ . '/../Model/Kontrakan.php';
require_once __DIR__ . '/../Model/Alokasi_pembayaran.php';
// Gunakan trait bersama untuk membaca sesi login dan role dari struktur aplikasi aktif.
require_once __DIR__ . '/../Model/AuthTrait.php';

/** [PEMWEB] Mengatur tagihan, hak akses berdasarkan kontrak, dan ringkasan sisa pembayaran. */
class Tagihancontroller
{
    use AuthTrait;

    private Tagihan $tagihan;
    private Sewa $sewa;
    private Kontrakan $kontrakan;
    private AlokasiPembayaran $alokasi;

    public function __construct(?PDO $pdo = null)
    {
        $this->startSession();
        // Gunakan koneksi yang sama dengan dashboard agar semua model membaca database yang sama.
        $this->tagihan   = new Tagihan($pdo);
        $this->sewa      = new Sewa($pdo);
        $this->kontrakan = new Kontrakan($pdo);
        $this->alokasi   = new AlokasiPembayaran($pdo);
    }

    //pemilik: daftar semua tagihan
    public function index(): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return [];
        }

        // Perbarui status lewat jatuh tempo sebelum daftar tagihan ditampilkan.
        $this->tagihan->tandaiLewatJatuhTempo();

        // Ambil tagihan yang hanya terkait unit milik pemilik yang sedang login.
        return array_map(
            [$this, 'hitungSisa'],
            $this->tagihan->getByPemilik($this->currentUserId())
        );
    }

    //penyewa: daftar tagihan miliknya
    public function milikSaya(): array
    {
        if (!$this->isLogin() || !$this->hasRole('penyewa')) {
            return [];
        }

        // Perbarui status lewat jatuh tempo sebelum daftar tagihan ditampilkan.
        $this->tagihan->tandaiLewatJatuhTempo();

        // currentUserId() mengikuti struktur session aktif, bukan key session lama.
        return array_map(
            [$this, 'hitungSisa'],
            $this->tagihan->getByPenyewa($this->currentUserId())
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

        // Izinkan akses hanya kepada pemilik unit atau penyewa yang tercatat pada tagihan.
        $boleh = ($this->hasRole('pemilik')
                  && (int) $data['id_user_pemilik'] === $this->currentUserId())
              || ($this->hasRole('penyewa')
                  && (int) $data['id_user_penyewa'] === $this->currentUserId());

        return $boleh ? $this->hitungSisa($data) : false;
    }

    //pemilik: membuat tagihan baru untuk kontrak aktif (misal tagihan bulan berikutnya)
    // [PEMWEB] Pastikan kontrak milik pemilik, tanggal berada dalam masa sewa, dan periode tidak tumpang tindih.
    public function buat(int $idKontrakSewa, array $data): array
    {
        if (!$this->isLogin() || !$this->hasRole('pemilik')) {
            return ['status' => false, 'pesan' => 'Akses ditolak'];
        }

        $kontrak = $this->sewa->getById($idKontrakSewa);
        if (!$kontrak) {
            return ['status' => false, 'pesan' => 'Kontrak tidak ditemukan'];
        }

        // Pastikan kontrak dan unit memang dimiliki pemilik yang sedang login.
        $unit = $this->kontrakan->getById((int) $kontrak['id_kontrakan']);
        if (!$unit || (int) $unit['id_user_pemilik'] !== $this->currentUserId()) {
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

        // Periksa tagihan pemilik ini agar periode yang sama tidak ditagih dua kali.
        foreach ($this->tagihan->getByPemilik($this->currentUserId()) as $t) {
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
        $idTagihan = (int) $tagihan['id_tagihan'];
        // Gunakan agregat dari query daftar; detail tunggal menghitung nilainya langsung dari model alokasi.
        $terbayar = array_key_exists('total_terbayar', $tagihan)
            ? (float) $tagihan['total_terbayar']
            : $this->alokasi->getTotalTerbayarTagihan($idTagihan);
        $adaPending = array_key_exists('ada_pending', $tagihan)
            ? (bool) $tagihan['ada_pending']
            : $this->alokasi->adaTransaksiPendingUntukTagihan($idTagihan);

        $tagihan['total_terbayar'] = $terbayar;
        $tagihan['sisa_tagihan'] = max(0, (float) $tagihan['total_tagihan'] - $terbayar);
        $tagihan['ada_pending'] = $adaPending;

        return $tagihan;
    }

    private function tanggalValid(string $tanggal): bool
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        return $d && $d->format('Y-m-d') === $tanggal;
    }
}