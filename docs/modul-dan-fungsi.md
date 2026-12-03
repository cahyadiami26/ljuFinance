# Peta Modul, Menu, dan Fungsi

Dokumen ini menjelaskan **setiap modul/menu pada sidebar**, fungsi utamanya, halaman yang tersedia,
serta **tombol aksi pendukung** beserta efeknya. Disusun per modul agar dapat dipakai untuk pelatihan,
uji terima, atau penelusuran hak akses.

- Versi aplikasi: 1.0.0 (Tahap 10)
- Cakupan: 11 grup sidebar + Dashboard, Approval Center, dan Profil; 30+ halaman fungsional; 244 route
- Dokumen terkait: [`panduan-pengguna.md`](panduan-pengguna.md) · [`aktivitas-pengguna.md`](aktivitas-pengguna.md)

## Konvensi

- **Permission** memakai pola `modul.aksi` (`view`, `manage`, `approve`, `post`, `export`, `pay`).
  Pengguna dengan role `super_admin` otomatis memiliki seluruh permission.
- **Status internal** memakai bahasa Inggris pada database (`draft`, `submitted`, `approved`, `posted`),
  sedangkan label UI memakai bahasa Indonesia (Draft, Diajukan, Disetujui, Posted).
- Tombol hanya tampil bila permission dan status dokumen mengizinkan. Tombol yang tidak terlihat bukan
  berarti fungsinya tidak ada — kemungkinan pengguna tidak berhak atau status dokumen sudah terkunci.
- Seluruh form POST memakai token CSRF. Aksi yang mengubah dokumen posted umumnya ditolak oleh service,
  bukan hanya disembunyikan di UI.

## 1. Ringkasan navigasi

| Grup | Menu | Route | Fungsi utama | Permission |
|------|------|-------|--------------|------------|
| — | Dashboard | `dashboard` | KPI keuangan, kas/bank, aging, realisasi anggaran, antrean approval | `dashboard.view` |
| Master Data | Chart of Accounts | `master/coa` | Struktur akun & saldo normal | `coa.view` |
| Master Data | Bidang & Divisi | `master/bidang`, `master/divisi` | Struktur organisasi dan padanan SSO | `master.view` |
| Master Data | Cost Center | `master/cost-center` | Pusat biaya & profit center | `master.view` |
| Master Data | Unit Usaha | `master/business-unit` | Dimensi unit untuk laporan konsolidasi | `master.view` |
| Master Data | Vendor & Customer | `master/partner` | Master mitra beserta termin | `master.view` |
| Master Data | Proyek | `master/project` | Master proyek (dipakai dimensi jurnal) | `project.view` |
| Master Data | Rekening Bank | `master/bank-account` | Rekening bank/kas & saldo berjalan | `master.view` |
| Master Data | Periode Akuntansi | `master/period` | Status periode dan tahun buku | `period.view` |
| Anggaran & Pengendalian | RKAP & Versi | `budget` | Penyusunan, persetujuan, aktivasi, revisi RKAP | `budget.view` |
| Anggaran & Pengendalian | Monitoring Realisasi | `budget/monitoring` | Pagu vs realisasi vs komitmen | `budget.view` |
| Anggaran & Pengendalian | Komitmen PO | `budget/commitments` | Komitmen pengadaan atas pagu | `budget.view` |
| Kas & Bank | Kas & Bank | `cash` | Kas masuk, kas keluar, transfer antar rekening | `cash.view` |
| Kas & Bank | Uang Muka | `advance` | Pengajuan, pencairan, pertanggungjawaban uang muka | `advance.view` |
| Kas & Bank | Pengajuan Biaya | `expense` | Pengajuan biaya, persetujuan, pembayaran | `expense.view` |
| Kas & Bank | Rekonsiliasi Bank | `cash/reconciliation` | Pencocokan buku vs rekening koran | `cash.view` |
| Hutang & Piutang | Hutang Usaha (AP) | `ap` | Tagihan vendor, pembayaran, aging | `ap.view` |
| Hutang & Piutang | Piutang Usaha (AR) | `ar` | Invoice pelanggan, penerimaan, aging | `ar.view` |
| Hutang & Piutang | Pengakuan Pendapatan | `revenue` | Pengakuan pendapatan berbasis progres/termin | `ar.view` |
| Accounting | Jurnal Umum | `journal` | Input, persetujuan, posting, pembalik jurnal | `journal.view` |
| Accounting | Buku Besar | `ledger` | Mutasi dan saldo per akun | `journal.view` |
| Accounting | Neraca Saldo | `trial-balance` | Saldo awal, mutasi, saldo akhir | `journal.view` |
| Accounting | Tutup Buku | `closing` | Tutup bulanan, kunci, buka kembali, tutup tahunan | `period.view` |
| Aset Tetap | Daftar Aset | `asset` | Kartu aset, perolehan, mutasi, penjualan, penghapusan | `asset.view` |
| Aset Tetap | Penyusutan | `asset/depreciation` | Draft & posting penyusutan per periode | `asset.view` |
| Perpajakan | Dokumen Pajak | `tax` | Faktur, bukti potong, SSP, penyetoran | `tax.view` |
| Perpajakan | Rekap SPT | `tax/report` | Rekap PPN/PPh dan status pelaporan | `tax.view` |
| Pengadaan & Persediaan | Rencana PBJ | `pbj` | Baca-saja rencana/kebutuhan/penerimaan PBJ | `procurement.view` |
| Pengadaan & Persediaan | Purchase Order | `procurement` | PO, persetujuan, penerimaan, tarik tagihan AP | `procurement.view` |
| Pengadaan & Persediaan | Persediaan | `inventory` | Master barang, stok, masuk/keluar | `inventory.view` |
| Pengadaan & Persediaan | Kartu Stok | `inventory/movements` | Riwayat mutasi seluruh barang | `inventory.view` |
| Proyek & Kontrak | Portofolio Proyek | `project` | Laba/margin/progres per proyek | `project.view` |
| Proyek & Kontrak | Kontrak & Termin | `project/contracts` | Kontrak bertermin & penagihan termin | `project.view` |
| Laporan Keuangan | Ringkasan Laporan | `report` | Daftar laporan & periode | `report.view` |
| Laporan Keuangan | Laba Rugi / Neraca / Arus Kas / Ekuitas / Proyek / Unit Usaha | `report/*` | Laporan keuangan wajib & analitis | `report.view` |
| — | Approval Center | `approval` | Antrean persetujuan lintas modul & delegasi | `approval.view` |
| System Admin | Pengguna & Hak Akses | `master/user` | Pengguna SSO, role, aktivasi, sinkronisasi massal | `user.view` |
| System Admin | Role & Permission | `master/role` | Matriks permission per role | `role.manage` |
| System Admin | Audit Trail | `system/audit` | Riwayat aktivitas dan diff nilai | `audit.view` |
| System Admin | Pengaturan | `system/settings` | Identitas, kebijakan keuangan, parameter sistem | `settings.manage` |
| System Admin | Cadangan Database | `system/backup` | Buat, unduh, hapus, retensi cadangan | `settings.manage` |
| — | Profil Saya | `profile` | Data SSO, role, permission, aktivitas terakhir | login |

