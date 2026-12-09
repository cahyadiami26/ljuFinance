# Daftar Aktivitas Pengguna

Dokumen ini memetakan **aktivitas/aksi pengguna** yang menjalankan fungsi pada setiap modul:
siapa yang melakukannya, tombol/menu yang dipakai, permission yang diperiksa, dampak terhadap status
dokumen, dan apakah aktivitas tersebut tercatat di Audit Trail.

- Rujukan menu & tombol: [`modul-dan-fungsi.md`](modul-dan-fungsi.md)
- Rujukan alur pemakaian: [`panduan-pengguna.md`](panduan-pengguna.md)

## 1. Cara membaca dokumen ini

| Kolom | Arti |
|-------|------|
| **Aktivitas** | Tindakan nyata pengguna (kata kerja) |
| **Menu / Tombol** | Lokasi dan label tombol di aplikasi |
| **Izin** | Permission minimum yang diperiksa server |
| **Dampak** | Perubahan status/data yang terjadi |
| **Audit** | Kode aksi + modul pada `app_audit_logs`, atau `—` bila tidak diaudit |

Catatan penting:

- **Pengajuan (`Ajukan`)** pada modul kas, uang muka, biaya, AP, AR, jurnal, dan pendapatan **tidak
  menulis audit**; jejaknya ada pada kolom `submitted_by`/`submitted_at` dan status `submitted`.
  Pengajuan PO **diaudit** sebagai `submit` modul `procurement.po`.
- **Persetujuan langsung dari modul** (tombol Setujui/Tolak di halaman dokumen) umumnya hanya
  mengubah status dan **tidak menulis audit modul**, kecuali PO dan kontrak. Persetujuan melalui
  **Approval Center** selalu menulis audit modul `approval` (`approve`/`reject`/`update`).
- **Posting, pembayaran, penerimaan, penjualan, penghapusan, penutupan periode, dan ekspor** selalu
  diaudit.
- Semua aksi tulis memerlukan sesi login aktif dan token CSRF yang valid.

## 2. Peran dan aktivitas yang melekat

Bersumber dari `database/seed/01_reference.sql`. Permission di luar daftar ini tidak dimiliki role
tersebut; `super_admin` memiliki seluruh permission.

| Role | Level | Aktivitas utama yang didukung |
|------|-------|-------------------------------|
| `super_admin` | 1 | Semua aktivitas, termasuk pengguna, role, pengaturan, cadangan, audit |
| `dirut` | 2 | Dashboard, laporan & ekspor, persetujuan melalui Approval Center (`approval.act`), persetujuan kas, monitoring seluruh modul, audit |
| `dirops` | 3 | Persetujuan operasional: kas, uang muka, biaya, AP, PO, kontrak; pengelolaan PO, inventori, proyek |
| `kabid_keuangan` | 3 | Seluruh siklus keuangan: jurnal (buat–posting–pembalik), kas, AP/AR, anggaran, aset, pajak, tutup buku, approval, user view, audit |
| `staff_accounting` | 5 | Input & posting jurnal, pembalik, posting kas, aset & penyusutan, pajak, laporan, audit |
| `staff_finance` | 5 | Kas & bank, uang muka (termasuk persetujuan), biaya, AP/AR & pembayaran, PO, laporan |
| `kepala_divisi` | 4 | Usulan & monitoring anggaran divisi, pengajuan biaya/uang muka, monitoring proyek & pengadaan |
| `kepala_bidang` | 4 | Usulan & persetujuan anggaran bidang, pengajuan biaya/uang muka, persetujuan via Approval Center |
| `auditor` | 4 | Baca seluruh modul, ekspor laporan, audit trail — tanpa aksi tulis |

### 2.1 Matriks ringkas role × aksi

`✓` = diizinkan seed; `–` = tidak diizinkan.

