<?php
date_default_timezone_set('Asia/Jakarta');

// ================= TRAITS =================

// Praktikum langkah 6-8
trait MencatatAktivitas {
    private array $riwayatAktivitas = [];

    public function catatAktivitas(string $aktivitas): void {
        $this->riwayatAktivitas[] = ['waktu' => date('d-m-Y H:i:s'), 'keterangan' => $aktivitas];
    }

    public function tampilkanRiwayatAktivitas(): void {
        if (!$this->riwayatAktivitas) {
            echo '<p>Belum ada aktivitas.</p>';
            return;
        }
        echo '<ul>';
        foreach ($this->riwayatAktivitas as $a) {
            echo '<li>[' . htmlspecialchars($a['waktu']) . '] ' . htmlspecialchars($a['keterangan']) . '</li>';
        }
        echo '</ul>';
    }

    public function ringkasan(): string {
        return count($this->riwayatAktivitas) . ' aktivitas';
    }
}

// Tugas pengembangan 5.3
trait MencatatWaktu {
    private string $waktuDibuat = '-';
    private string $waktuDiperbarui = '-';

    public function tandaiDibuat(): void { $this->waktuDibuat = date('d-m-Y H:i:s'); }
    public function tandaiDiperbarui(): void { $this->waktuDiperbarui = date('d-m-Y H:i:s'); }
    public function dibuatPada(): string { return $this->waktuDibuat; }
    public function diperbaruiPada(): string { return $this->waktuDiperbarui; }

    // Sengaja bernama sama dengan method di MencatatAktivitas (latihan konflik)
    public function ringkasan(): string {
        return 'Diperbarui: ' . $this->waktuDiperbarui;
    }
}

// Latihan 15
trait MemilikiKode {
    public function buatKodeKoleksi(string $awalan, int $nomor): string {
        return sprintf('%s-%03d', $awalan, $nomor);
    }
}

// ================= INTERFACE & CLASS =================

interface DapatDipinjam {
    public function pinjam(string $username): bool;
    public function kembalikan(): bool;
    public function sedangDipinjam(): bool;
}

abstract class KoleksiPerpustakaan {
    protected string $kode = '';

    public function __construct(protected int $id, protected string $judul, protected int $tahun) {}

    // Disediakan oleh Trait di class turunan
    abstract public function catatAktivitas(string $aktivitas): void;
    abstract public function tandaiDiperbarui(): void;

    abstract public function jenis(): string;
    abstract public function keterangan(): string;   // penulis (Buku) / edisi (Majalah)

    public function getId(): int { return $this->id; }
    public function getKode(): string { return $this->kode; }
    public function getJudul(): string { return $this->judul; }
    public function getTahun(): int { return $this->tahun; }

    public function tampilkanInformasi(): void {
        $this->catatAktivitas("Informasi {$this->jenis()} \"{$this->judul}\" ditampilkan");
    }

    public function ubah(string $judul, int $tahun, string $keterangan): void {
        $this->judul = $judul;
        $this->tahun = $tahun;
        $this->setKeterangan($keterangan);
        $this->tandaiDiperbarui();
        $this->catatAktivitas("Data {$this->jenis()} diperbarui");
    }

    abstract protected function setKeterangan(string $nilai): void;
}

class Buku extends KoleksiPerpustakaan implements DapatDipinjam {
    use MencatatAktivitas, MencatatWaktu, MemilikiKode {
        MencatatAktivitas::ringkasan insteadof MencatatWaktu;
        MencatatWaktu::ringkasan as ringkasanWaktu;
    }

    private string $penulis = '';
    private ?string $peminjam = null;

    // Milik class, bukan milik tiap objek
    public static int $jumlahDibuat = 0;

    public static function getJumlahDibuat(): int { return self::$jumlahDibuat; }
    public static function judulValid(string $judul): bool { return trim($judul) !== ''; }