---

## 2. Dashboard

**Fungsi.** Memberi gambaran posisi keuangan dan operasional pada periode berjalan: saldo kas/bank,
piutang/hutang, aging AR/AP, realisasi RKAP per divisi, antrean approval, dan feed audit.

| Halaman | Isi utama | Permission |
|---------|-----------|------------|
| `dashboard` | KPI aset/kewajiban/ekuitas/pendapatan/beban/laba, kartu rekening, aging 5 bucket, realisasi anggaran, antrean approval, audit terbaru | `dashboard.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Segarkan Data** | Memuat ulang agregat dashboard dan mencatat audit `refresh` modul `dashboard` | `dashboard.view` |
| **Unduh PDF / XLSX** | Menuju pusat laporan untuk mengunduh laporan | `report.view` |
| **Setujui** (antrean) | Membuka Approval Center pada dokumen terkait | `approval.view` |
| **Lihat modul anggaran** | Menuju RKAP/monitoring | `budget.view` |
| **Tambah rekening** | Menuju form rekening bank baru | `master.manage` |
| **Transfer Kas** | Menuju modul kas untuk transfer antar rekening | `cash.view` |
| Ikon riwayat pada feed audit | Menuju Audit Trail | `audit.view` |

---

## 3. Master Data

**Fungsi.** Menyediakan referensi yang dipakai seluruh transaksi: akun COA, struktur organisasi,
dimensi biaya, mitra, proyek, rekening bank, dan periode akuntansi. Perubahan master dicatat pada
audit trail dengan modul `master.*` (kecuali COA memakai `coa`).

### 3.1 Chart of Accounts

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/coa` | Daftar akun, tipe, saldo normal, status posting | `coa.view` |
| `master/coa/create`, `master/coa/{id}/edit` | Form akun (kode, nama, induk, tipe, arus kas) | `coa.manage` |

| Tombol | Efek |
|--------|------|
| **Tambah Akun** | Membuka form akun baru |
| **Ubah** | Mengubah akun (kode unik, tidak boleh duplikat) |
| **Aktif/Nonaktif** | Mengubah `is_active`; akun nonaktif tidak muncul pada pilihan transaksi |
| **Batal** | Kembali ke daftar tanpa menyimpan |

### 3.2 Bidang & Divisi

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/bidang`, `master/divisi` | Kode, nama, padanan SSO (`nama_sso`), unit usaha, kepala | `master.view` |
| Form create/edit | Struktur bidang/divisi | `master.manage` |

Tombol: **Tambah Bidang/Divisi**, **Ubah**, **Aktif/Nonaktif**. Padanan `nama_sso` dipakai saat
sinkronisasi pengguna SSO untuk mengisi `bidang_id`/`divisi_id`.

### 3.3 Cost Center & Unit Usaha

| Menu | Fungsi | Tombol utama |
|------|--------|--------------|
| Cost Center | Pusat biaya/profit center untuk dimensi jurnal & laporan | Tambah, Ubah, Aktif/Nonaktif |
| Unit Usaha | Dimensi konsolidasi laporan kinerja unit | Tambah, Ubah, Aktif/Nonaktif |

Permission: `master.view` / `master.manage`.

### 3.4 Vendor & Customer

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/partner` | Kode, nama, tipe (`vendor`/`customer`/`both`), NPWP, termin, rekening | `master.view` |
| Form create/edit | Data mitra & termin default | `master.manage` |