| Aksi | super | dirut | dirops | kabid_keu | staff_acc | staff_fin | ka_div | ka_bid | auditor |
|------|:-----:|:-----:|:------:|:---------:|:---------:|:---------:|:------:|:------:|:-------:|
| Lihat dashboard | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Lihat & ekspor laporan | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | view | view | ✓ |
| Buat jurnal | ✓ | – | – | ✓ | ✓ | ✓ | – | – | – |
| Setujui jurnal | ✓ | – | – | ✓ | – | – | – | – | – |
| Posting jurnal | ✓ | – | – | ✓ | ✓ | – | – | – | – |
| Buat kas/bank | ✓ | – | – | ✓ | – | ✓ | – | – | – |
| Setujui kas | ✓ | ✓ | ✓ | ✓ | – | – | – | – | – |
| Posting kas | ✓ | – | – | ✓ | ✓ | ✓ | – | – | – |
| Buat & cairkan uang muka | ✓ | – | – | ✓ | – | ✓ | ✓ | ✓ | – |
| Setujui uang muka | ✓ | – | ✓ | ✓ | – | ✓ | – | – | – |
| Buat biaya | ✓ | – | – | ✓ | – | ✓ | ✓ | ✓ | – |
| Setujui biaya | ✓ | – | ✓ | ✓ | – | – | – | – | – |
| Buat/posting AP & AR | ✓ | – | – | ✓ | view | ✓ | – | – | – |
| Bayar AP | ✓ | – | – | ✓ | – | ✓ | – | – | – |
| Susun & ajukan RKAP | ✓ | – | – | ✓ | – | – | ✓ | ✓ | – |
| Setujui/aktifkan RKAP | ✓ | – | – | ✓ | – | – | – | ✓ | – |
| Kelola PO | ✓ | – | ✓ | ✓ | – | ✓ | – | – | – |
| Setujui PO | ✓ | – | ✓ | ✓ | – | – | – | – | – |
| Kelola inventori | ✓ | – | ✓ | ✓ | ✓ | – | – | – | – |
| Kelola proyek & kontrak | ✓ | – | ✓ | ✓ | – | – | – | – | – |
| Kelola aset | ✓ | – | – | ✓ | ✓ | – | – | – | – |
| Kelola pajak | ✓ | – | – | ✓ | ✓ | – | – | – | – |
| Tutup/kunci periode | ✓ | – | – | ✓ | – | – | – | – | – |
| Approval Center (aksi) | ✓ | ✓ | ✓ | ✓ | – | – | – | ✓ | – |
| Kelola pengguna | ✓ | – | – | – | – | – | – | – | – |
| Kelola role | ✓ | – | – | – | – | – | – | – | – |
| Pengaturan & cadangan | ✓ | – | – | – | – | – | – | – | – |
| Audit trail | ✓ | ✓ | – | ✓ | ✓ | – | – | – | ✓ |

> `dirut` tidak memiliki `budget.approve`, `journal.approve`, atau `ap.approve`; keputusan akhir
> dilakukan lewat **Approval Center** (`approval.act`) yang menyinkronkan status modul.

---

## 3. Aktivitas harian per peran

### 3.1 Staff Finance — operasional kas & tagihan

| # | Aktivitas | Menu / Tombol | Izin | Dampak | Audit |
|---|-----------|---------------|------|--------|-------|
| 1 | Masuk aplikasi | Portal SSO → `login` (lokal) | — | Sesi terbentuk, `last_login_at` diperbarui | `login` / `auth` |
| 2 | Memeriksa posisi kas & antrean | Dashboard → **Segarkan Data** | `dashboard.view` | Agregat dimuat ulang | `refresh` / `dashboard` |
| 3 | Mencatat kas keluar | Kas & Bank → **Transaksi Baru** → **Simpan** | `cash.manage` | Draft KM dibuat | `create` / `cash` |
| 4 | Mengajukan kas keluar | `cash/{id}` → **Ajukan** | `cash.manage` | draft → submitted | — |
| 5 | Mencetak/mengunggah bukti | Form kas → unggah lampiran | `cash.manage` | Lampiran tersimpan | `create` / `cash` (dokumen) |
| 6 | Memantau persetujuan | Approval Center / detail kas | `cash.view` | — | — |
| 7 | Posting kas setelah disetujui | `cash/{id}` → **Posting** | `cash.post` | Jurnal terbentuk, saldo bank berubah | `post` / `cash` |
| 8 | Mencatat tagihan vendor | Hutang → **Tagihan Baru** → **Simpan Tagihan** | `ap.manage` | Draft AP | `create` / `ap` |
| 9 | Mengajukan & posting AP | **Ajukan** → **Posting** | `ap.manage` | submitted → approved → posted | `post` / `ap` |
| 10 | Membayar tagihan | `ap/{id}` → **Catat Pembayaran** | `ap.pay` | posted → partial/paid, jurnal bank | `pay` / `ap` |
| 11 | Menerima pembayaran pelanggan | `ar/{id}` → **Catat Penerimaan** | `ar.manage` | posted → partial/paid | `pay` / `ar` |
| 12 | Mencairkan uang muka | Uang Muka → **Cairkan Dana** | `advance.manage` | approved → cair | `update` / `advance` |
| 13 | Menyelesaikan uang muka | `advance/{id}` → **Selesaikan** | `advance.manage` | → selesai | `update` / `advance` |
| 14 | Membuat PO dari kebutuhan | PBJ / PO → **Tarik ke PO** → **Simpan PO** | `procurement.manage` | Draft PO | `create` / `procurement.po` |
| 15 | Menerima barang | `procurement/{id}` → **Terima Barang** → **Simpan Penerimaan** | `procurement.manage` | Stok bertambah, qty diterima | `receive` / `procurement.po` |
| 16 | Menarik tagihan dari PO | `procurement/{id}` → **Tarik Tagihan AP** | `procurement.manage` | Draft AP baru | `create` / `ap` |
| 17 | Mencatat biaya operasional | Pengajuan Biaya → **Pengajuan Baru** → **Ajukan** | `expense.manage` | Draft → submitted | — |
| 18 | Membayar biaya disetujui | `expense/{id}` → **Bayar** | `expense.manage` | approved → dibayar | `pay` / `expense` |
| 19 | Merekonsiliasi bank | Rekonsiliasi → **Rekonsiliasi Baru** → **Simpan Penandaan** → **Selesaikan** | `cash.manage` | Draft → selesai | `create`/`update` / `reconciliation` |

