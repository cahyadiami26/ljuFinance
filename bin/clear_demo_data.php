#!/usr/bin/env php
<?php
/**
 * Bersihkan data demo/transaksi keuangan.
 *
 * Menghapus SELURUH transaksi (bukan hanya baris yang ditandai demo), tetapi
 * mempertahankan master data, pengguna, role, permission, pengaturan, dan
 * konfigurasi alur persetujuan.
 *
 * Contoh:
 *   php bin/clear_demo_data.php --dry-run
 *   php bin/clear_demo_data.php
 *   php bin/clear_demo_data.php --force --no-backup
 *   php bin/clear_demo_data.php --include-audit --with-files
 *
 * Jalankan dari root aplikasi. Untuk produksi, pastikan sudah memiliki
 * cadangan dan gunakan opsi --dry-run terlebih dahulu.
 */

declare(strict_types=1);

use Lju\Core\Audit;
use Lju\Core\Db;
use Lju\Services\BackupService;
use Lju\Services\DemoDataService;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dapat dijalankan dari CLI.\n");
}

$opsi = [
    'dry-run'       => false,
    'force'         => false,
    'no-backup'     => false,
    'include-audit' => false,
    'with-files'    => false,
    'help'          => false,
];

foreach (array_slice($argv, 1) as $arg) {
    $nama = trim((string) $arg);
    if ($nama === '--dry-run') {
        $opsi['dry-run'] = true;
    } elseif ($nama === '--force') {
        $opsi['force'] = true;
    } elseif ($nama === '--no-backup') {
        $opsi['no-backup'] = true;
    } elseif ($nama === '--include-audit') {
        $opsi['include-audit'] = true;
    } elseif ($nama === '--with-files') {
        $opsi['with-files'] = true;
    } elseif ($nama === '--help' || $nama === '-h') {
        $opsi['help'] = true;
    } else {
        fwrite(STDERR, "Opsi tidak dikenal: {$nama}\nGunakan --help untuk melihat daftar opsi.\n");
        exit(2);
    }
}

$bantuan = <<<TXT
Bersihkan data demo/transaksi keuangan LJU Finance.

Penggunaan:
  php bin/clear_demo_data.php [opsi]

Opsi:
  --dry-run        Tampilkan jumlah baris yang akan dihapus, tanpa mengubah data
  --force          Lewati konfirmasi interaktif (untuk cron/otomasi)
  --no-backup      Jangan buat cadangan database otomatis sebelum menghapus
  --include-audit  Hapus audit_logs lama; entri pembersihan tetap dicatat
  --with-files     Hapus file lampiran jurnal yang tercatat di tabel attachments
  --help, -h       Tampilkan bantuan ini

Yang dihapus:
  Jurnal & buku besar, kas/bank, uang muka, biaya, AP/AR, pendapatan,
  RKAP & komitmen, aset tetap, pajak, persediaan & pengadaan, approval,
  notifikasi, dan lampiran. PENTING: SEMUA transaksi dihapus, bukan hanya
  baris yang ditandai sebagai data demo.

Yang dipertahankan:
  Master data (ms_*, COA, periode, kategori aset, tipe pajak, gudang,
  master barang), pengguna, role, permission, pengaturan, dan approval_flows.
  Saldo rekening, stok barang, status termin, status periode, dan nomor
  dokumen direset agar konsisten dengan kondisi tanpa transaksi.

Contoh:
  php bin/clear_demo_data.php --dry-run
  php bin/clear_demo_data.php
  php bin/clear_demo_data.php --force --no-backup

TXT;

if ($opsi['help']) {
    fwrite(STDOUT, $bantuan);
    exit(0);
}

require dirname(__DIR__) . '/app/bootstrap.php';

function demo_log(string $pesan): void
{
    $dir = BASE_PATH . '/storage/logs';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return;
    }
    @file_put_contents(
        $dir . '/clear-demo-data.log',
        '[' . date('Y-m-d H:i:s') . '] ' . $pesan . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

function demo_ukuran(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }
    return $bytes . ' B';
}

try {
    $database = (string) Db::val('SELECT DATABASE()', [], '');
} catch (\Throwable $e) {
    fwrite(STDERR, "Koneksi database gagal: {$e->getMessage()}\n");
    exit(1);
}

echo "=== Bersihkan data demo/transaksi keuangan ===\n";
echo 'Database : ' . ($database !== '' ? $database : '(tidak diketahui)') . "\n";
echo 'Mode     : ' . ($opsi['dry-run'] ? 'DRY-RUN (tidak mengubah data)' : 'HAPUS DATA') . "\n";
echo 'Audit    : ' . ($opsi['include-audit'] ? 'dibersihkan (satu entri baru dicatat)' : 'dipertahankan') . "\n\n";

try {
    $jumlah = DemoDataService::hitung();
    if ($opsi['include-audit'] && Db::tableExists('audit_logs')) {
        $jumlah['audit_logs'] = (int) Db::val('SELECT COUNT(*) FROM `audit_logs`', [], 0);
    }
} catch (\Throwable $e) {
    fwrite(STDERR, "Gagal menghitung data: {$e->getMessage()}\n");
    exit(1);
}

$total = array_sum($jumlah);
if ($total === 0) {
    echo "Tidak ada data transaksi yang perlu dihapus.\n";
    exit(0);
}

