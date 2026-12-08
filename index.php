<?php

date_default_timezone_set("Asia/Jakarta");

if (PHP_SAPI !== "cli") {
    header("Content-Type: text/plain; charset=utf-8");
}

interface DapatDipinjam
{
    public function pinjam(): void;
    public function kembalikan(): void;
    public function getStatusPeminjaman(): string;
}

trait MencatatAktivitas
{
    private array $riwayatAktivitas = [];

    public function catatAktivitas(string $aktivitas): void
    {
        $this->riwayatAktivitas[] = [
            "waktu"      => date("Y-m-d H:i:s"),
            "keterangan" => $aktivitas,
        ];
    }

    public function tampilkanRiwayatAktivitas(): void
    {
        if (empty($this->riwayatAktivitas)) {
            echo "Belum ada aktivitas." . PHP_EOL;
            return;
        }

        foreach ($this->riwayatAktivitas as $nomor => $data) {
            echo ($nomor + 1) . ". [" . $data["waktu"] . "] " . $data["keterangan"] . PHP_EOL;
        }
    }
}


abstract class KoleksiPerpustakaan
{
    public function __construct(
        protected string $judul,
        protected int $tahunTerbit
    ) {
    }

    abstract public function tampilkanInformasi(): void;
}


class Buku extends KoleksiPerpustakaan implements DapatDipinjam
{
    use MencatatAktivitas;

    private bool $sedangDipinjam = false;

    public function __construct(string $judul, int $tahunTerbit, private string $penulis)
    {
        parent::__construct($judul, $tahunTerbit);
    }

    public function tampilkanInformasi(): void
    {
        echo "Judul Buku   : {$this->judul}" . PHP_EOL;
        echo "Penulis      : {$this->penulis}" . PHP_EOL;
        echo "Tahun Terbit : {$this->tahunTerbit}" . PHP_EOL;
        echo "Status       : {$this->getStatusPeminjaman()}" . PHP_EOL;

        $this->catatAktivitas("Informasi buku '{$this->judul}' ditampilkan");
    }

    public function pinjam(): void
    {
        if ($this->sedangDipinjam) {
            $this->catatAktivitas("Gagal meminjam, buku '{$this->judul}' sedang dipinjam");
            throw new LogicException("Buku sedang dipinjam.");
        }

        $this->sedangDipinjam = true;
        $this->catatAktivitas("Buku '{$this->judul}' dipinjam");
    }

    public function kembalikan(): void
    {
        if (!$this->sedangDipinjam) {
            throw new LogicException("Buku tidak sedang dipinjam.");
        }

        $this->sedangDipinjam = false;
        $this->catatAktivitas("Buku '{$this->judul}' dikembalikan");
    }

    public function getStatusPeminjaman(): string
    {
        return $this->sedangDipinjam ? "Dipinjam" : "Tersedia";
    }
}

// ===== Class Majalah =====
class Majalah extends KoleksiPerpustakaan
{
    use MencatatAktivitas;

    public function __construct(string $judul, int $tahunTerbit, private int $edisi)
    {
        parent::__construct($judul, $tahunTerbit);
    }

    public function tampilkanInformasi(): void
    {
        echo "Judul Majalah: {$this->judul}" . PHP_EOL;
        echo "Edisi        : {$this->edisi}" . PHP_EOL;
        echo "Tahun Terbit : {$this->tahunTerbit}" . PHP_EOL;

        $this->catatAktivitas("Informasi majalah '{$this->judul}' ditampilkan");
    }
}


$buku1   = new Buku("Pemrograman PHP", 2024, "Andi");
$buku2   = new Buku("Basis Data", 2023, "Budi");
$majalah = new Majalah("Teknologi Kita", 2025, 12);

echo "=== INFORMASI KOLEKSI ===" . PHP_EOL;
$buku1->tampilkanInformasi();
echo PHP_EOL;
$buku2->tampilkanInformasi();
echo PHP_EOL;
$majalah->tampilkanInformasi();

echo PHP_EOL . "=== PEMINJAMAN DAN PENGEMBALIAN ===" . PHP_EOL;
$buku1->pinjam();
echo "Status setelah dipinjam     : " . $buku1->getStatusPeminjaman() . PHP_EOL;

try {
    $buku1->pinjam();
} catch (LogicException $e) {
    echo "Peminjaman ganda ditolak    : " . $e->getMessage() . PHP_EOL;
}

$buku1->kembalikan();
echo "Status setelah dikembalikan : " . $buku1->getStatusPeminjaman() . PHP_EOL;

echo PHP_EOL . "=== RIWAYAT BUKU 1 ===" . PHP_EOL;
$buku1->tampilkanRiwayatAktivitas();

echo PHP_EOL . "=== RIWAYAT BUKU 2 ===" . PHP_EOL;
$buku2->tampilkanRiwayatAktivitas();

echo PHP_EOL . "=== RIWAYAT MAJALAH ===" . PHP_EOL;
$majalah->tampilkanRiwayatAktivitas();