Tombol: **Tambah Vendor/Customer**, **Ubah**, **Aktif/Nonaktif**. Termin mitra menjadi default jatuh
tempo AP/AR dan PO.

### 3.5 Proyek

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/project` | Kode, nama, pemberi kerja, nilai, tanggal, status | `project.view` |
| Form create/edit | Master proyek | `project.manage` |

Tombol: **Tambah Proyek**, **Ubah**, **Aktif/Nonaktif**. Proyek juga dikelola dari modul Portofolio Proyek.

### 3.6 Rekening Bank

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/bank-account` | Kode, nama, bank, nomor rekening, saldo berjalan, akun COA terkait | `master.view` |
| Form create/edit | Rekening/kas baru | `master.manage` |

Tombol: **Tambah Rekening**, **Ubah**, **Aktif/Nonaktif**. Saldo `saldo_berjalan` diperbarui oleh
posting kas/bank, bukan input manual.

### 3.7 Periode Akuntansi

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/period` | Tahun buku, 12 periode, status `open/closed/locked` | `period.view` |
| Aksi status per periode | Ubah status manual (untuk koreksi operasional) | `period.manage` |

Tombol: dropdown status + ikon **Simpan** per baris. Perubahan status periode dicatat sebagai
`update` modul `period`.

---

## 4. Anggaran & Pengendalian

**Fungsi.** Menyusun RKAP berversi, menyebar pagu 12 bulan, menyetujui dan mengaktifkan versi,
memantau realisasi serta komitmen, dan menyediakan antrean persetujuan lintas modul.

### 4.1 RKAP & Versi

| Halaman | Isi | Permission |
|---------|-----|------------|
| `budget` | Daftar RKAP per tahun/versi/status | `budget.view` |
| `budget/create`, `budget/{id}/edit` | Baris akun + dimensi, sebar 12 bulan | `budget.manage` |
| `budget/{id}` | Ringkasan pagu, baris, riwayat status | `budget.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **RKAP Baru** | Form RKAP draft | `budget.manage` | — |
| **Tambah Baris** | Menambah akun/dimensi anggaran | `budget.manage` | draft |
| **Simpan RKAP** | Menyimpan draft & sebar bulanan | `budget.manage` | draft |
| **Ajukan** | Mengajukan persetujuan | `budget.manage` | draft → submitted |
| **Setujui** | Menyetujui RKAP | `budget.approve` | submitted → approved |
| **Tolak** | Menolak dengan alasan | `budget.approve` | submitted → rejected |
| **Aktifkan** | Menjadikan versi aktif (satu per tahun) | `budget.approve` | approved → aktif |
| **Buat Revisi** | Menyalin baris menjadi versi `RKAP-REV-NN` | `budget.manage` | approved/aktif → draft baru |
| **Arsipkan** | Mengarsipkan versi lama | `budget.approve` | aktif/approved → arsip |
| **Hapus** | Menghapus draft/rejected | `budget.manage` | — |
| **Ubah** | Mengubah baris selama draft/rejected | `budget.manage` | — |

### 4.2 Monitoring Realisasi

| Halaman | Isi | Permission |
|---------|-----|------------|
| `budget/monitoring` | Pagu, realisasi jurnal posted, komitmen PO, sisa, serapan %, status aman/waspada/over, rincian 12 bulan | `budget.view` |

Tombol: filter periode/divisi/akun + **Terapkan**. Halaman ini juga menampilkan status hard stop
(`budget_hard_stop`) sebagai informasi kebijakan.

### 4.3 Komitmen PO

| Halaman | Isi | Permission |
|---------|-----|------------|
| `budget/commitments` | Daftar komitmen pengadaan beserta status | `budget.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Catat Komitmen** | Form komitmen manual | `budget.manage` |
| **Simpan Komitmen** | Menyimpan komitmen | `budget.manage` |
| **Ubah status** | `open` → `sebagian` → `closed` / `cancelled` | `budget.manage` |
| **Hapus** | Menghapus komitmen | `budget.manage` |

### 4.4 Approval Center

| Halaman | Isi | Permission |
|---------|-----|------------|
| `approval` | Antrean persetujuan seluruh modul, SLA, statistik ketepatan waktu | `approval.view` |
| `approval/{id}` | Detail dokumen, riwayat aksi, tombol keputusan | `approval.view` |
| `approval/delegations` | Delegasi pejabat per modul dan rentang tanggal | `approval.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Setujui** | Menyetujui level aktif dan menyinkronkan status modul | `approval.act` |
| **Tolak** | Menolak dengan alasan | `approval.act` |
| **Kembalikan** | Mengembalikan ke pemohon untuk perbaikan | `approval.act` |
| **Batalkan** | Membatalkan permintaan persetujuan | `approval.act` |
| **Simpan Delegasi** | Membuat delegasi pejabat | `approval.act` |
| **Tutup** | Menutup delegasi lebih awal | `approval.act` |

---

## 5. Kas & Bank

**Fungsi.** Mencatat arus kas masuk/keluar, transfer antar rekening, uang muka, pengajuan biaya, dan
rekonsiliasi bank. Posting kas/bank membentuk jurnal dan memperbarui saldo rekening dalam satu transaksi DB.

### 5.1 Kas & Bank

