# UAS Basis Data Kelompok C: CFD Surabaya

Aplikasi web pendaftaran tenant dan UMKM pada **Car Free Day (CFD) Surabaya**, lengkap dengan data warehouse dan dashboard analytics. Proyek UAS Basis Data, Sains Data, Universitas Airlangga (Kelompok C).

Alur besar:

```
Pedagang / Admin (web)  ->  Database OLTP `cfd`  ->  ETL Pentaho  ->  Data Warehouse  ->  Dashboard Analytics
```

OLTP dan data warehouse berada di satu database MySQL bernama `cfd` (tabel DW berawalan `dim_` dan `fakta_`). CFD tidak memungut retribusi, jadi pendapatan sama dengan omzet dan laba = omzet - modal.

## Teknologi

Laravel 13 (PHP 8.x), MySQL, Blade, Bootstrap 5, Chart.js 4.4.4, Three.js r160, Pentaho Data Integration (ETL), skema OLAP Mondrian.

## Fitur

**Pedagang**
- Registrasi, login, dan melihat event aktif.
- Memilih event dan lapak lewat Peta Lapak 3D, lalu mendaftar.
- Melengkapi data produk, melihat surat izin berjualan, dan membaca inbox notifikasi.
- Mengisi laporan penjualan setelah event selesai.

**Admin**
- Mengelola event dan lapak.
- Memverifikasi atau menolak pendaftaran (penolakan wajib disertai catatan).
- Dashboard Analytics di `/admin/analytics` (tab Penjualan, Keuangan, Pendaftaran) yang membaca data warehouse.

## Database OLTP (9 entitas)

`pedagang`, `event_cfd`, `lapak_tenant`, `pendaftaran_tenant`, `produk`, `perizinan`, `laporan_penjualan`, `detail_penjualan`, `inbox_pedagang`.

Tabel `admins` hanya tabel akun untuk login admin, sehingga tidak dihitung sebagai entitas.

## Data Warehouse

| Jenis | Tabel |
|---|---|
| Dimensi (5) | `dim_waktu`, `dim_event_lapak`, `dim_pedagang`, `dim_produk`, `dim_laporan_penjualan` |
| Fakta (3) | `fakta_penjualan`, `fakta_kinerja_keuangan`, `fakta_pendaftaran_tenant` |

Tiga fakta membentuk skema konstelasi fakta: penjualan produk (DW1), kinerja keuangan (DW2), dan pendaftaran tenant (DW3).

Struktur folder terkait:

| Lokasi | Isi |
|---|---|
| `database/dw/schema_dw.sql` | Definisi tabel DW |
| `database/dw/pentaho/` | Job dan transformasi ETL Pentaho |
| `database/dw/mondrian/CFD_Surabaya.mondrian.xml` | Skema cube OLAP (Penjualan, Kinerja Keuangan, Pendaftaran Tenant) |
| `database/dw/validasi_dw.sql` | Skrip validasi dan uji kueri DW (hanya SELECT) |
| `RINGKASAN_PROYEK.md` | Ringkasan lengkap proyek untuk anggota kelompok |

## Menjalankan aplikasi

Prasyarat: PHP 8.x, Composer, MySQL.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Buat database `cfd` di MySQL, lalu sesuaikan `DB_*` dan `ADMIN_PASSWORD` di `.env`. Setelah itu:

```bash
php artisan migrate
php artisan serve
```

Buka `http://localhost:8000`. Migration membuat skema, mengisi data demo, dan mengisi DW dengan data dummy awal. Data demo dapat dimatikan dengan `SEED_DEMO_DATA=false` di `.env`.

Akun bawaan: admin dengan username `admin` (password dari `ADMIN_PASSWORD` di `.env`), dan pedagang demo `demo01` sampai `demo50` (password `password`).

## Menjalankan ETL (Pentaho)

1. Buka **Spoon** (Pentaho Data Integration).
2. Buka `database/dw/pentaho/Job_ETL_CFD_Surabaya.kjb` dan sesuaikan koneksi database MySQL `cfd`.
3. Jalankan job. Urutannya otomatis: buat tabel DW, dimensi master, dimensi pedagang, lalu tiga tabel fakta. Job aman dijalankan berulang.

Dashboard Analytics hanya berubah setelah ETL dijalankan ulang, karena membaca data warehouse, bukan database OLTP.

## Pengujian

Jalankan `database/dw/validasi_dw.sql` di MySQL atau phpMyAdmin untuk memeriksa jumlah baris, rentang tanggal, baris fakta tanpa pasangan dimensi, konsistensi antar fakta, dan kueri analisis OLAP (roll-up, drill-down, slice, dice, pivot).
