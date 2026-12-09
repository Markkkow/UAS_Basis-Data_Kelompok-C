# Ringkasan Proyek: CFD Surabaya (Kelompok C)

Dokumen ini menjelaskan apa saja yang sudah dibuat dari awal sampai sekarang, supaya anggota kelompok bisa memahami konteks proyek dan memakainya sebagai bahan laporan. Angka-angka di sini adalah hasil eksekusi nyata pada database `cfd` (diambil 30 November 2026).

- **Mata kuliah / kelompok:** Basis Data, Sains Data, Universitas Airlangga, Kelompok C
- **Studi kasus:** pendaftaran tenant dan UMKM pada Car Free Day (CFD) Surabaya
- **Teknologi:** Laravel 13 (PHP 8.x), MySQL, Blade, Bootstrap 5, Chart.js 4.4.4, Three.js r160, Pentaho Data Integration (ETL)

---

## 1. Gambaran Umum

Aplikasi web untuk mengelola partisipasi pedagang/UMKM di CFD Surabaya. Pedagang mendaftar ke sebuah event, memilih lapak, mengisi data produk, lalu melaporkan hasil penjualannya setelah event. Admin memverifikasi pendaftaran dan memantau analitik. Data transaksi (OLTP) dialirkan lewat ETL ke data warehouse (skema konstelasi fakta) untuk dianalisis di dashboard Analytics.

Alur besar:

```
Pedagang/Admin (web)  ->  Database OLTP `cfd`  ->  ETL Pentaho  ->  Data Warehouse  ->  Dashboard Analytics
```

OLTP dan DW berada di satu database MySQL bernama `cfd` (tabel DW berawalan `dim_` dan `fakta_`).

**CFD tidak memungut retribusi.** Karena itu `total_pendapatan` = `total_omzet`, dan `laba` = omzet − modal, baik di OLTP maupun DW.

---

## 2. Fitur Aplikasi

**Pedagang** (guard `pedagang`)
- Registrasi dan login, melihat event aktif di beranda.
- Melihat Peta Lapak, memilih event dan lapak, lalu mendaftar (status "Menunggu Data Produk").
- Melengkapi data produk (nama, jenis, jumlah, harga, foto) sehingga status menjadi "Menunggu Verifikasi".
- Melihat surat izin berjualan. Data perizinan dibuat otomatis oleh sistem saat admin menerima pendaftaran, pedagang tidak mengunggah dokumen sendiri.
- Membaca Inbox notifikasi (hasil verifikasi diterima atau ditolak).
- Mengisi laporan penjualan setelah event selesai (jumlah terjual dan total modal; omzet dihitung sistem).

**Admin** (guard `admin`)
- Login lewat halaman login yang sama dengan pedagang.
- Mengelola event (tambah, ubah status Aktif/Nonaktif/Selesai, hapus) dan lapak per zona (tambah, ubah, hapus baris lapak).
- Memverifikasi atau menolak pendaftaran (penolakan wajib disertai catatan; tanggal verifikasi dicatat otomatis; notifikasi masuk ke inbox pedagang).
- Dashboard Analytics berbasis data warehouse di `/admin/analytics` (tab Penjualan, Keuangan, Pendaftaran).

**Peta Lapak**
- Denah lapak per zona (Kuliner, Fashion, Kerajinan, Jasa & Lainnya) dalam tampilan 3D jalan (Three.js), berwarna menurut zona dan status lapak.

---

## 3. Database OLTP: 9 Entitas

Entitas bisnis berjumlah **9**:

| No | Entitas | Fungsi |
|---|---|---|
| 1 | `pedagang` | Akun dan profil pedagang (UMKM) |
| 2 | `event_cfd` | Event CFD (tanggal, waktu, lokasi, status) |
| 3 | `lapak_tenant` | Lapak per event dan zona |
| 4 | `pendaftaran_tenant` | Pedagang mendaftar ke satu lapak pada satu event |
| 5 | `produk` | Produk milik pedagang (stok, harga, kategori) |
| 6 | `perizinan` | Izin berjualan CFD, terbit otomatis saat pendaftaran diterima |
| 7 | `laporan_penjualan` | Laporan hasil penjualan per pendaftaran |
| 8 | `detail_penjualan` | Rincian penjualan per produk pada sebuah laporan |
| 9 | `inbox_pedagang` | Notifikasi hasil verifikasi untuk pedagang |

