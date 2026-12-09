# Ringkasan Proyek: CFD Surabaya (Kelompok C)

Dokumen ini menjelaskan apa saja yang sudah dibuat, supaya anggota kelompok bisa memahami konteks proyek dan memakainya sebagai bahan laporan.

- **Mata kuliah / kelompok:** Sains Data, Universitas Airlangga, Kelompok C
- **Studi kasus:** pendaftaran tenant dan UMKM pada Car Free Day (CFD) Surabaya
- **Teknologi:** Laravel 13 (PHP 8.x), MySQL, Blade, Bootstrap 5, Chart.js 4.4.4, Three.js r160, Pentaho Data Integration (ETL)

---

## 1. Gambaran Umum

Aplikasi web untuk mengelola partisipasi pedagang/UMKM di CFD Surabaya. Pedagang mendaftar ke sebuah event, memilih lapak, mengisi data produk dan perizinan, lalu dilaporkan hasil penjualannya setelah event. Admin memverifikasi pendaftaran dan memantau analitik. Data transaksi (OLTP) kemudian dialirkan lewat ETL ke data warehouse (star schema) untuk dianalisis di dashboard Analytics.

Alur besar:

```
Pedagang/Admin (web)  ->  Database OLTP `cfd`  ->  ETL Pentaho  ->  Data Warehouse (star schema)  ->  Dashboard Analytics
```

OLTP dan DW berada di satu database MySQL bernama `cfd` (tabel DW berawalan `dim_` dan `fakta_`).

---

## 2. Fitur Aplikasi

**Pedagang** (guard `pedagang`)
- Registrasi dan login, melihat event aktif di beranda.
- Mendaftar ke event dan memilih lapak lewat Peta Lapak.
- Mengisi data produk dan dokumen perizinan.
- Mengisi laporan penjualan setelah event selesai, serta melihat analitik penjualan sendiri (omzet, modal, laba, ROI, sell-through, omzet per kategori dalam donut chart).

**Admin** (guard `admin`)
- Login terpisah, mengelola event dan lapak.
- Memverifikasi atau menolak pendaftaran (tanggal verifikasi dicatat otomatis).
- Dashboard Analytics berbasis data warehouse.

**Peta Lapak**
- Denah lapak per zona (Kuliner, Fashion, Kerajinan, Jasa & Lainnya) dalam tampilan 3D jalan (Three.js), berwarna menurut zona dan status lapak.
- Beranda memakai foto hero biasa (versi 3D di beranda sengaja dihapus).

---

## 3. Database OLTP

Tabel utama: `pedagang`, `admins`, `event_cfd`, `lapak_tenant`, `pendaftaran_tenant`, `produk`, `perizinan`, `laporan_penjualan`, `detail_penjualan`.

Perbaikan skema yang sudah dilakukan (migration `2026_11_28_000000_normalize_oltp_schema.php`):

| Perubahan | Alasan |
|---|---|
| `event_cfd.lokasi` diganti `lokasi_event` | Penamaan konsisten dengan kode dan DW |
| `laporan_penjualan` + `id_event`, `total_omzet` | Kolom dipakai kode tetapi belum ada; isi lama diisi ulang otomatis |
| FK `fk_laporan_pendaftaran`, `fk_laporan_event`, `fk_laporan_pedagang` | Relasi antar tabel benar-benar tersambung |
| `pendaftaran_tenant` + `tanggal_verifikasi` | Mencatat kapan admin memverifikasi/menolak |
| Hapus kolom `nama_produk`, `jenis_produk`, `jumlah_produk`, `keterangan_tambahan`, `foto_produk` dari `pendaftaran_tenant` | Data produk sudah ada di tabel `produk` (normalisasi, hindari duplikasi) |
| Hapus tabel `users` dan `password_reset_tokens` | Tidak dipakai (login memakai `pedagang` dan `admins`) |
| Indeks baru pada pendaftaran dan laporan | Mempercepat kueri analitik |

Catatan: di data OLTP, `total_omzet` sama dengan `total_pendapatan` (jumlah terjual x harga).

---