    public function __construct(int $id, string $judul, int $tahun, string $penulis) {
        parent::__construct($id, $judul, $tahun);
        $this->penulis = $penulis;
        $this->kode = $this->buatKodeKoleksi('BK', $id);
        self::$jumlahDibuat++;
    }

    public function jenis(): string { return 'Buku'; }
    public function keterangan(): string { return $this->penulis; }
    protected function setKeterangan(string $nilai): void { $this->penulis = $nilai; }

    public function sedangDipinjam(): bool { return $this->peminjam !== null; }
    public function getPeminjam(): ?string { return $this->peminjam; }

    public function pinjam(string $username): bool {
        if ($this->sedangDipinjam()) return false;
        $this->peminjam = $username;
        $this->catatAktivitas("Buku dipinjam oleh {$username}");
        return true;
    }

    public function kembalikan(): bool {
        if (!$this->sedangDipinjam()) return false;
        $this->catatAktivitas("Buku dikembalikan oleh {$this->peminjam}");
        $this->peminjam = null;
        return true;
    }

    public function toArray(): array {
        return [
            'jenis' => 'Buku', 'judul' => $this->judul, 'tahun' => $this->tahun, 'keterangan' => $this->penulis,
            'peminjam' => $this->peminjam, 'dibuat' => $this->waktuDibuat,
            'diperbarui' => $this->waktuDiperbarui, 'riwayat' => $this->riwayatAktivitas,
        ];
    }

    public function muatData(array $d): void {
        $this->peminjam = $d['peminjam'] ?? null;
        $this->waktuDibuat = $d['dibuat'];
        $this->waktuDiperbarui = $d['diperbarui'];
        $this->riwayatAktivitas = $d['riwayat'];
    }
}

class Majalah extends KoleksiPerpustakaan {
    use MencatatAktivitas, MencatatWaktu, MemilikiKode {
        MencatatAktivitas::ringkasan insteadof MencatatWaktu;
        MencatatWaktu::ringkasan as ringkasanWaktu;
    }

    private string $edisi = '';

    public function __construct(int $id, string $judul, int $tahun, string $edisi) {
        parent::__construct($id, $judul, $tahun);
        $this->edisi = $edisi;
        $this->kode = $this->buatKodeKoleksi('MJ', $id);
    }

    public function jenis(): string { return 'Majalah'; }
    public function keterangan(): string { return $this->edisi; }
    protected function setKeterangan(string $nilai): void { $this->edisi = $nilai; }

    public function toArray(): array {
        return [
            'jenis' => 'Majalah', 'judul' => $this->judul, 'tahun' => $this->tahun, 'keterangan' => $this->edisi,
            'dibuat' => $this->waktuDibuat, 'diperbarui' => $this->waktuDiperbarui,
            'riwayat' => $this->riwayatAktivitas,
        ];
    }

    public function muatData(array $d): void {
        $this->waktuDibuat = $d['dibuat'];
        $this->waktuDiperbarui = $d['diperbarui'];
        $this->riwayatAktivitas = $d['riwayat'];
    }
}

// ================= PENYIMPANAN =================

class Storage {
    const HEAD = "<?php exit; ?>\n";

    public static function baca(string $file): ?array {
        if (!is_file($file)) return null;
        $raw = file_get_contents($file);
        if (strpos($raw, self::HEAD) === 0) $raw = substr($raw, strlen(self::HEAD));
        $d = json_decode($raw, true);
        return is_array($d) ? $d : null;
    }

    public static function tulis(string $file, array $arr): bool {
        $json = json_encode($arr, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return @file_put_contents($file, self::HEAD . $json, LOCK_EX) !== false;
    }
}

class Perpustakaan {
    private array $koleksi = [];
    private int $nomor = 0;
    private string $file;