### 3.2 Staff Accounting — pembukuan & pelaporan

| # | Aktivitas | Menu / Tombol | Izin | Dampak | Audit |
|---|-----------|---------------|------|--------|-------|
| 1 | Memeriksa jurnal masuk | Jurnal Umum → filter **Terapkan** | `journal.view` | — | — |
| 2 | Membuat jurnal manual | **Jurnal Baru** → **Tambah Baris** → **Simpan** | `journal.create` | Draft balance divalidasi | `create` / `journal` |
| 3 | Melampirkan bukti | Detail jurnal → unggah lampiran | `journal.create` | Lampiran tersimpan | `create` / `journal.attachment` |
| 4 | Mengajukan jurnal | **Ajukan** | `journal.submit` | draft → submitted | — |
| 5 | Meninjau & menyetujui | **Setujui** / **Tolak Jurnal** | `journal.approve` | submitted → approved/rejected | — (modul) |
| 6 | Posting jurnal | **Posting** | `journal.post` | Buku besar & saldo periode diperbarui | `post` / `journal` |
| 7 | Membuat pembalik | **Buat Pembalik** | `journal.reverse` | Jurnal baru; asal `reversed` | `reverse` / `journal` |
| 8 | Memeriksa buku besar | Buku Besar → **Tampilkan** | `journal.view` | — | — |
| 9 | Memeriksa keseimbangan | Neraca Saldo → **Terapkan** | `journal.view` | — | — |
| 10 | Memeriksa AP/AR (posting dilakukan Staff Finance/Kabid) | Menu AP/AR | `ap.view` / `ar.view` | — | — |
| 11 | Mengakui pendapatan | Pendapatan → **Posting** | `ar.manage` | Jurnal pendapatan | `post` / `revenue` |
| 12 | Menjalankan penyusutan | Aset → Penyusutan → **Proses Penyusutan** → **Posting Jurnal** | `asset.manage` | Draft → posted | `post` / `asset` |
| 13 | Mencatat dokumen pajak | Pajak → **Dokumen Baru** → **Posting** | `tax.manage` | Draft → posted | `create`, `post` / `tax` |
| 14 | Menandai SPT dilaporkan | Pajak → **Tandai Dilaporkan** | `tax.manage` | Status pelaporan | `report` / `tax` |
| 15 | Mengekspor e-Faktur | Pajak → **Unduh e-Faktur CSV** | `tax.view` | File CSV | `export` / `tax` |
| 16 | Menyiapkan tutup buku | Tutup Buku → **Sinkronkan Saldo** | `period.manage` | Saldo periode dihitung ulang | `update` / `period` |
| 17 | Menutup bulan | **Tutup Buku** (dialog + catatan) | `period.manage` | open → closed | `close` / `period` |
| 18 | Mengunci periode | **Kunci** | `period.manage` | closed → locked | `close` / `period` |
| 19 | Menutup tahun buku | **Tutup Buku Tahunan** | `period.manage` | Jurnal penutup, tahun tertutup | `close` / `period` |
| 20 | Mencetak laporan | Laporan → **Cetak** | `report.view` | Halaman cetak | — |
| 21 | Mengunduh laporan | **PDF / Excel / CSV** | `report.export` | File laporan | `export` / `report` |

### 3.3 Kepala Divisi / Kepala Bidang — perencanaan & pengajuan

| # | Aktivitas | Menu / Tombol | Izin | Dampak | Audit |
|---|-----------|---------------|------|--------|-------|
| 1 | Melihat pagu divisi | Monitoring Realisasi | `budget.view` | — | — |
| 2 | Menyusun usulan RKAP | RKAP → **RKAP Baru** → **Tambah Baris** → **Simpan RKAP** | `budget.manage` | Draft | `create` / `budget` |
| 3 | Mengajukan RKAP | **Ajukan** | `budget.manage` | draft → submitted | — |
| 4 | Menyetujui RKAP (kepala bidang) | **Setujui** | `budget.approve` | submitted → approved | — |
| 5 | Mengajukan biaya divisi | Pengajuan Biaya → **Pengajuan Baru** → **Ajukan** | `expense.manage` | Draft → submitted | `create` / `expense` |
| 6 | Mengajukan uang muka | Uang Muka → **Pengajuan Baru** → **Ajukan** | `advance.manage` | Draft → submitted | `create` / `advance` |
| 7 | Memantau proyek | Portofolio Proyek | `project.view` | — | — |
| 8 | Memantau pengadaan | Purchase Order / Rencana PBJ | `procurement.view` | — | — |
| 9 | Menyetujui lewat antrean | Approval Center → **Setujui/Tolak** | `approval.act` | Status modul tersinkron | `approve`/`reject` / `approval` |

### 3.4 Direksi — persetujuan & pengawasan