## 4. Data Warehouse (Star Schema)

**Dimensi:** `dim_waktu`, `dim_event_lapak`, `dim_pedagang`, `dim_produk`, `dim_laporan_penjualan`
**Fakta:** `fakta_penjualan`, `fakta_kinerja_keuangan`, `fakta_pendaftaran_tenant`

Definisi tabel ada di `database/dw/schema_dw.sql`.

### ETL Pentaho (`database/dw/pentaho/`)
Job utama `Job_ETL_CFD_Surabaya.kjb` menjalankan berurutan:

1. `00_ETL_Buat_Tabel_DW.ktr`: membuat tabel DW (DDL)
2. `01`: dimensi master (waktu, event/lapak)
3. `02`: dimensi pedagang
4. `03`, `04`, `05`: tabel fakta (penjualan, kinerja keuangan, pendaftaran tenant)

Perbaikan pada ETL: kolom `nama_bulan` ditambahkan ke `dim_waktu`; `tanggal_event` dan `lokasi_event` ke `dim_event_lapak`; kueri fakta disesuaikan dengan kolom OLTP yang benar (`id_event`, `total_omzet`, `tanggal_verifikasi`, join ke `produk`).

---

## 5. Dashboard Analytics

- Halaman admin membaca data warehouse lewat `DwAnalyticsService`.
- Grafik memakai Chart.js; donut chart "Omzet per Kategori" menampilkan persentase langsung di irisan dan di legenda, tanpa perlu hover (plugin kecil di `public/js/donut-pct.js` dan `analytics.js`).

---

## 6. Data Dummy dan Akun Bawaan

Semua dibuat otomatis saat `php artisan migrate` (migration `2026_11_28_010000_seed_default_data.php`), tanpa seeder manual.

| Akun | Username | Password |
|---|---|---|
| Admin | `admin` | `037545` (dari `ADMIN_PASSWORD` di `.env`) |
| Pedagang demo | `demo01` s/d `demo50` | `password` |

Data demo mencakup periode 5 Januari 2025 sampai 29 November 2026:
- OLTP: sekitar 100 event mingguan (tiap Minggu) di Tunjungan, Darmo, dan Taman Bungkul; 46 lapak per event; 50 pedagang; pendaftaran, laporan, dan detail penjualan untuk event yang sudah selesai.
- DW: 730 hari kalender, 100 event, 4.600 lapak, 1.980 laporan penjualan (sekitar 8% sengaja rugi). Dibuat oleh `database/dw/generate_dw_dummy.py` dan disimpan di `database/dw/dw_dummy_data.sql`.

Matikan data demo dengan `SEED_DEMO_DATA=false` di `.env`.

---

## 7. Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
# buat database MySQL bernama `cfd` (user root, password kosong)
php artisan migrate:fresh      # skema + admin + data demo
php artisan serve              # http://127.0.0.1:8000
```

`migrate:fresh` menghapus seluruh data. Untuk database yang sudah berisi data asli, jalankan `php artisan migrate` saja.

---

## 8. Pembersihan Proyek

- Satu `.env.example` yang rapi (`.env` pribadi tidak ikut dikirim).
- Dihapus: tooling Vite/npm, factory dan test bawaan yang tidak dipakai, model `User`, aset CSS/JS dan gambar yang tidak terpakai, library Three.js lama (diganti satu bundel `public/js/cfd3d.js`).
- `config/auth.php` hanya memakai guard `pedagang` dan `admin`.

---

## 9. Status dan Hal yang Belum Selesai

- Aplikasi web dan database: sekitar 75%. Bagian laporan: sekitar 10%.
- Belum ada: aturan "war tenant" H-5 (pembatasan pendaftaran mendekati hari H), Feature test otomatis, dan draf Bab III sampai VII laporan.
- CFD tidak memungut retribusi, sehingga `total_pendapatan` = `total_omzet` dan `laba` = omzet − modal, baik di OLTP maupun DW.
- Catatan keamanan: password bawaan (`037545`, `password`) lemah, ganti sebelum demo atau pengumpulan. Jangan biarkan dev tunnel terbuka.
