<?php

declare(strict_types=1);

namespace Lju\Services;

use Lju\Core\Db;

/**
 * Pembersihan data demo/transaksi keuangan.
 *
 * Yang dihapus: seluruh dokumen dan jejak transaksi (jurnal, kas, AP/AR,
 * anggaran, aset, pajak, persediaan, pengadaan, approval, notifikasi).
 *
 * Yang dipertahankan: master data, pengguna, role, permission, pengaturan,
 * approval_flows, dan konfigurasi nomor dokumen. Beberapa kolom turunan pada
 * master (saldo rekening, stok barang, status termin, status periode) direset
 * agar konsisten dengan kondisi tanpa transaksi.
 *
 * PENTING: service ini menghapus SEMUA transaksi, bukan hanya baris yang
 * ditandai sebagai data demo.
 */
final class DemoDataService
{
    /**
     * Tabel transaksi, diurutkan dari anak ke induk agar aman terhadap FK.
     *
     * @var list<string>
     */
    private const TABEL_TRANSAKSI = [
        'approval_actions',
        'approval_requests',
        'approval_delegations',
        'attachments',
        'notifications',
        'asset_depreciations',
        'asset_mutations',
        'fixed_assets',
        'tax_documents',
        'tax_reports',
        'cash_advance_items',
        'cash_advances',
        'expense_items',
        'expense_requests',
        'bank_reconciliation_items',
        'bank_reconciliations',
        'inventory_movements',
        'goods_receipt_items',
        'goods_receipts',
        'purchase_order_items',
        'purchase_orders',
        'ap_payments',
        'ap_invoice_items',
        'ap_invoices',
        'ar_payments',
        'ar_invoice_items',
        'ar_invoices',
        'revenue_recognitions',
        'cash_transactions',
        'budget_commitments',
        'budget_lines',
        'budgets',
        'period_closings',
        'account_period_balances',
        'journal_lines',
        'journal_entries',
    ];

    /**
     * Tabel yang dipertahankan tanpa perubahan.
     *
     * @var list<string>
     */
    public const TABEL_MASTER = [
        'app_settings',
        'app_users',
        'app_roles',
        'app_role_permissions',
        'app_user_roles',
        'ms_business_units',
        'ms_bidang',
        'ms_divisi',
        'ms_cost_centers',
        'ms_partners',
        'ms_projects',
        'ms_contracts',
        'ms_contract_terms',
        'ms_bank_accounts',
        'fiscal_years',
        'fiscal_periods',
        'coa_accounts',
        'asset_categories',
        'tax_types',
        'warehouses',
        'inventory_items',
        'approval_flows',
    ];

    /** @return list<string> */
    public static function tabelTransaksi(): array
    {
        return self::TABEL_TRANSAKSI;
    }

    /**
     * Hitung baris pada seluruh tabel transaksi yang ada di database.
     *
     * @return array<string,int>
     */
    public static function hitung(): array
    {
        $hasil = [];
        foreach (self::TABEL_TRANSAKSI as $table) {
            if (!Db::tableExists($table)) {
                continue;
            }
            $hasil[$table] = (int) Db::val('SELECT COUNT(*) FROM `' . $table . '`', [], 0);
        }
        return $hasil;
    }

    /**
     * Hapus seluruh transaksi dan reset kolom turunan pada master.
     *
     * @return array{
     *   dihapus:array<string,int>,
     *   direset:array<string,int>,
     *   total:int
     * }
     */
    public static function bersihkan(bool $includeAudit = false): array
    {
        return Db::transaction(static function () use ($includeAudit): array {
            $dihapus = [];
            $total = 0;

            // Hindari pemeriksaan self-FK saat menghapus seluruh RKAP.
            if (Db::tableExists('budgets')) {
                Db::exec('UPDATE `budgets` SET `parent_id` = NULL');
            }

            foreach (self::TABEL_TRANSAKSI as $table) {
                if (!Db::tableExists($table)) {
                    continue;
                }
                $jumlah = Db::exec('DELETE FROM `' . $table . '`');
                $dihapus[$table] = $jumlah;
                $total += $jumlah;
            }

            if ($includeAudit && Db::tableExists('audit_logs')) {
                $jumlah = Db::exec('DELETE FROM `audit_logs`');
                $dihapus['audit_logs'] = $jumlah;
                $total += $jumlah;
            }

            $direset = [];

            // Saldo rekening adalah hasil posting kas/bank; kembalikan ke saldo awal.
            if (Db::tableExists('ms_bank_accounts')) {
                $direset['ms_bank_accounts'] = Db::exec(
                    'UPDATE `ms_bank_accounts` SET `saldo_berjalan` = `saldo_awal`'
                );
            }

            // Stok dan harga rata-rata berasal dari mutasi persediaan.
            if (Db::tableExists('inventory_items')) {
                $direset['inventory_items'] = Db::exec(
                    'UPDATE `inventory_items` SET `stok` = 0, `harga_rata` = 0'
                );
            }

            // Status termin kembali "belum" karena seluruh invoice AR sudah dihapus.
            if (Db::tableExists('ms_contract_terms')) {
                $direset['ms_contract_terms'] = Db::exec(
                    "UPDATE `ms_contract_terms` SET `status` = 'belum'"
                );
            }

            // Tidak ada lagi jurnal/tutup buku: periode dan tahun kembali terbuka.
            if (Db::tableExists('fiscal_periods')) {
                $direset['fiscal_periods'] = Db::exec(
                    "UPDATE `fiscal_periods`
                     SET `status` = 'open', `closed_by` = NULL, `closed_at` = NULL, `catatan` = NULL"
                );
            }
            if (Db::tableExists('fiscal_years')) {
                $direset['fiscal_years'] = Db::exec(
                    "UPDATE `fiscal_years`
                     SET `status` = 'open', `closed_by` = NULL, `closed_at` = NULL, `catatan` = NULL"
                );
            }

            // Nomor dokumen mulai dari 1 lagi; prefix dan padding tetap dipertahankan.
            if (Db::tableExists('doc_sequences')) {
                $direset['doc_sequences'] = Db::exec(
                    'UPDATE `doc_sequences` SET `last_number` = 0'
                );
            }

            return [
                'dihapus' => $dihapus,
                'direset' => $direset,
                'total'   => $total,
            ];
        });
    }
}