Tabel `admins` **tidak dihitung sebagai entitas**: ia hanya tabel akun untuk login admin dan tidak berelasi dengan entitas bisnis. Jika `admins` ikut digambar di PDM, beri catatan bahwa itu tabel autentikasi. Tabel framework Laravel (`cache`, `jobs`, `sessions`, dan sejenisnya) juga tidak dihitung.

Perbaikan skema yang sudah dilakukan (migration `2026_11_28_000000_normalize_oltp_schema.php`):

| Perubahan | Alasan |
|---|---|
| `event_cfd.lokasi` diganti `lokasi_event` | Penamaan konsisten dengan kode dan DW |
| `laporan_penjualan` + `id_event`, `total_omzet` | Kolom dipakai kode tetapi belum ada; isi lama diisi ulang otomatis |
| FK `fk_laporan_pendaftaran`, `fk_laporan_event`, `fk_laporan_pedagang` | Relasi antar tabel benar-benar tersambung |
| `pendaftaran_tenant` + `tanggal_verifikasi` | Mencatat kapan admin memverifikasi/menolak |
| Hapus kolom `nama_produk`, `jenis_produk`, `jumlah_produk`, `keterangan_tambahan`, `foto_produk` dari `pendaftaran_tenant` | Data produk sudah ada di tabel `produk` (normalisasi) |
| Hapus tabel `users` dan `password_reset_tokens` | Tidak dipakai (login memakai `pedagang` dan `admins`) |
| Indeks baru pada pendaftaran dan laporan | Mempercepat kueri analitik |

---

## 4. Data Warehouse

**Dimensi (5):** `dim_waktu`, `dim_event_lapak`, `dim_pedagang`, `dim_produk`, `dim_laporan_penjualan`
**Fakta (3):** `fakta_penjualan`, `fakta_kinerja_keuangan`, `fakta_pendaftaran_tenant`

Definisi tabel: `database/dw/schema_dw.sql`. Tiga fakta membentuk skema konstelasi fakta (fact constellation): DW1 penjualan produk, DW2 kinerja keuangan, DW3 pendaftaran tenant.

### ETL Pentaho (`database/dw/pentaho/`)
Jalankan **`Job_ETL_CFD_Surabaya.kjb`** di Spoon (bukan file `.ktr` satu per satu). Urutannya:

1. `00_ETL_Buat_Tabel_DW.ktr`: membuat tabel DW dan satu baris default `-1` ("Tidak diketahui") di tiap dimensi
2. `01`: dimensi master (kalender, event/lapak, produk, laporan)
3. `02`: dimensi pedagang (Insert/Update)
4. `03`, `04`, `05`: tabel fakta (Table Input, empat Database Lookup surrogate key, Table Output dengan truncate, sehingga aman dijalankan berulang)

Catatan penting:
- Kalender `dim_waktu` dibangkitkan mulai **1 Desember 2024** supaya pendaftaran yang dibuka sebelum event pertama tetap punya pasangan di dimensi waktu (hasil orphan = 0).
- Saat `php artisan migrate`, DW awalnya diisi data dummy dari Python. Begitu ETL dijalankan, isi DW diganti data hasil ETL dari OLTP. Angka di laporan harus berasal dari hasil ETL, bukan dari data dummy Python.

### Hasil ETL (DW setelah ETL dari OLTP)