    public function __construct() {
        $this->file = __DIR__ . '/koleksi.json.php';
        $data = Storage::baca($this->file);

        if ($data === null) {   // data contoh saat pertama dijalankan
            $this->tambah('Buku', 'Laskar Pelangi', 2005, 'Andrea Hirata');
            $this->tambah('Buku', 'Bumi', 2014, 'Tere Liye');
            $this->tambah('Buku', 'Negeri 5 Menara', 2009, 'Ahmad Fuadi');
            $this->tambah('Buku', 'Perahu Kertas', 2009, 'Dee Lestari');
            $this->tambah('Buku', 'Bumi Manusia', 1980, 'Pramoedya Ananta Toer');
            $this->tambah('Majalah', 'Bobo', 2024, 'Edisi 12');
            $this->tambah('Majalah', 'Tempo', 2026, 'Edisi 40');
            $this->tambah('Majalah', 'National Geographic Indonesia', 2025, 'Edisi 8');
            return;
        }

        $this->nomor = $data['nomor'];
        foreach ($data['koleksi'] as $id => $d) {
            $item = $this->buat($d['jenis'], (int)$id, $d['judul'], $d['tahun'], $d['keterangan']);
            $item->muatData($d);
            $this->koleksi[$id] = $item;
        }
    }

    private function buat(string $jenis, int $id, string $judul, int $tahun, string $ket): Buku|Majalah {
        return $jenis === 'Majalah' ? new Majalah($id, $judul, $tahun, $ket) : new Buku($id, $judul, $tahun, $ket);
    }

    public function tambah(string $jenis, string $judul, int $tahun, string $ket): void {
        $id = ++$this->nomor;
        $item = $this->buat($jenis, $id, $judul, $tahun, $ket);
        $item->tandaiDibuat();
        $item->catatAktivitas("{$item->jenis()} ditambahkan");
        $this->koleksi[$id] = $item;
        $this->simpan();
    }

    public function simpan(): void {
        Storage::tulis($this->file, ['nomor' => $this->nomor, 'koleksi' => array_map(fn($k) => $k->toArray(), $this->koleksi)]);
    }

    public function semua(): array { return $this->koleksi; }
    public function ambil(int $id): Buku|Majalah|null { return $this->koleksi[$id] ?? null; }

    public function hapus(int $id): void {
        unset($this->koleksi[$id]);
        $this->simpan();
    }
}

class Auth {
    private array $users;
    private string $file;

    public function __construct() {
        $this->file = __DIR__ . '/anggota.json.php';
        $this->users = Storage::baca($this->file) ?? [];

        if (!$this->users) {
            $this->users = [
                'admin' => ['hash' => password_hash('admin123', PASSWORD_DEFAULT), 'role' => 'admin', 'nama' => 'Pustakawan'],
                'sinta' => ['hash' => password_hash('user123', PASSWORD_DEFAULT), 'role' => 'user', 'nama' => 'Sinta'],
            ];
            Storage::tulis($this->file, $this->users);
        }
    }