| Halaman | Isi | Permission |
|---------|-----|------------|
| `cash` | Daftar transaksi KM/KK/TRF, ringkasan, filter status/tipe/rekening | `cash.view` |
| `cash/create`, `cash/{id}/edit` | Form transaksi + baris akun lawan | `cash.manage` |
| `cash/{id}` | Detail, jurnal terkait, riwayat status | `cash.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Transaksi Baru** | Memilih kas masuk/keluar/transfer | `cash.manage` | — |
| **Tambah Baris** | Menambah akun lawan (transfer) | `cash.manage` | draft |
| **Simpan** | Menyimpan draft | `cash.manage` | draft |
| **Ajukan** | Mengajukan persetujuan | `cash.manage` | draft → submitted |
| **Setujui** | Menyetujui transaksi | `cash.approve` | submitted → approved |
| **Tolak** | Menolak dengan alasan | `cash.approve` | submitted → rejected |
| **Posting** | Membentuk jurnal & memperbarui saldo bank | `cash.post` | approved → posted |
| **Lihat Jurnal** | Membuka jurnal hasil posting | `journal.view` | posted |
| **Hapus Draft** | Menghapus draft/rejected | `cash.manage` | — |

### 5.2 Uang Muka

| Halaman | Isi | Permission |
|---------|-----|------------|
| `advance` | Daftar pengajuan, status, sisa dana | `advance.view` |
| `advance/create`, `advance/{id}/edit` | Form pengajuan | `advance.manage` |
| `advance/{id}` | Detail, rincian pertanggungjawaban, jurnal | `advance.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Pengajuan Baru** | Form uang muka | `advance.manage` | — |
| **Ajukan** | Mengajukan persetujuan | `advance.manage` | draft → submitted |
| **Setujui** | Menyetujui (dengan jumlah disetujui) | `advance.approve` | submitted → approved |
| **Tolak** | Menolak | `advance.approve` | submitted → rejected |
| **Cairkan Dana** | Jurnal D Uang Muka / K Bank | `advance.manage` | approved → cair |
| **Tambah Rincian / Simpan Rincian** | Rincian beban pertanggungjawaban | `advance.manage` | cair → pertanggungjawaban |
| **Selesaikan** | Menutup uang muka; sisa kembali/kekurangan ditagih | `advance.manage` | pertanggungjawaban → selesai |
| **Hapus Pengajuan** | Menghapus draft/rejected | `advance.manage` | — |

### 5.3 Pengajuan Biaya

| Halaman | Isi | Permission |
|---------|-----|------------|
| `expense` | Daftar pengajuan biaya & status | `expense.view` |
| `expense/create`, `expense/{id}/edit` | Baris biaya, PPN masukan, PPh | `expense.manage` |
| `expense/{id}` | Detail, persetujuan, pembayaran | `expense.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Pengajuan Baru** | Form biaya | `expense.manage` | — |
| **Tambah Baris** | Menambah rincian akun beban | `expense.manage` | draft |
| **Ajukan** | Mengajukan persetujuan | `expense.manage` | draft → submitted |
| **Setujui** | Menyetujui | `expense.approve` | submitted → approved |
| **Tolak** | Menolak | `expense.approve` | submitted → rejected |
| **Bayar** | Jurnal beban + PPN / utang PPh / bank | `expense.manage` | approved → dibayar |
| **Hapus Pengajuan** | Menghapus draft/rejected | `expense.manage` | — |

### 5.4 Rekonsiliasi Bank

| Halaman | Isi | Permission |
|---------|-----|------------|
| `cash/reconciliation` | Daftar rekonsiliasi & selisih | `cash.view` |
| `cash/reconciliation/create` | Pilih rekening & rentang tanggal | `cash.manage` |
| `cash/reconciliation/{id}` | Saldo buku, baris koran, penandaan cocok, selisih | `cash.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Rekonsiliasi Baru** | Membuat draft rekonsiliasi | `cash.manage` |
| **Tambah Baris** | Menambah baris rekening koran | `cash.manage` |
| **Simpan Penandaan** | Menandai baris cocok/tidak | `cash.manage` |
| **Selesaikan** | Menutup rekonsiliasi; wajib catatan bila selisih ≠ 0 | `cash.manage` |
| **Hapus** | Menghapus draft | `cash.manage` |

---

## 6. Hutang & Piutang

**Fungsi.** Mengelola tagihan vendor (AP), invoice pelanggan (AR), pembayaran/penerimaan, aging,
serta pengakuan pendapatan. Posting AP/AR membentuk jurnal; pembayaran mengurangi sisa dan mencatat
jurnal kas/bank.

### 6.1 Hutang Usaha (AP)