| Tabel | Baris | Keterangan |
|---|---|---|
| `dim_waktu` | 1.127 | 1.126 hari (1 Des 2024 – 31 Des 2027) + 1 baris default |
| `dim_event_lapak` | 4.842 | Kombinasi event dan lapak dari 104 event, termasuk baris default |
| `dim_pedagang` | 167 | Kombinasi pedagang dan status pendaftaran, termasuk 1 baris default |
| `dim_produk` | 51 | 50 produk + 1 baris default |
| `dim_laporan_penjualan` | 2.705 | 2.704 laporan + 1 baris default |
| `fakta_penjualan` | 2.704 | Grain: produk pada lapak, event, dan laporan |
| `fakta_kinerja_keuangan` | 2.704 | Grain: laporan pedagang per event |
| `fakta_pendaftaran_tenant` | 2.948 | Grain: satu pendaftaran tenant |

Angka kunci (setelah laporan uji ditambahkan, lihat bagian 7): total omzet Rp6.004.326.000; 231.917 item terjual; laba bersih Rp1.372.615.000; 100 event selesai dengan laporan (104 event di dimensi); pendaftaran 2.948 (Terverifikasi 2.748, Ditolak 177, Menunggu Verifikasi 22, Menunggu Data Produk 1).

---

## 5. Dashboard Analytics

- Halaman admin `/admin/analytics` membaca data warehouse lewat `DwAnalyticsService`.
- Grafik memakai Chart.js; donut chart "Omzet per Kategori" menampilkan persentase langsung di irisan dan di legenda (`public/js/donut-pct.js` dan `analytics.js`).
- Dashboard hanya berubah setelah ETL dijalankan ulang, karena ia membaca DW, bukan OLTP.

---

## 6. Data Dummy dan Akun Bawaan

Dibuat otomatis oleh `php artisan migrate` (migration `2026_11_28_010000_seed_default_data.php`) lewat `DummyPedagangSeeder` dan `DwDummySeeder`. Pengisian ulang manual: `php artisan db:seed --class=DummyPedagangSeeder`.

| Akun | Username | Password |
|---|---|---|
| Admin | `admin` | dari `ADMIN_PASSWORD` di `.env` |
| Pedagang demo | `demo01` s/d `demo50` | `password` |

Isi data demo OLTP:
- 50 pedagang, satu produk masing-masing (12 templat usaha kuliner, kerajinan, fashion).
- Event mingguan tiap Minggu dari 5 Januari 2025 sampai 20 Desember 2026 (104 event), berputar di Tunjungan, Darmo, dan Taman Bungkul; 46 lapak per event.
- Event yang sudah selesai punya pendaftaran, laporan, dan detail penjualan. Tiga event terakhir (6, 13, 20 Desember 2026) berstatus Aktif.
- `perizinan` dan `inbox_pedagang` dibuat otomatis untuk pendaftaran yang diterima atau ditolak.
- `demo01` sengaja punya satu pendaftaran "Menunggu Data Produk" di event 20 Desember supaya halaman Lengkapi Produk bisa dicoba.
- Model penjualan dibuat tidak saturasi (persentase terjual bervariasi), sehingga ada laporan rugi (591 dari 2.704, sekitar 21,9%).

Matikan data demo dengan `SEED_DEMO_DATA=false` di `.env`.

---

## 7. Pengujian Data Warehouse

Skrip `validasi_dw.sql` (hanya SELECT, tidak mengubah data) dijalankan di MySQL/phpMyAdmin dan menghasilkan seluruh angka pada Tabel 5.1, 5.2, dan 7.2 laporan.

**Validasi integritas (semua lulus):**
- Baris fakta tanpa pasangan dimensi: 0 pada 12 relasi.
- Duplikasi tanggal `dim_waktu`: 0.
- `subtotal_omzet` = jumlah × harga: 0 selisih.
- Omzet dan unit antar dua tabel fakta sama.
- `laba` = pendapatan − modal, dan `total_pendapatan` = `total_omzet`: 0 selisih.
- Satu NIK bukan 16 digit = baris default "Tidak diketahui" (bukan data pedagang).