| # | Aktivitas | Menu / Tombol | Izin | Dampak | Audit |
|---|-----------|---------------|------|--------|-------|
| 1 | Melihat ringkasan | Dashboard | `dashboard.view` | — | — |
| 2 | Membuka antrean | Approval Center | `approval.view` | — | — |
| 3 | Menyetujui dokumen | Detail approval → **Setujui** | `approval.act` | Status modul → approved | `approve` / `approval` |
| 4 | Menolak dokumen | **Tolak** + alasan | `approval.act` | Status modul → rejected | `reject` / `approval` |
| 5 | Mengembalikan dokumen | **Kembalikan** | `approval.act` | Kembali ke pemohon | `update` / `approval` |
| 6 | Mendelegasikan | Delegasi → **Simpan Delegasi** | `approval.act` | Delegasi aktif | `create` / `approval` |
| 7 | Menyetujui kas | Detail kas → **Setujui** | `cash.approve` | submitted → approved | — |
| 8 | Meninjau laporan | Laporan → **PDF/Excel** | `report.export` | File laporan | `export` / `report` |
| 9 | Memeriksa jejak | Audit Trail → filter | `audit.view` | — | — |

### 3.5 Auditor internal — pemeriksaan

| # | Aktivitas | Menu / Tombol | Izin | Dampak | Audit |
|---|-----------|---------------|------|--------|-------|
| 1 | Menelusuri aktivitas | Audit Trail → **Terapkan** (modul/aksi/pengguna/tanggal) | `audit.view` | — | — |
| 2 | Melihat dokumen sumber | Jurnal/Kas/AP/AR/Aset/Pajak (read-only) | `*.view` | — | — |
| 3 | Membandingkan laporan | Laporan periode A vs B | `report.view` | — | — |
| 4 | Mengunduh bukti | **PDF / Excel / CSV** | `report.export` | File | `export` / `report` |
| 5 | Memeriksa perubahan master | Audit filter modul `master.*`, `coa`, `period` | `audit.view` | — | — |

> Auditor tidak memiliki permission `manage/approve/post`, sehingga tidak ada tombol aksi tulis
> yang dirender untuk role ini.

### 3.6 Super Administrator — konfigurasi sistem

| # | Aktivitas | Menu / Tombol | Izin | Dampak | Audit |
|---|-----------|---------------|------|--------|-------|
| 1 | Menyinkronkan pengguna SSO | Pengguna → **Sinkronkan dari SSO** | `user.manage` | Upsert pengguna baru | `sync` / `user` |
| 2 | Menetapkan role | Pengguna → **Hak Akses** → **Simpan Hak Akses** | `user.manage` | Role pengguna berubah | `update` / `user` |
| 3 | Menonaktifkan pengguna | Ikon power | `user.manage` | `is_active = 0` | `update` / `user` |
| 4 | Mengubah matriks role | Role & Permission → **Simpan Permission** | `role.manage` | Permission role berubah | `update` / `role` |
| 5 | Mengubah parameter | Pengaturan → **Simpan Pengaturan** | `settings.manage` | Nilai `app_settings` berubah | `update` / `settings` |
| 6 | Membuat cadangan | Cadangan → **Buat Cadangan Sekarang** | `settings.manage` | File `.sql` baru | `create` / `system.backup` |
| 7 | Mengunduh cadangan | **Unduh** | `settings.manage` | File terunduh | `export` / `system.backup` |
| 8 | Menghapus cadangan | **Hapus** | `settings.manage` | File terhapus | `delete` / `system.backup` |
| 9 | Menutup periode darurat | Periode Akuntansi → ubah status | `period.manage` | Status periode | `update` / `period` |

---

## 4. Aktivitas per modul (katalog lengkap)

### 4.1 Autentikasi & profil

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Login SSO / login lokal | `login` | — | `login` / `auth` |
| Logout | **Keluar** | login | `logout`? tidak diaudit |
| Melihat profil & permission | `profile` | login | — |
| Sinkron ulang data SSO | **Sinkronkan Ulang dari SSO** | login | — |
| Kembali ke portal utama LJU | **Back to LJU Dashboard** | login | — |

### 4.2 Dashboard

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat KPI & aging | `dashboard` | `dashboard.view` | — |
| Menyegarkan agregat | **Segarkan Data** | `dashboard.view` | `refresh` / `dashboard` |
| Melompat ke approval | **Setujui** | `approval.view` | — |
| Melompat ke rekening baru | **Tambah rekening** | `master.manage` | — |

### 4.3 Master data & COA

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat daftar master | menu Master Data | `master.view` / `coa.view` / `period.view` / `project.view` | — |
| Menambah master | **Tambah …** → **Simpan** | `master.manage` (COA: `coa.manage`, proyek: `project.manage`) | `create` / `master.<key>`, `coa`, `master.project` |
| Mengubah master | **Ubah** → **Simpan** | idem | `update` / idem |
| Menonaktifkan master | **Aktif/Nonaktif** | idem | `update` / idem |
| Menghapus master | **Hapus** (bila tersedia) | idem | `delete` / idem |
| Mengubah status periode | dropdown status → **Simpan** | `period.manage` | `update` / `period` |

Master yang memakai pola ini: `bidang`, `divisi`, `business-unit`, `cost-center`, `partner`,
`project`, `bank-account`. COA memakai controller/audit sendiri.