| Halaman | Isi | Permission |
|---------|-----|------------|
| `ap` | Daftar tagihan, jatuh tempo, aging 5 bucket | `ap.view` |
| `ap/create`, `ap/{id}/edit` | Baris beban/aset, PPN masukan, termin | `ap.manage` |
| `ap/{id}` | Detail, riwayat pembayaran, jurnal | `ap.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Tagihan Baru** | Form tagihan vendor | `ap.manage` | — |
| **Tambah Baris** | Rincian akun & PPN | `ap.manage` | draft |
| **Simpan Tagihan** | Menyimpan draft | `ap.manage` | draft |
| **Ajukan** | Mengajukan persetujuan | `ap.manage` | draft → submitted |
| **Setujui** | Menyetujui | `ap.approve` | submitted → approved |
| **Tolak** | Menolak | `ap.approve` | submitted → rejected |
| **Posting** | Jurnal D beban/aset + PPN / K hutang | `ap.manage` | approved → posted |
| **Catat Pembayaran** | Pembayaran penuh/sebagian, potongan PPh | `ap.pay` | posted/partial → partial/paid |
| **Hapus Tagihan** | Menghapus draft/rejected | `ap.manage` | — |

### 6.2 Piutang Usaha (AR)

| Halaman | Isi | Permission |
|---------|-----|------------|
| `ar` | Daftar invoice, jatuh tempo, aging | `ar.view` |
| `ar/create`, `ar/{id}/edit` | Baris pendapatan, PPN keluaran, termin | `ar.manage` |
| `ar/{id}` | Detail, penerimaan, jurnal | `ar.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Invoice Baru** | Form invoice pelanggan | `ar.manage` | — |
| **Tambah Baris** | Rincian akun pendapatan | `ar.manage` | draft |
| **Simpan Invoice** | Menyimpan draft | `ar.manage` | draft |
| **Ajukan** | Mengajukan persetujuan | `ar.manage` | draft → submitted |
| **Setujui** | Menyetujui | `ar.approve` | submitted → approved |
| **Tolak** | Menolak | `ar.approve` | submitted → rejected |
| **Posting** | Jurnal D piutang / K pendapatan + PPN | `ar.manage` | approved → posted |
| **Catat Penerimaan** | Penerimaan penuh/sebagian & potongan PPh | `ar.manage` | posted/partial → partial/paid |
| **Hapus Invoice** | Menghapus draft/rejected | `ar.manage` | — |

### 6.3 Pengakuan Pendapatan

| Halaman | Isi | Permission |
|---------|-----|------------|
| `revenue` | Daftar dokumen pengakuan & status | `ar.view` |
| `revenue/create`, `revenue/{id}/edit` | Metode persentase/termin/kontrak selesai | `ar.manage` |
| `revenue/{id}` | Detail, jurnal, validasi kumulatif kontrak | `ar.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Pengakuan Baru** | Form pengakuan | `ar.manage` | — |
| **Ajukan** | Mengajukan persetujuan | `ar.manage` | draft → submitted |
| **Setujui** | Menyetujui | `ap.approve` | submitted → approved |
| **Tolak** | Menolak | `ap.approve` | submitted → rejected |
| **Posting** | Jurnal D piutang belum ditagih / K pendapatan | `ar.manage` | approved → posted |
| **Hapus Dokumen** | Menghapus draft/rejected | `ar.manage` | — |

> Catatan: route persetujuan pengakuan pendapatan memakai permission `ap.approve` (warisan pola
> persetujuan keuangan), bukan `ar.approve`.

---

## 7. Accounting

**Fungsi.** Menjadi inti pembukuan: input jurnal, alur persetujuan, posting ke buku besar, pembalik,
serta tutup buku. Semua laporan memakai jurnal berstatus `posted`.

### 7.1 Jurnal Umum

| Halaman | Isi | Permission |
|---------|-----|------------|
| `journal` | Daftar jurnal, status, total debit/kredit | `journal.view` |
| `journal/create`, `journal/{id}/edit` | Multi-baris, dimensi, lampiran | `journal.create` |
| `journal/{id}` | Detail, riwayat status, lampiran, jurnal pembalik | `journal.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Jurnal Baru** | Form jurnal | `journal.create` | — |
| **Tambah Baris** | Menambah baris debit/kredit | `journal.create` | draft |
| **Simpan** | Validasi debit = kredit, akun `allow_posting`, periode terbuka | `journal.create` | draft |
| **Ajukan** | Mengajukan persetujuan | `journal.submit` | draft → submitted |
| **Setujui** | Menyetujui | `journal.approve` | submitted → approved |
| **Tolak Jurnal** | Menolak dengan alasan | `journal.approve` | submitted → rejected |
| **Posting** | Posting atomik ke buku besar; hard stop anggaran diperiksa | `journal.post` | approved → posted |
| **Buat Pembalik** | Membuat jurnal pembalik; jurnal asal ditandai `reversed` | `journal.reverse` | posted |
| **Ubah** | Mengubah draft/rejected | `journal.create` | — |
| **Hapus Draft** | Menghapus draft/rejected | `journal.create` | — |
| **Unggah/Hapus lampiran** | Bukti transaksi (validasi tipe & ukuran) | `journal.create` | — |
| **Unduh lampiran** | Mengunduh bukti | `journal.view` | — |

### 7.2 Buku Besar

| Halaman | Isi | Permission |
|---------|-----|------------|
| `ledger` | Saldo awal, mutasi, saldo akhir per akun; filter periode/dimensi | `journal.view` |

Tombol: filter akun/periode/dimensi + **Tampilkan**. Tersedia rekap buku besar pembantu per
bidang/divisi/proyek.

### 7.3 Neraca Saldo

| Halaman | Isi | Permission |
|---------|-----|------------|
| `trial-balance` | Saldo awal, mutasi, saldo akhir per akun; mode periode/kumulatif | `journal.view` |

