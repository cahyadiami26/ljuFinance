<?php

declare(strict_types=1);

namespace Lju\Services;

use Lju\Core\Db;
use PDO;
use RuntimeException;

/**
 * Integrasi baca-saja ke database sistem Pengadaan Barang & Jasa (PBJ).
 *
 * Koneksi memakai kredensial database utama dengan nama database `pbj.db`.
 * Aplikasi tidak pernah menulis ke database PBJ.
 */
final class PbjService
{
    public const STATUS_RENCANA = [
        'DRAFT'                  => 'Draft',
        'DIAJUKAN'               => 'Diajukan',
        'DISSETUJUI_KADIV'       => 'Disetujui Kadiv',
        'DISETUJUI_KADIV'        => 'Disetujui Kadiv',
        'DISETUJUI_DIREKTUR'     => 'Disetujui Direktur',
        'FINAL_KEUANGAN'         => 'Final Keuangan',
        'DALAM_PROSES_PENGADAAN' => 'Proses Pengadaan',
        'DITERIMA'               => 'Diterima',
        'DITOLAK'                => 'Ditolak',
    ];

    public const STATUS_KEBUTUHAN = [
        'DRAFT'                  => 'Draft',
        'DIAJUKAN'               => 'Diajukan',
        'DIVERIFIKASI'           => 'Diverifikasi',
        'DISETUJUI_KABAG'        => 'Disetujui Kabag',
        'DALAM_PROSES_PENGADAAN' => 'Proses Pengadaan',
        'MASUK_RENCANA_PENGADAAN'=> 'Masuk Rencana',
        'FINALISASI_KEUANGAN'    => 'Finalisasi Keuangan',
        'DITERIMA'               => 'Diterima',
        'DITOLAK'                => 'Ditolak',
    ];

    public const STATUS_PENERIMAAN = [
        'DITERIMA'          => 'Diterima',
        'DITERIMA SEBAGIAN' => 'Diterima Sebagian',
        'DITOLAK'           => 'Ditolak',
    ];

    private const TABEL = ['procurement_plans', 'procurement_plan_items', 'needs_requests', 'needs_items', 'receptions', 'reception_items'];

    private static ?PDO $pdo = null;
    private static bool $gagal = false;

