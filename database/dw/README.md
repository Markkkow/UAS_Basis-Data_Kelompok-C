# Data Warehouse CFD Surabaya

| File | Fungsi |
|---|---|
| `schema_dw.sql` | DDL star schema (5 dimensi, 3 fakta) untuk MySQL |
| `generate_dw_dummy.py` → `dw_dummy_data.sql` | Data dummy deterministik (12 event selesai + 1 event aktif) |
| `../migrations/2026_11_27_*_create_data_warehouse_tables.php` | Menjalankan `schema_dw.sql` lewat `php artisan migrate` |
| `../seeders/DwDummySeeder.php` | `php artisan db:seed --class=DwDummySeeder` |

Dashboard: login admin → menu **Analytics** (`/admin/analytics`).
Isi `DW_DB_CONNECTION` di `.env` bila DW ada di koneksi terpisah; kosong = koneksi default.

## Perbaikan penamaan
| Sebelumnya | Sekarang |
|---|---|
| `nama_peadangan` | `nama_pedagang` |
| `jumlah_produk_diajuakn` | `jumlah_produk_diajukan` |
| `Sk_Waktu` | `sk_waktu` |
| `sk_event` (fakta_penjualan) | `sk_event_lapak` (sama dengan fakta lain) |
| `Lokasi` (dim_event_lapak) | `lokasi_event` |
| `Total_modal`, `Jumlah_item_terjual`, `Jumlah_pendaftaran`, `Dim_event_lapak`, `Fakta_*` | huruf kecil semua |

Tambahan: `dim_waktu.nama_bulan`, `dim_event_lapak.tanggal_event` (untuk hitung H-n), `dim_pedagang.alamat`.

## Definisi (asumsi, sesuaikan dengan ETL Pentaho Anda)
- `total_omzet` = penjualan kotor; `total_pendapatan` = `total_omzet` (CFD tidak memungut retribusi); `laba` = total_pendapatan − total_modal.
- Approval rate = diterima / (diterima + ditolak). `status_pendaftaran` dibaca dari `dim_pedagang`, sesuai desain Anda.

## Perapihan skema OLTP (migration 2026_11_28_000000_normalize_oltp_schema)

| Perubahan | Alasan |
|---|---|
| `event_cfd.lokasi` -> `lokasi_event` | sama dengan `dim_event_lapak.lokasi_event` |
| `laporan_penjualan` + `id_event`, `total_omzet` | dipakai `PenjualanController` tetapi kolomnya sebelumnya tidak ada (simpan laporan akan error) |
| `laporan_penjualan` FK ke `pendaftaran_tenant`, `event_cfd`, `pedagang` | relasi sebelumnya hanya logis |
| `pendaftaran_tenant` buang `nama_produk, jenis_produk, jumlah_produk, keterangan_tambahan, foto_produk` | salinan ganda; sumber tunggal di tabel `produk` via `id_produk` |
| buang tabel `users`, `password_reset_tokens` | login memakai `pedagang` dan `admins` |
| akun admin dipindah ke `AdminSeeder` (`ADMIN_PASSWORD` di .env) | password tidak lagi tertulis di migration |

Jalankan ulang ETL: `database/dw/pentaho/Job_ETL_CFD_Surabaya.kjb`.