    public function register(string $nama, string $username, string $password, string $konfirmasi): ?string {
        $nama = trim($nama);
        $username = strtolower(trim($username));

        if ($nama === '' || mb_strlen($nama) > 40) return 'Nama wajib diisi (maksimal 40 karakter).';
        if (!preg_match('/^[a-z0-9._@-]{3,30}$/', $username)) return 'Username 3-30 karakter: huruf, angka, titik, underscore, @ atau minus.';
        if (strlen($password) < 6) return 'Password minimal 6 karakter.';
        if ($password !== $konfirmasi) return 'Konfirmasi password tidak sama.';
        if (isset($this->users[$username])) return 'Username sudah dipakai, coba yang lain.';

        $this->users[$username] = ['hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'user', 'nama' => $nama];
        if (!Storage::tulis($this->file, $this->users)) return 'Gagal menyimpan akun. Pastikan folder bisa ditulis.';
        return null;
    }

    public function login(string $username, string $password): bool {
        $username = strtolower(trim($username));
        $u = $this->users[$username] ?? null;
        if (!$u || !password_verify($password, $u['hash'])) return false;

        session_regenerate_id(true);
        $_SESSION['auth'] = ['username' => $username, 'role' => $u['role'], 'nama' => $u['nama']];
        return true;
    }
}

// ================= PROSES =================

session_name('perpustakaan');
session_start();
$auth = new Auth();

if (($_GET['aksi'] ?? '') === 'logout') {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: ?');
    exit;
}

$me = $_SESSION['auth'] ?? null;
$modeDaftar = ($_GET['halaman'] ?? '') === 'daftar';
$error = '';

if (!$me) {
    if (isset($_POST['login'])) {
        if ($auth->login($_POST['username'] ?? '', $_POST['password'] ?? '')) { header('Location: ?'); exit; }
        $error = 'Username atau password salah.';
    }
    if (isset($_POST['daftar'])) {
        $modeDaftar = true;
        $error = $auth->register($_POST['nama'] ?? '', $_POST['username'] ?? '', $_POST['password'] ?? '', $_POST['konfirmasi'] ?? '');
        if ($error === null) {
            $auth->login($_POST['username'], $_POST['password']);
            header('Location: ?');
            exit;
        }
    }
} else {
    $admin = $me['role'] === 'admin';
    $perpus = new Perpustakaan();

    function tolak(): void {
        http_response_code(403);
        exit('403 - Kamu tidak punya akses untuk aksi ini. <a href="?">Kembali</a>');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';
        $item = $perpus->ambil((int)($_POST['id'] ?? 0));

        if ($aksi === 'tambah' || $aksi === 'ubah') {
            if (!$admin) tolak();
            $judul = trim($_POST['judul'] ?? '');
            $ket = trim($_POST['keterangan'] ?? '');
            $tahun = (int)($_POST['tahun'] ?? 0);
            if (Buku::judulValid($judul) && $ket !== '' && $tahun >= 1900 && $tahun <= (int)date('Y')) {
                if ($aksi === 'tambah') $perpus->tambah($_POST['jenis'] ?? 'Buku', $judul, $tahun, $ket);
                elseif ($item) $item->ubah($judul, $tahun, $ket);
            }
        } elseif ($aksi === 'hapus') {
            if (!$admin) tolak();
            if ($item) $perpus->hapus($item->getId());
        } elseif ($aksi === 'lihat' && $item) {
            $item->tampilkanInformasi();
        } elseif ($aksi === 'pinjam' && $item instanceof DapatDipinjam) {
            if ($admin) tolak();
            $item->pinjam($me['username']);
        } elseif ($aksi === 'kembalikan' && $item instanceof DapatDipinjam) {
            if (!$admin && $item->getPeminjam() !== $me['username']) tolak();
            $item->kembalikan();
        }
        $perpus->simpan();
        header('Location: ?' . ($aksi === 'lihat' && $item ? 'detail=' . $item->getId() : ''));
        exit;
    }

    $data = $perpus->semua();
    $detail = $perpus->ambil((int)($_GET['detail'] ?? 0));
    $itemEdit = $admin ? $perpus->ambil((int)($_GET['edit'] ?? 0)) : null;
    $dipinjam = count(array_filter($data, fn($k) => $k instanceof DapatDipinjam && $k->sedangDipinjam()));
}

// Skenario pengujian materi pertemuan 10 bagian 4.4 (objek uji tidak disimpan ke file)
function ujiStatic(): array {
    $tampil = fn($v) => var_export($v, true);

    $valid = Buku::judulValid('OOP PHP');
    $kosong = Buku::judulValid(' ');

    $semula = Buku::$jumlahDibuat;
    Buku::$jumlahDibuat = 0;                 // mulai dari nol khusus untuk pengujian
    $a = new Buku(901, 'Uji A', 2020, 'Penulis A');
    $b = new Buku(902, 'Uji B', 2021, 'Penulis B');
    $lewatMethod = Buku::getJumlahDibuat();
    $lewatProperty = Buku::$jumlahDibuat;
    Buku::$jumlahDibuat = $semula;           // kembalikan nilai semula

    $a->pinjam('penguji');

    return [
        ['Validasi judul benar', 'Buku::judulValid("OOP PHP")', 'true', $tampil($valid), $valid === true],
        ['Validasi judul kosong', 'Buku::judulValid(" ")', 'false', $tampil($kosong), $kosong === false],
        ['Jumlah objek', 'Buat dua objek Buku.', 'Buku::getJumlahDibuat() menghasilkan 2', $tampil($lewatMethod), $lewatMethod === 2],
        ['Akses static property', 'Baca Buku::$jumlahDibuat.', 'Nilai jumlah objek yang dibuat', $tampil($lewatProperty), $lewatProperty === 2],
        ['State instance', 'Periksa status dua objek secara terpisah.', 'Status peminjaman masing-masing objek tidak saling mengubah',
            'A dipinjam: ' . $tampil($a->sedangDipinjam()) . ', B dipinjam: ' . $tampil($b->sedangDipinjam()),
            $a->sedangDipinjam() && !$b->sedangDipinjam()],
    ];
}

function e($s): string { return htmlspecialchars((string)$s); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MyLibrary - Perpustakaan</title>
<style>
* { box-sizing: border-box; }

:root {
    --primary: #a99ae5;
    --primary-dark: #8e7bd1;
    --soft: #ebe6ff;
    --danger: #eea5b8;
    --danger-dark: #e38ba4;
}

body {
    margin: 0;
    font-family: 'Segoe UI', Arial, sans-serif;
    background: #f8f7fc;
    color: #49445e;
}

/* Navbar */
.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 24px;
    background: white;
    border-bottom: 1px solid #eeeaf6;
    position: sticky;
    top: 0;
    z-index: 10;
}
.brand { font-weight: 700; color: #7965c9; font-size: 18px; }
.nav-right { display: flex; align-items: center; gap: 14px; }
.user-info { font-weight: 600; color: #625879; }
.badge {
    font-size: 11px;
    padding: 3px 10px;
    border-radius: 20px;
    margin-left: 6px;
    text-transform: uppercase;
    letter-spacing: .5px;
}
.badge.admin { background: #ffd9e3; color: #b5476a; }
.badge.user { background: #d9e5ff; color: #4a6bb5; }
.logout {
    text-decoration: none;
    background: var(--danger);
    color: white;
    padding: 8px 14px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 14px;
}
.logout:hover { background: var(--danger-dark); }

header {
    background: linear-gradient(135deg, #d9e5ff, #eadcff);
    color: #51466d;
    padding: 32px 20px;
    text-align: center;
}
header h1 { margin: 0 0 8px; font-size: 32px; }
header p { margin: 0; color: #6b6085; }

.container { max-width: 1120px; margin: 32px auto; padding: 20px; }

.stat {
    background: var(--soft);
    padding: 22px 25px;
    border-radius: 18px;
    margin-bottom: 24px;
    border: 1px solid #ddd4ff;
}
.stat p { margin: 0 0 8px; }
.stat h2 { margin: 0; color: #7965c9; }

.card {
    background: white;
    padding: 26px;
    border-radius: 20px;
    margin-bottom: 24px;
    box-shadow: 0 6px 24px rgba(105, 89, 145, .06);
    border: 1px solid #eeeaf6;
}
.card h2 { color: #655783; margin: 0 0 22px; }

.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

label { display: block; margin-bottom: 8px; font-weight: 600; color: #625879; }

input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ded8ef;
    border-radius: 11px;
    margin-bottom: 16px;
    font-family: inherit;
    color: #51466d;
    background: #fdfcff;
}
input:focus, textarea:focus {
    outline: none;
    border-color: #b4a4e9;
    box-shadow: 0 0 0 3px #f0ebff;
}

button {
    background: var(--primary);
    color: white;
    padding: 10px 16px;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-family: inherit;
    font-weight: 600;
}
button:hover { background: var(--primary-dark); }
button.full { width: 100%; padding: 12px; }
.hapus { background: var(--danger); }
.hapus:hover { background: var(--danger-dark); }

.kembali {
    background: #c9c3da;
    text-decoration: none;
    color: #51466d;
    padding: 10px 16px;
    border-radius: 10px;
    display: inline-block;
    margin-left: 5px;
    font-weight: 600;
}

/* Tabel */
.table-wrap { overflow-x: auto; border-radius: 12px; }
table { width: 100%; min-width: 950px; border-collapse: collapse; }
th, td {
    border-bottom: 1px solid #eeeaf5;
    padding: 14px 12px;
    text-align: left;
    vertical-align: middle;
    white-space: nowrap;
}
th { background: #f1edff; color: #655783; }
td.kolom-catatan {
    white-space: normal;
    min-width: 150px;
    max-width: 260px;
    overflow-wrap: anywhere;
}

.aksi { display: flex; align-items: center; gap: 8px; }
.aksi form { margin: 0; }
.aksi a { text-decoration: none; }

.catatan-bawah { color: #9791aa; font-size: 13px; text-align: center; padding-bottom: 10px; }

/* Halaman login / daftar */
.login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #d9e5ff, #eadcff);
    padding: 16px;
}
.login-box { width: 100%; max-width: 400px; text-align: center; margin: 0; }
.login-box h1 { margin: 0 0 6px; color: #655783; }
.login-box .sub { margin: 0 0 22px; color: #8a80a3; }
.login-box form { text-align: left; }
.alert {
    background: #ffe3ea;
    color: #b5476a;
    padding: 10px 14px;
    border-radius: 10px;
    margin-bottom: 16px;
    font-size: 14px;
}
.ganti { margin: 18px 0 0; font-size: 14px; }
.ganti a { color: #7965c9; font-weight: 600; text-decoration: none; }
.ganti a:hover { text-decoration: underline; }
.demo { margin: 10px 0 0; font-size: 12px; color: #9791aa; }

/* Dashboard admin */
.admin-hero {
    position: relative;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, #f3e8ff, #ffe6f0 55%, #e3efff);
    border: 1px solid #eadcf8;
    border-radius: 24px;
    padding: 28px 32px;
    margin-bottom: 20px;
    box-shadow: 0 8px 28px rgba(150, 120, 200, .12);
}
.admin-hero::before, .admin-hero::after {
    content: '';
    position: absolute;
    border-radius: 50%;
    background: rgba(255, 255, 255, .55);
}
.admin-hero::before { width: 120px; height: 120px; right: 70px; top: -50px; }
.admin-hero::after  { width: 70px; height: 70px; left: 45%; bottom: -30px; }
.hero-text { position: relative; z-index: 1; }
.hero-text h2 { margin: 0 0 6px; font-size: 26px; color: #6a55a8; }
.hero-text p { margin: 0; color: #8a7aa8; }
.hero-deco {
    position: relative;
    z-index: 1;
    font-size: 56px;
    animation: goyang 3s ease-in-out infinite;
}
@keyframes goyang {
    0%, 100% { transform: rotate(-8deg) translateY(0); }
    50% { transform: rotate(8deg) translateY(-6px); }
}

.admin-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.admin-card {
    border-radius: 20px;
    padding: 20px 22px;
    border: 1px solid rgba(255, 255, 255, .8);
    box-shadow: 0 6px 20px rgba(120, 100, 160, .08);
    transition: transform .2s, box-shadow .2s;
}
.admin-card:hover { transform: translateY(-4px); box-shadow: 0 12px 26px rgba(120, 100, 160, .16); }
.admin-card .icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 44px;
    height: 44px;
    border-radius: 14px;
    background: rgba(255, 255, 255, .75);
    font-size: 22px;
    margin-bottom: 12px;
}
.admin-card p { margin: 0 0 4px; font-size: 14px; font-weight: 600; color: #6b6085; }
.admin-card h3 { margin: 0; font-size: 34px; color: #4f4470; }
.admin-card h3.kecil { font-size: 22px; padding: 6px 0 5px; }
.c-lavender { background: #ece5ff; }
.c-pink { background: #ffe6ee; }
.c-blue { background: #e2eeff; }
.c-mint { background: #dcf6ec; }

@media (max-width: 650px) {
    .admin-hero { padding: 22px; }
    .hero-text h2 { font-size: 22px; }
    .hero-deco { font-size: 42px; }
    .grid { grid-template-columns: 1fr; }
    .container { padding: 12px; }
    .card { padding: 20px; }
    .navbar { padding: 10px 14px; }
}
</style>
</head>

<?php if (!$me): ?>
<body class="login-page">
<div class="login-box card">
    <h1>♡ MyLibrary ♡</h1>
    <p class="sub">Little corner for your favorite books ✿</p>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>

    <?php if ($modeDaftar): ?>
        <form method="POST" action="?halaman=daftar">
            <label>Nama</label>
            <input type="text" name="nama" value="<?= e($_POST['nama'] ?? '') ?>" required autofocus>
            <label>Username</label>
            <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" required>
            <label>Password</label>
            <input type="password" name="password" required placeholder="minimal 6 karakter">
            <label>Konfirmasi password</label>
            <input type="password" name="konfirmasi" required>
            <button name="daftar" class="full">Daftar</button>
        </form>
        <p class="ganti">Sudah punya akun? <a href="?">Masuk</a></p>
    <?php else: ?>
        <form method="POST" action="?">
            <label>Username</label>
            <input type="text" name="username" required autofocus>
            <label>Password</label>
            <input type="password" name="password" required>
            <button name="login" class="full">Masuk</button>
        </form>
        <p class="ganti">Belum punya akun? <a href="?halaman=daftar">Daftar</a></p>
    <?php endif; ?>
</div>
</body>

<?php else: ?>
<body>
<nav class="navbar">
    <span class="brand">♡ MyLibrary</span>
    <div class="nav-right">
        <span class="user-info"><?= e($me['nama']) ?> <span class="badge <?= e($me['role']) ?>"><?= e($me['role']) ?></span></span>
        <a class="logout" href="?aksi=logout">Logout</a>
    </div>
</nav>

<header>
    <h1>♡ MyLibrary ♡</h1>
    <p>Sistem Informasi Buku Perpustakaan ✿</p>
</header>

<div class="container">
    <div class="admin-grid">
        <div class="admin-card c-lavender"><span class="icon">📚</span><p>Total Koleksi</p><h3><?= count($data) ?></h3></div>
        <div class="admin-card c-pink"><span class="icon">📖</span><p>Sedang Dipinjam</p><h3><?= $dipinjam ?></h3></div>
    </div>

    <?php if ($admin): ?>
    <div class="card">
        <h2><?= $itemEdit ? 'Edit ' . e($itemEdit->jenis()) : 'Tambah Koleksi' ?></h2>
        <form method="POST" action="?">
            <input type="hidden" name="aksi" value="<?= $itemEdit ? 'ubah' : 'tambah' ?>">
            <?php if ($itemEdit): ?>
                <input type="hidden" name="id" value="<?= $itemEdit->getId() ?>">
            <?php else: ?>
                <label>Jenis</label>
                <select name="jenis" style="width:100%;padding:12px;margin-bottom:16px;border:1px solid #ded8ef;border-radius:11px">
                    <option>Buku</option><option>Majalah</option>
                </select>
            <?php endif; ?>
            <div class="grid">
                <div><label>Judul</label><input type="text" name="judul" value="<?= $itemEdit ? e($itemEdit->getJudul()) : '' ?>" required></div>
                <div><label>Tahun terbit</label><input type="number" name="tahun" min="1900" max="<?= date('Y') ?>" value="<?= $itemEdit ? $itemEdit->getTahun() : '' ?>" required></div>
            </div>
            <label>Penulis (Buku) / Edisi (Majalah)</label>
            <input type="text" name="keterangan" value="<?= $itemEdit ? e($itemEdit->keterangan()) : '' ?>" required>
            <button><?= $itemEdit ? 'Simpan Perubahan' : 'Tambah' ?></button>
            <?php if ($itemEdit): ?><a class="kembali" href="?">Batal</a><?php endif; ?>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <h2>Daftar Koleksi</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Jenis</th><th>Judul</th><th>Penulis / Edisi</th><th>Tahun</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($data as $id => $k): ?>
                <tr>
                    <td><?= e($k->getKode()) ?></td>
                    <td><?= $k->jenis() ?></td>
                    <td><?= e($k->getJudul()) ?></td>
                    <td><?= e($k->keterangan()) ?></td>
                    <td><?= $k->getTahun() ?></td>
                    <td><?php
                        if (!$k instanceof DapatDipinjam) echo 'Baca di tempat';
                        elseif (!$k->sedangDipinjam()) echo 'Tersedia';
                        else echo 'Dipinjam' . ($admin || $k->getPeminjam() === $me['username'] ? ' (' . e($k->getPeminjam()) . ')' : '');
                    ?></td>
                    <td><div class="aksi">
                        <form method="POST" action="?"><input type="hidden" name="id" value="<?= $id ?>"><button name="aksi" value="lihat">Detail</button></form>
                        <?php if (!$admin && $k instanceof DapatDipinjam && !$k->sedangDipinjam()): ?>
                            <form method="POST" action="?"><input type="hidden" name="id" value="<?= $id ?>"><button name="aksi" value="pinjam">Pinjam</button></form>
                        <?php endif; ?>
                        <?php if ($k instanceof DapatDipinjam && $k->sedangDipinjam() && ($admin || $k->getPeminjam() === $me['username'])): ?>
                            <form method="POST" action="?"><input type="hidden" name="id" value="<?= $id ?>"><button name="aksi" value="kembalikan">Kembalikan</button></form>
                        <?php endif; ?>
                        <?php if ($admin): ?>
                            <a href="?edit=<?= $id ?>"><button type="button">Edit</button></a>
                            <form method="POST" action="?" onsubmit="return confirm('Hapus koleksi ini?')"><input type="hidden" name="id" value="<?= $id ?>"><button class="hapus" name="aksi" value="hapus">Hapus</button></form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="card">
        <h2>Pengujian Static Method</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Skenario</th><th>Tindakan</th><th>Hasil yang diharapkan</th><th>Hasil program</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach (ujiStatic() as [$skenario, $tindakan, $harapan, $hasil, $lulus]): ?>
                <tr>
                    <td><?= e($skenario) ?></td><td><?= e($tindakan) ?></td>
                    <td class="kolom-catatan"><?= e($harapan) ?></td><td><?= e($hasil) ?></td>
                    <td><?= $lulus ? '✅ Lulus' : '❌ Gagal' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>

    <?php if ($detail): ?>
    <div class="card">
        <h2>Detail <?= e($detail->getKode()) ?>: <?= e($detail->getJudul()) ?></h2>
        <p>Dibuat pada: <?= e($detail->dibuatPada()) ?><br>
           <?= e($detail->ringkasanWaktu()) ?><br>
           Jumlah riwayat: <?= e($detail->ringkasan()) ?></p>
        <?php if ($admin): $detail->tampilkanRiwayatAktivitas(); endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($admin): ?>
    <div class="card">
        <h2>Riwayat Aktivitas per Koleksi</h2>
        <?php foreach ($data as $k): ?>
            <strong><?= e($k->getKode()) ?> - <?= e($k->getJudul()) ?></strong>
            <?php $k->tampilkanRiwayatAktivitas(); ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
</body>
<?php endif; ?>
</html>