    /** @return PDO|null koneksi PBJ, atau null bila tidak tersedia */
    public static function pdo(): ?PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }
        if (self::$gagal) {
            return null;
        }
        if (!(bool) config('pbj.enabled', true)) {
            self::$gagal = true;
            return null;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) (config('pbj.host') ?: config('db.host', 'localhost')),
            (int) (config('pbj.port') ?: config('db.port', 3306)),
            (string) config('pbj.db', 'ljucoid_pbj'),
            (string) config('db.charset', 'utf8mb4')
        );

        try {
            self::$pdo = new PDO(
                $dsn,
                (string) (config('pbj.user') ?: config('db.user', '')),
                (string) (config('pbj.pass') ?: config('db.pass', '')),
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 3,
                ]
            );
        } catch (\PDOException) {
            self::$gagal = true;
            return null;
        }

        return self::$pdo;
    }

    /** @return array<int,string> tabel PBJ yang tidak ditemukan */
    public static function tabelHilang(): array
    {
        $pdo = self::pdo();
        if ($pdo === null) {
            return self::TABEL;
        }

        try {
            $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        } catch (\PDOException) {
            return self::TABEL;
        }

        $ada = array_map('strval', $rows);

        return array_values(array_diff(self::TABEL, $ada));
    }

    public static function tersedia(): bool
    {
        return self::pdo() !== null && self::tabelHilang() === [];
    }

    /** @return array{rencana:int,rencana_nilai:float,kebutuhan:int,penerimaan:int,penerimaan_nilai:float} */
    public static function ringkasan(): array
    {
        $kosong = ['rencana' => 0, 'rencana_nilai' => 0.0, 'kebutuhan' => 0, 'penerimaan' => 0, 'penerimaan_nilai' => 0.0];
        if (!self::tersedia()) {
            return $kosong;
        }

        $pdo = self::db();
        $rencana = $pdo->query('SELECT COUNT(*) AS jumlah, COALESCE(SUM(budget),0) AS nilai FROM procurement_plans')->fetch();
        $kebutuhan = $pdo->query('SELECT COUNT(*) AS jumlah FROM needs_requests')->fetch();
        $penerimaan = $pdo->query(
            'SELECT COUNT(*) AS jumlah,
                    COALESCE((SELECT SUM(ri.qty_received * ri.price) FROM reception_items ri),0) AS nilai
             FROM receptions'
        )->fetch();

        return [
            'rencana'         => (int) ($rencana['jumlah'] ?? 0),
            'rencana_nilai'   => (float) ($rencana['nilai'] ?? 0),
            'kebutuhan'       => (int) ($kebutuhan['jumlah'] ?? 0),
            'penerimaan'      => (int) ($penerimaan['jumlah'] ?? 0),
            'penerimaan_nilai'=> (float) ($penerimaan['nilai'] ?? 0),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function rencana(string $q = '', string $status = '', int $limit = 100): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(p.plan_no LIKE ? OR p.requesting_units LIKE ? OR p.note LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        if ($status !== '' && array_key_exists($status, self::STATUS_RENCANA)) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }

        $stmt = self::db()->prepare(
            'SELECT p.*,
                    (SELECT COUNT(*) FROM procurement_plan_items pi WHERE pi.plan_id = p.id) AS jumlah_item,
                    (SELECT COALESCE(SUM(pi.qty * pi.est_price),0) FROM procurement_plan_items pi WHERE pi.plan_id = p.id) AS nilai_item
             FROM procurement_plans p
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY p.plan_date DESC, p.id DESC
             LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function rencanaDetail(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM procurement_plans WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<int,array<string,mixed>> */
    public static function rencanaItems(int $planId): array
    {
        $stmt = self::db()->prepare('SELECT * FROM procurement_plan_items WHERE plan_id = ? ORDER BY id');
        $stmt->execute([$planId]);

        return $stmt->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public static function kebutuhan(string $q = '', string $status = '', int $limit = 100): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(n.request_no LIKE ? OR n.nama_bidang LIKE ? OR n.nama_divisi LIKE ? OR n.purpose LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        if ($status !== '' && array_key_exists($status, self::STATUS_KEBUTUHAN)) {
            $where[] = 'n.status = ?';
            $params[] = $status;
        }

        $stmt = self::db()->prepare(
            'SELECT n.*,
                    (SELECT COUNT(*) FROM needs_items ni WHERE ni.need_id = n.id) AS jumlah_item,
                    (SELECT COALESCE(SUM(ni.qty * ni.est_price),0) FROM needs_items ni WHERE ni.need_id = n.id) AS nilai_item
             FROM needs_requests n
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return array<int,array<string,mixed>> */
    public static function penerimaan(string $q = '', string $status = '', int $limit = 100): array
    {
        $where = ['1 = 1'];
        $params = [];
        if ($q !== '') {
            $where[] = '(r.receive_no LIKE ? OR r.supplier LIKE ? OR r.invoice_no LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        if ($status !== '' && array_key_exists($status, self::STATUS_PENERIMAAN)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }

        $stmt = self::db()->prepare(
            'SELECT r.*,
                    (SELECT COUNT(*) FROM reception_items ri WHERE ri.reception_id = r.id) AS jumlah_item,
                    (SELECT COALESCE(SUM(ri.qty_received * ri.price),0) FROM reception_items ri WHERE ri.reception_id = r.id) AS nilai_item
             FROM receptions r
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY r.receive_date DESC, r.id DESC
             LIMIT ' . max(1, min(500, $limit))
        );
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function penerimaanDetail(int $id): ?array
    {
        $stmt = self::db()->prepare('SELECT * FROM receptions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<int,array<string,mixed>> */
    public static function penerimaanItems(int $receptionId): array
    {
        $stmt = self::db()->prepare('SELECT * FROM reception_items WHERE reception_id = ? ORDER BY id');
        $stmt->execute([$receptionId]);

        return $stmt->fetchAll();
    }

    /**
     * PO lokal yang sudah ditarik dari rencana PBJ (null bila belum ada).
     *
     * @return array<string,mixed>|null
     */
    public static function poTertaut(int $planId): ?array
    {
        try {
            return Db::one('SELECT id, nomor, status, tanggal FROM purchase_orders WHERE pbj_plan_id = ? LIMIT 1', [$planId]);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function labelStatus(string $status, string $jenis = 'rencana'): string
    {
        $map = match ($jenis) {
            'kebutuhan'  => self::STATUS_KEBUTUHAN,
            'penerimaan' => self::STATUS_PENERIMAAN,
            default      => self::STATUS_RENCANA,
        };

        return $map[$status] ?? ucwords(strtolower(str_replace('_', ' ', $status)));
    }

    public static function varianStatus(string $status): string
    {
        return match ($status) {
            'DITERIMA', 'DISETUJUI_DIREKTUR', 'FINAL_KEUANGAN', 'DISETUJUI_KABAG' => 'sukses',
            'DITOLAK' => 'bahaya',
            'DALAM_PROSES_PENGADAAN', 'MASUK_RENCANA_PENGADAAN', 'FINALISASI_KEUANGAN' => 'info',
            'DIAJUKAN', 'DIVERIFIKASI', 'DISSETUJUI_KADIV', 'DISETUJUI_KADIV' => 'warning',
            default => 'netral',
        };
    }

    private static function db(): PDO
    {
        $pdo = self::pdo();
        if ($pdo === null) {
            throw new RuntimeException(
                'Database PBJ tidak dapat diakses. Periksa konfigurasi pbj.db dan izin SELECT pengguna database.'
            );
        }

        return $pdo;
    }
}