Tombol: **Terapkan** filter dan indikator **Neraca seimbang** (debit = kredit).

### 7.4 Tutup Buku

| Halaman | Isi | Permission |
|---------|-----|------------|
| `closing` | Status periode, riwayat tutup buku, saldo carry-forward | `period.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Sinkronkan Saldo** | Menghitung ulang `account_period_balances` | `period.manage` |
| **Buka Periode** | Membuka kembali periode `closed` dengan alasan | `period.manage` |
| **Kunci** | Mengunci periode secara permanen | `period.manage` |
| **Tutup Buku Tahunan** | Membuat jurnal penutup & menutup tahun buku | `period.manage` |

---

## 8. Aset Tetap

**Fungsi.** Kartu inventaris aset, perolehan, penyusutan multi-metode, mutasi lokasi, penjualan,
dan penghapusan. Perolehan/penyusutan/penjualan membentuk jurnal.

| Halaman | Isi | Permission |
|---------|-----|------------|
| `asset` | Daftar aset, nilai buku, lokasi, status | `asset.view` |
| `asset/create`, `asset/{id}/edit` | Form aset & kategori | `asset.manage` |
| `asset/{id}` | Detail, timeline mutasi, penyusutan, pelepasan | `asset.view` |
| `asset/depreciation` | Draft penyusutan per periode | `asset.view` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Aset Baru** | Form aset | `asset.manage` | — |
| **Simpan Aset** | Menyimpan draft | `asset.manage` | draft |
| **Aktifkan & Catat Jurnal** | Jurnal perolehan, aset aktif | `asset.manage` | draft → aktif |
| **Nonaktifkan** | Menonaktifkan aset | `asset.manage` | aktif → nonaktif |
| **Simpan Mutasi** | Mencatat mutasi lokasi/penanggung jawab | `asset.manage` | — |
| **Catat Penjualan** | Menghitung laba/rugi & jurnal pelepasan | `asset.manage` | aktif → dijual |
| **Hapuskan Aset** | Penghapusan aset | `asset.manage` | — |
| **Proses Penyusutan** | Membuat draft penyusutan periode | `asset.manage` | — |
| **Simpan Draft** | Menyimpan draft penyusutan | `asset.manage` | — |
| **Posting Jurnal** | Posting penyusutan agregat per kategori | `asset.manage` | draft → posted |

---

## 9. Perpajakan

**Fungsi.** Mencatat faktur pajak keluaran/masukan, bukti potong, SSP, penyetoran, pelaporan,
rekap PPN/PPh, dan ekspor e-Faktur CSV.

| Halaman | Isi | Permission |
|---------|-----|------------|
| `tax` | Daftar dokumen pajak & status | `tax.view` |
| `tax/create`, `tax/{id}/edit` | Form dokumen pajak | `tax.manage` |
| `tax/{id}` | Detail, posting, penyetoran, pelaporan | `tax.view` |
| `tax/report` | Rekap PPN/PPh bulanan & status SPT | `tax.view` |
| `tax/efaktur` | Ekspor CSV e-Faktur | `tax.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Dokumen Baru** | Form faktur/bukti potong/SSP | `tax.manage` |
| **Simpan Dokumen** | Menyimpan draft | `tax.manage` |
| **Posting** | Jurnal pajak | `tax.manage` |
| **Setor** | Mencatat penyetoran pajak | `tax.manage` |
| **Tandai Dilaporkan** | Status pelaporan SPT | `tax.manage` |
| **Void** | Membatalkan dokumen | `tax.manage` |
| **Hitung Rekap** | Menghasilkan rekap PPN/PPh | `tax.manage` |
| **Unduh CSV / Unduh e-Faktur CSV** | Ekspor data pajak | `tax.view` |
| **Hapus** | Menghapus draft | `tax.manage` |

---

## 10. Pengadaan & Persediaan

**Fungsi.** Menghubungkan rencana PBJ, purchase order, penerimaan barang, tagihan vendor, dan stok.

### 10.1 Rencana PBJ (baca-saja)

| Halaman | Isi | Permission |
|---------|-----|------------|
| `pbj` | Tab Rencana/Kebutuhan/Penerimaan dari database `ljucoid_pbj` | `procurement.view` |
| `pbj/rencana/{id}` | Detail rencana + item + tautan PO | `procurement.view` |
| `pbj/penerimaan/{id}` | Detail penerimaan + checklist + item | `procurement.view` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Tarik ke PO** | Membuka form PO terisi item PBJ; vendor & COA dipilih manual | `procurement.manage` |
| **Buka PO …** | Menuju PO lokal yang sudah tertaut | `procurement.view` |

### 10.2 Purchase Order