### 4.4 Anggaran

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat RKAP & monitoring | `budget`, `budget/monitoring`, `budget/commitments` | `budget.view` | — |
| Membuat RKAP | **RKAP Baru** → **Simpan RKAP** | `budget.manage` | `create` / `budget` |
| Mengubah baris | **Tambah Baris** / **Ubah** | `budget.manage` | `update` / `budget` |
| Mengajukan | **Ajukan** | `budget.manage` | — |
| Menyetujui / menolak | **Setujui** / **Tolak** | `budget.approve` | `reject` / `budget` (tolak); setujui — |
| Mengaktifkan versi | **Aktifkan** | `budget.approve` | `activate` / `budget` |
| Revisi versi | **Buat Revisi** | `budget.manage` | `create` / `budget` |
| Mengarsipkan | **Arsipkan** | `budget.approve` | `update` / `budget` |
| Menghapus draft | **Hapus** | `budget.manage` | `delete` / `budget` |
| Mencatat komitmen | **Catat Komitmen** → **Simpan Komitmen** | `budget.manage` | `create` / `budget` |
| Mengubah status komitmen | dropdown → simpan | `budget.manage` | `update` / `budget` |

### 4.5 Kas & bank

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat transaksi | `cash` | `cash.view` | — |
| Membuat KM/KK/transfer | **Transaksi Baru** → **Simpan** | `cash.manage` | `create` / `cash` |
| Mengubah draft | **Ubah** | `cash.manage` | `update` / `cash` |
| Mengajukan | **Ajukan** | `cash.manage` | — |
| Menyetujui | **Setujui** | `cash.approve` | — |
| Menolak | **Tolak** | `cash.approve` | `reject` / `cash` |
| Posting | **Posting** | `cash.post` | `post` / `cash` |
| Menghapus draft | **Hapus** | `cash.manage` | `delete` / `cash` |

### 4.6 Uang muka

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Membuat pengajuan | **Pengajuan Baru** → **Simpan** | `advance.manage` | `create` / `advance` |
| Mengajukan | **Ajukan** | `advance.manage` | — |
| Menyetujui / menolak | **Setujui** / **Tolak** | `advance.approve` | tolak: `reject` / `advance`; setujui — |
| Mencairkan | **Cairkan Dana** | `advance.manage` | `update` / `advance` |
| Mengisi pertanggungjawaban | **Tambah Rincian** → **Simpan Rincian** | `advance.manage` | `update` / `advance` |
| Menyelesaikan | **Selesaikan** | `advance.manage` | `update` / `advance` |
| Menghapus | **Hapus Pengajuan** | `advance.manage` | `delete` / `advance` |

### 4.7 Pengajuan biaya

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Membuat pengajuan | **Pengajuan Baru** → **Simpan** | `expense.manage` | `create` / `expense` |
| Mengajukan | **Ajukan** | `expense.manage` | — |
| Menyetujui / menolak | **Setujui** / **Tolak** | `expense.approve` | tolak: `reject` / `expense` |
| Membayar | **Bayar** | `expense.manage` | `pay` / `expense` |
| Menghapus | **Hapus Pengajuan** | `expense.manage` | `delete` / `expense` |

### 4.8 AP / AR / pendapatan

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Membuat tagihan/invoice | **Tagihan Baru** / **Invoice Baru** → simpan | `ap.manage` / `ar.manage` | `create` / `ap`,`ar` |
| Mengajukan | **Ajukan** | idem | — |
| Menyetujui | **Setujui** | `ap.approve` / `ar.approve` | — |
| Menolak | **Tolak** | idem | `reject` / `ap`,`ar` |
| Posting | **Posting** | `ap.manage` / `ar.manage` | `post` / `ap`,`ar` |
| Membayar AP | **Catat Pembayaran** | `ap.pay` | `pay` / `ap` |
| Menerima AR | **Catat Penerimaan** | `ar.manage` | `pay` / `ar` |
| Mengakui pendapatan | Pendapatan → **Posting** | `ar.manage` | `post` / `revenue` |
| Menolak pendapatan | **Tolak** | `ar.approve` | `reject` / `revenue` |

### 4.9 Jurnal, buku besar, neraca saldo

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Membuat jurnal | **Jurnal Baru** → **Simpan** | `journal.create` | `create` / `journal` |
| Mengubah draft | **Ubah** → **Simpan** | `journal.create` | `update` / `journal` |
| Mengajukan | **Ajukan** | `journal.submit` | — |
| Menyetujui / menolak | **Setujui** / **Tolak Jurnal** | `journal.approve` | — |
| Posting | **Posting** | `journal.post` | `post` / `journal` |
| Membalik | **Buat Pembalik** | `journal.reverse` | `reverse` / `journal` |
| Mengunggah lampiran | form lampiran | `journal.create` | `create` / `journal.attachment` |
| Menghapus lampiran | ikon hapus | `journal.create` | `delete` / `journal.attachment` |
| Menghapus draft | **Hapus Draft** | `journal.create` | `delete` / `journal` |
| Melihat buku besar | `ledger` → **Tampilkan** | `journal.view` | — |
| Melihat neraca saldo | `trial-balance` → **Terapkan** | `journal.view` | — |