echo "Rincian baris yang akan dihapus:\n";
foreach ($jumlah as $table => $baris) {
    if ($baris > 0) {
        printf("  %-32s %10s baris\n", $table, number_format($baris, 0, ',', '.'));
    }
}
printf("  %-32s %10s baris\n\n", 'TOTAL', number_format($total, 0, ',', '.'));

if ($opsi['dry-run']) {
    echo "Dry-run selesai. Tidak ada data yang diubah.\n";
    exit(0);
}

if (!$opsi['force']) {
    $interaktif = function_exists('stream_isatty') ? stream_isatty(STDIN) : false;
    if (!$interaktif) {
        fwrite(STDERR, "Input bukan terminal. Gunakan --force untuk menjalankan tanpa konfirmasi.\n");
        exit(2);
    }

    fwrite(STDOUT, "Tindakan ini tidak dapat dibatalkan. Ketik HAPUS untuk melanjutkan: ");
    $jawaban = trim((string) fgets(STDIN));
    if ($jawaban !== 'HAPUS') {
        fwrite(STDOUT, "Dibatalkan. Tidak ada data yang diubah.\n");
        exit(2);
    }
}

$backup = null;
if (!$opsi['no-backup']) {
    fwrite(STDOUT, "\nMembuat cadangan database sebelum menghapus...\n");
    try {
        $hasilBackup = BackupService::buat('Sebelum clear demo data');
        $backup = $hasilBackup['file'];
        printf(
            "Cadangan dibuat: %s (%d tabel, %d baris, %s)\n",
            $backup,
            (int) $hasilBackup['tables'],
            (int) $hasilBackup['rows'],
            demo_ukuran((int) $hasilBackup['size'])
        );
    } catch (\Throwable $e) {
        fwrite(STDERR, "Cadangan gagal dibuat: {$e->getMessage()}\n");
        fwrite(STDERR, "Pembersihan dibatalkan. Gunakan --no-backup hanya bila Anda yakin.\n");
        exit(1);
    }
}

$lampiran = [];
if ($opsi['with-files'] && Db::tableExists('attachments')) {
    try {
        $lampiran = Db::all('SELECT file_path FROM attachments WHERE file_path <> ""');
    } catch (\Throwable $e) {
        fwrite(STDERR, "Gagal membaca daftar lampiran: {$e->getMessage()}\n");
        exit(1);
    }
}

try {
    $hasil = DemoDataService::bersihkan($opsi['include-audit']);
} catch (\Throwable $e) {
    fwrite(STDERR, "Pembersihan gagal dan dibatalkan: {$e->getMessage()}\n");
    if ($backup !== null) {
        fwrite(STDERR, "Cadangan sebelum perubahan: storage/backups/{$backup}\n");
    }
    exit(1);
}

$fileDihapus = 0;
if ($opsi['with-files'] && $lampiran !== []) {
    $root = realpath(BASE_PATH . '/uploads');
    if ($root !== false) {
        foreach ($lampiran as $row) {
            $relatif = ltrim(str_replace('\\', '/', (string) ($row['file_path'] ?? '')), '/');
            if ($relatif === '') {
                continue;
            }
            $path = realpath(BASE_PATH . '/' . $relatif);
            if ($path === false || !is_file($path)) {
                continue;
            }
            if (!str_starts_with($path, $root . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if (@unlink($path)) {
                $fileDihapus++;
            }
        }
    }
}

echo "\nPembersihan selesai.\n";
printf("  Baris dihapus     : %s baris\n", number_format((int) $hasil['total'], 0, ',', '.'));
if ($opsi['with-files']) {
    printf("  File lampiran     : %s file\n", number_format($fileDihapus, 0, ',', '.'));
} else {
    echo "  File lampiran     : tidak dihapus (gunakan --with-files)\n";
}
if ($opsi['include-audit']) {
    echo "  Audit log         : dibersihkan (entri pembersihan dicatat)\n";
} else {
    echo "  Audit log         : dipertahankan\n";
}
if ($backup !== null) {
    echo "  Cadangan          : storage/backups/{$backup}\n";
}

$direset = array_filter($hasil['direset'], static fn ($n) => (int) $n > 0);
if ($direset !== []) {
    echo "\nMaster yang direset:\n";
    foreach ($direset as $table => $baris) {
        printf("  %-32s %10s baris\n", $table, number_format((int) $baris, 0, ',', '.'));
    }
}

try {
    Audit::log('delete', 'system.demo_data', [
        'ref_table'   => 'app_settings',
        'description' => 'Membersihkan data demo/transaksi keuangan'
            . ($opsi['include-audit'] ? ' termasuk audit log' : ''),
        'new'         => [
            'database' => $database,
            'baris'    => (int) $hasil['total'],
            'backup'   => $backup,
        ],
    ]);
} catch (\Throwable $e) {
    // Audit tidak boleh menggagalkan proses utama.
}

demo_log(sprintf(
    'database=%s dihapus=%d audit=%s files=%d backup=%s',
    $database,
    (int) $hasil['total'],
    $opsi['include-audit'] ? 'ya' : 'tidak',
    $fileDihapus,
    $backup ?? '-'
));

echo "\nSelesai pada " . date('Y-m-d H:i:s') . ".\n";
exit(0);