| Halaman | Isi | Permission |
|---------|-----|------------|
| `procurement` | Daftar PO, progres penerimaan, status | `procurement.view` |
| `procurement/create`, `procurement/{id}/edit` | PO multi-baris, vendor, dimensi | `procurement.manage` |
| `procurement/{id}` | Detail, penerimaan, tagihan AP | `procurement.view` |
| `procurement/{id}/terima` | Form penerimaan barang | `procurement.manage` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **PO Baru** | Form PO | `procurement.manage` | draft |
| **Tambah Baris** | Baris barang/jasa | `procurement.manage` | draft |
| **Simpan PO** | Menyimpan draft | `procurement.manage` | draft |
| **Ajukan Persetujuan** | Mengajukan PO | `procurement.manage` | draft → diajukan |
| **Setujui PO** | Menyetujui; membuat komitmen anggaran | `procurement.approve` | diajukan → disetujui |
| **Batalkan** | Membatalkan PO & komitmen | `procurement.approve` | → batal |
| **Terima Barang** | GR, menambah stok, update qty diterima | `procurement.manage` | disetujui → sebagian/selesai |
| **Simpan Penerimaan** | Menyimpan GR | `procurement.manage` | — |
| **Isi Semua Sisa** | Mengisi qty penerimaan penuh | `procurement.manage` | — |
| **Tarik Tagihan AP** | Membuat draft AP dari qty diterima | `procurement.manage` | selesai/sebagian |
| **Hapus Draft** | Menghapus PO draft | `procurement.manage` | — |

### 10.3 Persediaan

| Halaman | Isi | Permission |
|---------|-----|------------|
| `inventory` | Master barang, stok, stok minimum, nilai | `inventory.view` |
| `inventory/item/{id}` | Kartu stok per barang | `inventory.view` |
| `inventory/movements` | Seluruh mutasi stok | `inventory.view` |
| Form barang/masuk/keluar | CRUD barang & transaksi stok | `inventory.manage` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Barang Baru** | Form barang (akun persediaan & beban) | `inventory.manage` |
| **Simpan Barang** | Menyimpan master barang | `inventory.manage` |
| **Catat Barang Masuk** | Menambah stok (rata-rata bergerak) | `inventory.manage` |
| **Simpan Penerimaan** | Menyimpan mutasi masuk | `inventory.manage` |
| **Catat Barang Keluar** | Mengurangi stok + jurnal D beban / K persediaan | `inventory.manage` |
| **Daftar Barang / Semua Kartu Stok** | Navigasi ke daftar/kartu stok | `inventory.view` |

---

## 11. Proyek & Kontrak

**Fungsi.** Portofolio proyek, kontrak bertermin, penagihan termin menjadi draft AR, pengakuan
pendapatan, dan analisis laba/margin proyek.

| Halaman | Isi | Permission |
|---------|-----|------------|
| `project` | KPI portofolio, filter unit, progres, laba/margin | `project.view` |
| `project/{id}` | Profitabilitas, kontrak, tagihan, komposisi biaya | `project.view` |
| `project/contracts` | Daftar kontrak & status | `project.view` |
| `project/contract/{id}` | Detail kontrak & termin | `project.view` |
| Form proyek/kontrak | CRUD proyek & kontrak | `project.manage` |

| Tombol | Efek | Permission | Status |
|--------|------|------------|--------|
| **Proyek Baru / Simpan Proyek** | Membuat master proyek | `project.manage` | — |
| **Kontrak Baru** | Form kontrak | `project.manage` | draft |
| **Tambah Termin** | Menambah termin (persentase/nilai) | `project.manage` | draft |
| **Simpan Kontrak** | Menyimpan kontrak & termin | `project.manage` | draft |
| **Aktifkan Kontrak** | Kontrak dapat ditagih | `project.manage` | draft → aktif |
| **Tandai Selesai** | Menutup kontrak | `project.manage` | aktif → selesai |
| **Batalkan Kontrak** | Membatalkan kontrak | `project.manage` | → batal |
| **Tagih Termin** | Membuat draft invoice AR dari termin | `project.manage` | aktif, termin belum |
| **Modul Pendapatan** | Menuju pengakuan pendapatan | `ar.view` | — |

---

## 12. Laporan Keuangan

**Fungsi.** Menyajikan laporan wajib dan analitis dari jurnal posted, dengan pembanding periode,
Δ%, filter dimensi, cetak A4, dan ekspor.

| Halaman | Isi | Permission |
|---------|-----|------------|
| `report` | Ringkasan & daftar laporan | `report.view` |
| `report/income` | Laba rugi | `report.view` |
| `report/balance-sheet` | Neraca | `report.view` |
| `report/cash-flow` | Arus kas langsung + rekonsiliasi | `report.view` |
| `report/equity` | Perubahan ekuitas | `report.view` |
| `report/project` | Laba rugi per proyek | `report.view` |
| `report/unit-usaha` | Kinerja unit usaha | `report.view` |
| `report/print/{jenis}` | Halaman cetak A4 | `report.view` |
| `report/export/{jenis}` | PDF/XLSX/CSV | `report.export` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Terapkan** | Menerapkan periode & filter dimensi | `report.view` |
| **Cetak** | Membuka halaman cetak A4 (kop, catatan, tanda tangan) | `report.view` |
| **PDF** | Mengunduh PDF | `report.export` |
| **Excel** | Mengunduh XLSX | `report.export` |
| **CSV** | Mengunduh CSV | `report.export` |

---

## 13. System Admin

**Fungsi.** Mengelola pengguna, role, jejak audit, parameter aplikasi, dan cadangan database.