### 4.10 Tutup buku

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Sinkron saldo periode | **Sinkronkan Saldo** | `period.manage` | `update` / `period` |
| Tutup bulan | **Tutup Buku** + catatan | `period.manage` | `close` / `period` |
| Kunci periode | **Kunci** | `period.manage` | `close` / `period` |
| Buka kembali | **Buka Periode** + alasan | `period.manage` | `update` / `period` |
| Tutup tahun | **Tutup Buku Tahunan** | `period.manage` | `close` / `period` |

### 4.11 Aset tetap

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Mendaftarkan aset | **Aset Baru** → **Simpan Aset** | `asset.manage` | `create` / `asset` |
| Mengaktifkan & jurnal perolehan | **Aktifkan & Catat Jurnal** | `asset.manage` | `activate` / `asset` |
| Mengubah aset | **Ubah** → simpan | `asset.manage` | `update` / `asset` |
| Mutasi lokasi | **Simpan Mutasi** | `asset.manage` | `update` / `asset` |
| Menjual | **Catat Penjualan** | `asset.manage` | `sell` / `asset` |
| Menghapuskan | **Hapuskan Aset** | `asset.manage` | `dispose` / `asset` |
| Menonaktifkan | **Nonaktifkan** | `asset.manage` | `update` / `asset` |
| Menyusun draft penyusutan | **Proses Penyusutan** → **Simpan Draft** | `asset.manage` | `create`/`update` / `asset` |
| Posting penyusutan | **Posting Jurnal** | `asset.manage` | `post` / `asset` |

### 4.12 Pajak

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Membuat dokumen | **Dokumen Baru** → simpan | `tax.manage` | `create` / `tax` |
| Mengubah dokumen | **Ubah** | `tax.manage` | `update` / `tax` |
| Posting | **Posting** | `tax.manage` | `post` / `tax` |
| Menyetor | **Setor** | `tax.manage` | `post` / `tax` |
| Menandai lapor | **Tandai Dilaporkan** | `tax.manage` | `report` / `tax` |
| Void | **Void** | `tax.manage` | `void` / `tax` |
| Rekap SPT | **Hitung Rekap** | `tax.manage` | — |
| Ekspor | **Unduh CSV** / **Unduh e-Faktur CSV** | `tax.view` | `export` / `tax` |

### 4.13 Pengadaan & persediaan

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat rencana PBJ | `pbj` tab Rencana | `procurement.view` | — |
| Menarik rencana ke PO | **Tarik ke PO** | `procurement.manage` | `create` / `procurement.po` |
| Membuat PO | **PO Baru** → **Simpan PO** | `procurement.manage` | `create` / `procurement.po` |
| Mengajukan PO | **Ajukan Persetujuan** | `procurement.manage` | `submit` / `procurement.po` |
| Menyetujui / menolak PO | **Setujui PO** / **Batalkan** | `procurement.approve` | `approve`/`reject` / `procurement.po` |
| Menerima barang | **Terima Barang** → **Simpan Penerimaan** | `procurement.manage` | `receive` / `procurement.po` |
| Menarik tagihan AP | **Tarik Tagihan AP** | `procurement.manage` | `create` / `ap` |
| Master barang | **Barang Baru** → **Simpan Barang** | `inventory.manage` | `create` / `inventory.item` |
| Barang masuk | **Catat Barang Masuk** → simpan | `inventory.manage` | `create` / `inventory.movement` |
| Barang keluar | **Catat Barang Keluar** | `inventory.manage` | `create` / `inventory.movement` |
| Melihat kartu stok | `inventory/movements` | `inventory.view` | — |

### 4.14 Proyek & kontrak

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat portofolio | `project`, `project/{id}` | `project.view` | — |
| Membuat proyek | **Proyek Baru** → **Simpan Proyek** | `project.manage` | `create` / `master.project` |
| Mengubah proyek | **Ubah** | `project.manage` | `update` / `master.project` |
| Membuat kontrak | **Kontrak Baru** → **Simpan Kontrak** | `project.manage` | `create` / `project.contract` |
| Menambah termin | **Tambah Termin** | `project.manage` | `update` / `project.contract` |
| Mengaktifkan kontrak | **Aktifkan Kontrak** | `project.manage` | `approve` / `project.contract` |
| Menandai selesai | **Tandai Selesai** | `project.manage` | `update` / `project.contract` |
| Membatalkan | **Batalkan Kontrak** | `project.manage` | `update` / `project.contract` |
| Menagih termin | **Tagih Termin** | `project.manage` | `create` / `project.contract` (draft AR) |

### 4.15 Laporan

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Memilih laporan | `report` | `report.view` | — |
| Menerapkan filter | **Terapkan** | `report.view` | — |
| Mencetak | **Cetak** | `report.view` | — |
| Mengekspor | **PDF / Excel / CSV** | `report.export` | `export` / `report` |