**13 uji query (Q-01 sampai Q-13)**: total, per kategori, produk terlaris, per zona, tahun, bulan, kuartal, lokasi, keuangan, laporan rugi, UMKM berlaba tertinggi, status pendaftaran, pola H-n. Semua jumlah antar sudut pandang sama dengan total omzet. Pola pendaftaran tersebar merata di H-4 sampai H-16 (tidak ada puncak tajam).

**Uji penambahan data (increment)**, mengikuti contoh kelompok F:
1. Hapus satu laporan `demo01`, jalankan ETL, lalu ambil screenshot dashboard (kondisi Sebelum: omzet Rp6.001.686.000, 231.785 item, laba Rp1.370.907.000).
2. Isi ulang laporan itu lewat web (132 terjual, modal Rp932.000, omzet Rp2.640.000, laba Rp1.708.000), jalankan ETL lagi, ambil screenshot (kondisi Sesudah: Rp6.004.326.000, 231.917 item, laba Rp1.372.615.000).
3. Selisih tepat sama dengan laporan yang ditambahkan, tanpa duplikasi.

---

## 8. Laporan (Docx) dan Pembagian Bagian

File kerja: `Proposal_Project_Basis_Data_Kelompok_C_*.docx` (satu file bersama, tiap anggota hanya mengedit bagiannya).

**Bagian Marko, semua sudah terisi:**
- **Bab 3** (Use Case Diagram): Gambar 3.1 (diagram alur gaya aktor-use case-keputusan), Tabel 3.1 (aktor), Tabel 3.2 (UC-01 sampai UC-15). Versi UML formal ada di `uc_formal.png`.
- **5.2.4** Hasil Implementasi ETL dan Validasi: Gambar 5.1 sampai 5.6 (job dan lima transformasi Pentaho), Tabel 5.1 (jumlah baris), Tabel 5.2 (8 uji validasi).
- **6.2** Fitur: Gambar 6.1 sampai 6.16, semuanya screenshot asli (9 fitur pedagang, 4 fitur admin).
- **7.2** Pengujian Query DW: Tabel 7.2 (13 query), Tabel 7.3 dan Gambar 7.1, 7.2 (uji penambahan data).

**Yang perlu dikoordinasikan dengan anggota lain:**
- Bab 4.1 (Perancangan Basis Data, PDM, ERD) masih kosong: tulis **9 entitas** yang sama di teks, ERD, dan PDM.
- Teks Bab 5.1 Granularity masih menyebut "1.980" dan "2.079 baris"; harusnya **2.704** dan **2.948**.
- Penomoran tabel belum seragam ("Tabel 1." di Bab 3 dan 5.1, "Tabel 5.1" ganda di Bab 5, "Tabel 3.1" di bagian Marko).
- Bab 7.1 (Blackbox), 6.3 (dashboard), Bab VIII, dan Bab IX masih kosong.

---

## 9. Cara Menjalankan

```bash
composer install
cp .env.example .env
php artisan key:generate
# buat database MySQL bernama `cfd` (user root, password kosong)
php artisan migrate:fresh      # skema + admin + data demo
php artisan serve              # http://localhost:8000
```

Lalu buka `database/dw/pentaho/Job_ETL_CFD_Surabaya.kjb` di Pentaho (Spoon), isi koneksi `cfd`, dan jalankan untuk mengisi DW dari OLTP.

`migrate:fresh` menghapus seluruh data. Untuk database yang sudah berisi data asli, jalankan `php artisan migrate` saja.

---

## 10. Status dan Hal yang Belum Selesai

- Aplikasi web, database, DW, ETL, dan dashboard: berfungsi dan sudah diuji.
- Belum ada: aturan "war tenant" H-5 (pembatasan pendaftaran mendekati hari H) dan Feature test otomatis.
- Dashboard admin masih menampilkan `total_pendapatan` dan omzet berdampingan, padahal nilainya sama (tidak ada retribusi). Bisa disembunyikan salah satunya.
- Catatan keamanan: password bawaan (`password`, dan password admin di `.env`) lemah, ganti sebelum pengumpulan. Jangan biarkan dev tunnel terbuka (`devtunnel access reset <nama-tunnel>`).