### 13.1 Pengguna & Hak Akses

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/user` | Pengguna SSO, role, status, login terakhir | `user.view` |
| `master/user/{id}/edit` | Penetapan role | `user.manage` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Sinkronkan dari SSO** | Upsert massal dari tabel `users` portal; role/relasi lokal tidak ditimpa | `user.manage` |
| **Hak Akses** | Membuka form role pengguna | `user.manage` |
| **Simpan Hak Akses** | Mengganti role pengguna | `user.manage` |
| **Ikon power** | Mengaktifkan/menonaktifkan pengguna | `user.manage` |

### 13.2 Role & Permission

| Halaman | Isi | Permission |
|---------|-----|------------|
| `master/role` | Matriks role × permission | `role.manage` |

Tombol **Simpan Permission** menyimpan perubahan matriks; perubahan dicatat sebagai `update` modul `role`.

### 13.3 Audit Trail

| Halaman | Isi | Permission |
|---------|-----|------------|
| `system/audit` | Waktu, pengguna, aksi, modul, referensi, deskripsi, diff | `audit.view` |

Tombol **Terapkan** memfilter modul/aksi/pengguna/tanggal. Tidak ada aksi ubah/hapus pada audit.

### 13.4 Pengaturan

| Grup | Contoh parameter |
|------|------------------|
| Identitas Perusahaan | nama, alamat, NPWP, logo, avatar base URL |
| Kebijakan Keuangan | mata uang, bulan awal tahun buku |
| Kontrol Anggaran | `budget_alert_percent`, `budget_hard_stop` |
| Persetujuan | SLA approval |
| Akuntansi & Periode | wajib lampiran, kunci setelah tutup buku |
| Laporan & Cetak | ukuran kertas |
| Sistem | versi aplikasi, retensi cadangan |

Tombol **Simpan Pengaturan** menyimpan perubahan dan mencatat diff `update` modul `settings`.

### 13.5 Cadangan Database

| Halaman | Isi | Permission |
|---------|-----|------------|
| `system/backup` | Ringkasan cadangan, form pembuatan, riwayat | `settings.manage` |

| Tombol | Efek | Permission |
|--------|------|------------|
| **Buat Cadangan Sekarang** | Dump SQL ke `storage/backups`, retensi otomatis | `settings.manage` |
| **Unduh** | Mengunduh file melalui controller (file `.sql` tidak dapat diakses langsung) | `settings.manage` |
| **Hapus** | Menghapus file cadangan | `settings.manage` |
| CLI `php bin/backup.php` | Cadangan dari cron, ringkasan ke stdout, exit code 0/1 | — |

---

## 14. Profil & Autentikasi

| Halaman | Isi | Tombol |
|---------|-----|--------|
| `profile` | Data kepegawaian SSO, role, permission, 10 aktivitas terakhir, info sesi | **Sinkronkan Ulang dari SSO**, **Keluar** |
| `login` | Hanya aktif bila `app.env=local` dan `sso.dev_login=true` | Pilih pengguna |
| `logout` | Menghapus sesi; kembali ke portal SSO di produksi | — |

**Sinkronkan Ulang dari SSO** mengosongkan `synced_at` pengguna agar data profil ditarik ulang pada
request berikutnya.

---

## 15. Pola tombol lintas modul

| Tombol | Arti umum | Efek khas |
|--------|-----------|-----------|
| **Simpan / Simpan …** | Menyimpan draft | Validasi field & aturan bisnis; belum membentuk jurnal |
| **Ajukan / Ajukan Persetujuan** | Memulai alur approval | Status → submitted; muncul di Approval Center |
| **Setujui** | Keputusan pejabat | Status → approved; modul dapat posting |
| **Tolak** | Keputusan negatif | Status → rejected; alasan tersimpan |
| **Kembalikan** | Meminta perbaikan | Kembali ke pemohon |
| **Posting** | Finalisasi akuntansi | Status → posted; jurnal & saldo diperbarui |
| **Batalkan / Void** | Membatalkan dokumen | Status batal; jurnal pembalik bila perlu |
| **Catat Pembayaran / Penerimaan** | Realisasi kas | Sisa berkurang; jurnal kas/bank |
| **Cetak / PDF / Excel / CSV** | Keluaran laporan | Tidak mengubah data |
| **Aktif/Nonaktif** | Mengubah status master | Tidak menghapus data historis |
| **Hapus** | Menghapus draft/rejected | Dokumen posted tidak dapat dihapus |

## 16. Guardrail penting

1. **Periode tertutup/terkunci** memblokir posting dan pembuatan transaksi baru pada tanggal tersebut.
2. **Alur persetujuan** wajib dilalui sebelum posting pada modul yang memiliki `approve`.
3. **Hard stop anggaran** hanya memeriksa baris **beban** pada `JournalService` (jurnal otomatis dan
   posting manual); jurnal tutup buku dan komitmen PO tidak termasuk.
4. **Satu rencana PBJ hanya dapat ditarik sekali** menjadi PO (`purchase_orders.pbj_plan_id` unique).
5. **Dokumen posted bersifat immutable**; koreksi dilakukan melalui jurnal pembalik atau void sesuai modul.
6. **Sinkronisasi pengguna** tidak menimpa role atau relasi bidang/divisi yang sudah diisi lokal.
7. **Integrasi PBJ bersifat baca-saja**; aplikasi tidak menulis ke `ljucoid_pbj`.

---

*Dokumen ini diperbarui bersama Tahap 10. Untuk rincian aktivitas per peran dan kode audit, lihat
[`aktivitas-pengguna.md`](aktivitas-pengguna.md).*