### 4.16 Approval Center

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Melihat antrean & SLA | `approval` | `approval.view` | — |
| Menyetujui | **Setujui** | `approval.act` | `approve` / `approval` |
| Menolak | **Tolak** + alasan | `approval.act` | `reject` / `approval` |
| Mengembalikan | **Kembalikan** | `approval.act` | `update` / `approval` |
| Membatalkan permintaan | **Batalkan** | `approval.act` | `update` / `approval` |
| Membuat delegasi | **Simpan Delegasi** | `approval.act` | `create` / `approval` |
| Menutup delegasi | **Tutup** | `approval.act` | `update` / `approval` |

### 4.17 Administrasi sistem

| Aktivitas | Menu / Tombol | Izin | Audit |
|-----------|---------------|------|-------|
| Sinkron pengguna SSO | **Sinkronkan dari SSO** | `user.manage` | `sync` / `user` |
| Mengatur role pengguna | **Hak Akses** → **Simpan Hak Akses** | `user.manage` | `update` / `user` |
| Aktivasi pengguna | ikon power | `user.manage` | `update` / `user` |
| Mengubah permission role | **Simpan Permission** | `role.manage` | `update` / `role` |
| Menyimpan pengaturan | **Simpan Pengaturan** | `settings.manage` | `update` / `settings` |
| Membuat cadangan | **Buat Cadangan Sekarang** | `settings.manage` | `create` / `system.backup` |
| Mengunduh cadangan | **Unduh** | `settings.manage` | `export` / `system.backup` |
| Menghapus cadangan | **Hapus** | `settings.manage` | `delete` / `system.backup` |
| Membaca audit | `system/audit` → **Terapkan** | `audit.view` | — |

---

## 5. Alur aktivitas lintas modul (end-to-end)

### 5.1 Siklus pengadaan → pembayaran

1. **Perencana** melihat kebutuhan pada `pbj` → **Tarik ke PO**.
2. **Staff Finance** melengkapi vendor, harga, COA → **Simpan PO** → **Ajukan Persetujuan**
   (`submit` / `procurement.po`).
3. **Dirops/Kabid** → **Setujui PO** (`approve`); komitmen anggaran terbentuk.
4. **Staff Finance** → **Terima Barang** (`receive`); stok bertambah.
5. **Staff Finance** → **Tarik Tagihan AP** (`create` / `ap`).
6. **Kabid** → **Posting** AP (`post`); **Staff Finance** → **Catat Pembayaran** (`pay`).
7. Pembayaran membentuk jurnal kas/bank; saldo rekening dan aging AP berubah.
8. **Staff Accounting** memeriksa Buku Besar/Neraca Saldo; laporan AP aging & arus kas diperbarui.

### 5.2 Siklus biaya & uang muka

1. **Kepala Divisi** membuat **Pengajuan Biaya** atau **Uang Muka** → **Ajukan**.
2. **Approval Center** menampilkan antrean; **Dirops/Kabid** → **Setujui** (`approve` / `approval`).
3. **Staff Finance** mencairkan uang muka → **Cairkan Dana**.
4. Pemohon mengisi rincian → **Simpan Rincian**; **Selesaikan** menutup sisa.
5. Pengajuan biaya dibayar → **Bayar** (`pay` / `expense`); jurnal beban & PPN terbentuk.

### 5.3 Siklus penjualan & pendapatan

1. **Project Manager** membuat kontrak → **Aktifkan Kontrak** (`approve` / `project.contract`).
2. **Tagih Termin** membuat draft AR (`create` / `project.contract`).
3. **Staff Finance** melengkapi invoice → **Ajukan** → **Setujui** → **Posting** (`post` / `ar`).
4. **Staff Accounting** mengakui pendapatan progres → **Posting** (`post` / `revenue`).
5. Penerimaan pelanggan → **Catat Penerimaan** (`pay` / `ar`).

### 5.4 Siklus tutup buku

1. **Staff Accounting** memastikan seluruh dokumen `posted` dan tidak ada draft menggantung.
2. **Sinkronkan Saldo** (`update` / `period`).
3. **Tutup Buku** bulanan (`close` / `period`); periode menjadi `closed`.
4. **Kunci** (`close` / `period`); transaksi bertanggal periode terkunci ditolak.
5. Bila perlu koreksi: **Buka Periode** + alasan (`update` / `period`).
6. Akhir tahun: **Tutup Buku Tahunan** (`close` / `period`), lalu laporan tahunan & audit diekspor.

---

## 6. Kode aksi Audit Trail

Nilai kolom `action` yang benar-benar dipakai aplikasi:

| Kode | Arti | Contoh modul |
|------|------|--------------|
| `login` | Login berhasil | `auth` |
| `create` | Membuat dokumen/master | `journal`, `cash`, `ap`, `budget`, `master.*`, `approval` |
| `update` | Mengubah data/status non-posting | `cash`, `advance`, `period`, `settings`, `role`, `user` |
| `delete` | Menghapus dokumen/master/lampiran | `journal`, `expense`, `master.*`, `system.backup` |
| `submit` | Mengajukan PO | `procurement.po` |
| `approve` | Menyetujui PO / kontrak / approval | `procurement.po`, `project.contract`, `approval` |
| `reject` | Menolak dokumen | `cash`, `advance`, `expense`, `ap`, `ar`, `revenue`, `budget`, `procurement.po`, `approval` |
| `post` | Posting jurnal/dokumen | `journal`, `cash`, `ap`, `ar`, `revenue`, `asset`, `tax` |
| `pay` | Pembayaran/penerimaan | `ap`, `ar`, `expense` |
| `receive` | Penerimaan barang | `procurement.po` |
| `reverse` | Jurnal pembalik | `journal` |
| `activate` | Aktivasi aset / RKAP | `asset`, `budget` |
| `sell` | Penjualan aset | `asset` |
| `dispose` | Penghapusan aset | `asset` |
| `close` | Tutup/kunci periode & tahun | `period` |
| `report` | Menandai pelaporan / laporan | `tax` |
| `export` | Ekspor laporan/pajak/cadangan | `report`, `tax`, `system.backup` |
| `sync` | Sinkronisasi pengguna SSO | `user` |
| `refresh` | Menyegarkan dashboard | `dashboard` |
| `void` | Pembatalan dokumen pajak | `tax` |

**Modul/subjek audit:** `advance`, `ap`, `approval`, `ar`, `asset`, `auth`, `budget`, `cash`, `coa`,
`dashboard`, `expense`, `inventory.item`, `inventory.movement`, `journal`, `journal.attachment`,
`master.bidang`, `master.divisi`, `master.business-unit`, `master.cost-center`, `master.partner`,
`master.project`, `master.bank-account`, `period`, `procurement.po`, `procurement.gr`,
`project.contract`, `reconciliation`, `report`, `revenue`, `role`, `settings`, `system.backup`, `tax`,
`user`.

## 7. Aktivitas baca-saja (tanpa jejak audit)

Aktivitas berikut tetap memerlukan permission `view` tetapi tidak menulis audit:

- membuka dashboard, daftar, dan detail dokumen;
- memfilter/menerapkan periode, dimensi, status;
- membuka buku besar, neraca saldo, kartu stok, portofolio proyek;
- membuka halaman cetak laporan;
- melihat antrean Approval Center tanpa memutuskan;
- melihat profil sendiri dan daftar permission.

## 8. Aktivitas otomatis & non-UI

| Aktivitas | Pemicu | Efek | Audit |
|-----------|--------|------|-------|
| Sinkronisasi pengguna SSO | Tombol admin atau proses berkala | Upsert `app_users`, isi bidang/divisi | `sync` / `user` |
| Posting jurnal otomatis | Posting kas, AP, AR, pendapatan, aset, pajak, biaya | Jurnal `posted` + saldo | `post` / modul asal |
| Hard stop anggaran | Posting jurnal beban melebihi pagu | Transaksi ditolak dengan pesan | — |
| Perhitungan aging | Halaman AP/AR & dashboard | Bucket 0–30/31–60/61–90/91–180/>180 | — |
| Retensi cadangan | Setelah membuat cadangan | File lebih tua dari `backup_retention_days` dihapus | `delete` / `system.backup` |
| Cadangan via CLI | `php bin/backup.php` (cron) | File `.sql` baru | — (di luar sesi) |
| Penutupan tahun otomatis | **Tutup Buku Tahunan** | Jurnal penutup + `fiscal_years` tertutup | `close` / `period` |

## 9. Checklist verifikasi aktivitas

Gunakan urutan ini untuk uji terima per peran (satu periode uji, lalu hapus/void):

1. **Login & profil** — pengguna SSO masuk, role tampil benar, permission sesuai matriks.
2. **Master** — buat 1 vendor, 1 rekening, 1 proyek; pastikan muncul di form transaksi.
3. **Anggaran** — buat RKAP kecil → ajukan → setujui → aktifkan; monitoring menampilkan pagu.
4. **Pengadaan** — tarik PBJ ke PO → setujui → terima barang → tarik AP → posting → bayar.
5. **Kas** — buat kas keluar → ajukan → setujui → posting; saldo rekening berubah.
6. **Uang muka** — ajukan → setujui → cairkan → rincian → selesaikan.
7. **Biaya** — ajukan → setujui → bayar; cek jurnal beban & PPN.
8. **AR** — tagih termin kontrak → ajukan → posting → catat penerimaan.
9. **Jurnal** — buat manual tidak balance (ditolak) → balance → ajukan → posting → buat pembalik.
10. **Aset** — daftar aset → aktifkan → proses penyusutan → posting.
11. **Pajak** — buat faktur → posting → setor → tandai lapor → ekspor e-Faktur.
12. **Tutup buku** — sinkronkan → tutup bulan → kunci; coba posting tanggal terkunci (harus gagal).
13. **Laporan** — cetak & ekspor PDF/XLSX/CSV untuk 6 laporan.
14. **Audit** — filter 10 aksi terakhir; pastikan kode aksi & modul sesuai tabel §6.
15. **Admin** — sinkron SSO, ubah role, simpan permission, buat & unduh cadangan.
16. **Read-only** — login sebagai auditor; pastikan tidak ada tombol tulis yang tampil.

---

*Dokumen ini melengkapi [`modul-dan-fungsi.md`](modul-dan-fungsi.md). Bila ada tombol baru,
perbarui kedua dokumen pada commit yang sama.*
