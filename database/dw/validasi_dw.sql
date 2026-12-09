-- Jalankan: mysql -u root -p cfd --table < validasi_dw.sql > hasil_validasi.txt
-- (hanya SELECT, tidak mengubah data)
SELECT '== 1. JUMLAH BARIS' AS bagian;
SELECT 'dim_waktu' t, COUNT(*) n FROM dim_waktu UNION ALL SELECT 'dim_event_lapak',COUNT(*) FROM dim_event_lapak
UNION ALL SELECT 'dim_pedagang',COUNT(*) FROM dim_pedagang UNION ALL SELECT 'dim_produk',COUNT(*) FROM dim_produk
UNION ALL SELECT 'dim_laporan_penjualan',COUNT(*) FROM dim_laporan_penjualan UNION ALL SELECT 'fakta_penjualan',COUNT(*) FROM fakta_penjualan
UNION ALL SELECT 'fakta_kinerja_keuangan',COUNT(*) FROM fakta_kinerja_keuangan UNION ALL SELECT 'fakta_pendaftaran_tenant',COUNT(*) FROM fakta_pendaftaran_tenant;
SELECT '== 2. RENTANG' AS bagian;
SELECT MIN(tanggal) waktu_min, MAX(tanggal) waktu_max FROM dim_waktu;
SELECT MIN(tanggal_event) event_min, MAX(tanggal_event) event_max, COUNT(DISTINCT bk_id_event) jml_event FROM dim_event_lapak;
SELECT '== 3. ORPHAN (harus 0)' AS bagian;
SELECT
 (SELECT COUNT(*) FROM fakta_penjualan f LEFT JOIN dim_waktu d ON d.sk_waktu=f.sk_waktu WHERE d.sk_waktu IS NULL)
+(SELECT COUNT(*) FROM fakta_penjualan f LEFT JOIN dim_event_lapak d ON d.sk_event_lapak=f.sk_event_lapak WHERE d.sk_event_lapak IS NULL)
+(SELECT COUNT(*) FROM fakta_penjualan f LEFT JOIN dim_produk d ON d.sk_produk=f.sk_produk WHERE d.sk_produk IS NULL)
+(SELECT COUNT(*) FROM fakta_penjualan f LEFT JOIN dim_laporan_penjualan d ON d.sk_laporan=f.sk_laporan WHERE d.sk_laporan IS NULL) AS orphan_fakta_penjualan,
 (SELECT COUNT(*) FROM fakta_kinerja_keuangan f LEFT JOIN dim_waktu d ON d.sk_waktu=f.sk_waktu WHERE d.sk_waktu IS NULL)
+(SELECT COUNT(*) FROM fakta_kinerja_keuangan f LEFT JOIN dim_event_lapak d ON d.sk_event_lapak=f.sk_event_lapak WHERE d.sk_event_lapak IS NULL)
+(SELECT COUNT(*) FROM fakta_kinerja_keuangan f LEFT JOIN dim_pedagang d ON d.sk_pedagang=f.sk_pedagang WHERE d.sk_pedagang IS NULL)
+(SELECT COUNT(*) FROM fakta_kinerja_keuangan f LEFT JOIN dim_laporan_penjualan d ON d.sk_laporan=f.sk_laporan WHERE d.sk_laporan IS NULL) AS orphan_fakta_keuangan,
 (SELECT COUNT(*) FROM fakta_pendaftaran_tenant f LEFT JOIN dim_waktu d ON d.sk_waktu=f.sk_waktu WHERE d.sk_waktu IS NULL)
+(SELECT COUNT(*) FROM fakta_pendaftaran_tenant f LEFT JOIN dim_event_lapak d ON d.sk_event_lapak=f.sk_event_lapak WHERE d.sk_event_lapak IS NULL)
+(SELECT COUNT(*) FROM fakta_pendaftaran_tenant f LEFT JOIN dim_pedagang d ON d.sk_pedagang=f.sk_pedagang WHERE d.sk_pedagang IS NULL)
+(SELECT COUNT(*) FROM fakta_pendaftaran_tenant f LEFT JOIN dim_produk d ON d.sk_produk=f.sk_produk WHERE d.sk_produk IS NULL AND f.sk_produk IS NOT NULL) AS orphan_fakta_pendaftaran;
SELECT '== 4. KONSISTENSI ANGKA' AS bagian;
SELECT SUM(subtotal_omzet) omzet_penjualan, SUM(jumlah_item_terjual) unit_penjualan FROM fakta_penjualan;
SELECT SUM(total_omzet) omzet, SUM(total_pendapatan) pendapatan, SUM(total_modal) modal, SUM(laba) laba, SUM(jumlah_terjual) unit, COUNT(*) laporan, SUM(laba<0) laporan_rugi FROM fakta_kinerja_keuangan;
SELECT (SELECT COUNT(*) FROM fakta_kinerja_keuangan WHERE ABS(laba-(total_pendapatan-total_modal))>0.5) laba_salah,
 (SELECT COUNT(*) FROM fakta_kinerja_keuangan WHERE ABS(total_pendapatan-total_omzet)>0.5) pendapatan_beda_omzet,
 (SELECT COUNT(*) FROM fakta_penjualan WHERE ABS(subtotal_omzet-jumlah_item_terjual*harga_satuan)>0.5) subtotal_salah,
 (SELECT COUNT(*) FROM fakta_penjualan f JOIN fakta_kinerja_keuangan k ON k.sk_laporan=f.sk_laporan WHERE f.jumlah_item_terjual<>k.jumlah_terjual) qty_beda,
 (SELECT COUNT(*)-COUNT(DISTINCT tanggal) FROM dim_waktu) duplikat_waktu,
 (SELECT COUNT(*) FROM dim_pedagang WHERE LENGTH(nik_pedagang)<>16) nik_bukan_16;
SELECT '== Q-02 kategori' AS bagian;
SELECT p.kategori_produk, SUM(f.subtotal_omzet) omzet, SUM(f.jumlah_item_terjual) unit FROM fakta_penjualan f JOIN dim_produk p ON p.sk_produk=f.sk_produk GROUP BY 1 ORDER BY omzet DESC;
SELECT '== Q-03 top 5 unit' AS bagian;
SELECT p.nama_produk, SUM(f.jumlah_item_terjual) u FROM fakta_penjualan f JOIN dim_produk p ON p.sk_produk=f.sk_produk GROUP BY 1 ORDER BY u DESC LIMIT 5;
SELECT '== Q-04 zona' AS bagian;
SELECT e.kategori_lapak, SUM(f.subtotal_omzet) omzet FROM fakta_penjualan f JOIN dim_event_lapak e ON e.sk_event_lapak=f.sk_event_lapak GROUP BY 1 ORDER BY 2 DESC;
SELECT '== Q-05 tahun' AS bagian;
SELECT w.tahun, SUM(k.total_omzet) omzet, SUM(k.total_modal) modal, SUM(k.laba) laba FROM fakta_kinerja_keuangan k JOIN dim_waktu w ON w.sk_waktu=k.sk_waktu GROUP BY 1 ORDER BY 1;
SELECT '== Q-06 bulan 2026' AS bagian;
SELECT w.bulan, w.nama_bulan, SUM(k.total_omzet) omzet FROM fakta_kinerja_keuangan k JOIN dim_waktu w ON w.sk_waktu=k.sk_waktu WHERE w.tahun=2026 GROUP BY 1,2 ORDER BY 1;
SELECT '== Q-07 kuartal' AS bagian;
SELECT w.tahun, w.kuartal, SUM(k.total_omzet) omzet FROM fakta_kinerja_keuangan k JOIN dim_waktu w ON w.sk_waktu=k.sk_waktu GROUP BY 1,2 ORDER BY 1,2;
SELECT '== Q-08 lokasi event' AS bagian;
SELECT e.lokasi_event, COUNT(DISTINCT e.bk_id_event) jml_event, SUM(k.total_omzet) omzet FROM fakta_kinerja_keuangan k JOIN dim_event_lapak e ON e.sk_event_lapak=k.sk_event_lapak GROUP BY 1 ORDER BY 3 DESC;
SELECT '== Q-11 top 5 UMKM (laba)' AS bagian;
SELECT d.nama_usaha, SUM(k.laba) laba FROM fakta_kinerja_keuangan k JOIN dim_pedagang d ON d.sk_pedagang=k.sk_pedagang GROUP BY d.sk_pedagang, d.nama_usaha ORDER BY laba DESC LIMIT 5;
SELECT '== Q-12 status pendaftaran' AS bagian;
SELECT d.status_pendaftaran, SUM(f.jumlah_pendaftaran) jml FROM fakta_pendaftaran_tenant f JOIN dim_pedagang d ON d.sk_pedagang=f.sk_pedagang GROUP BY 1;
SELECT '== Q-13 pola H-n' AS bagian;
SELECT DATEDIFF(e.tanggal_event, w.tanggal) h_minus, SUM(f.jumlah_pendaftaran) jml FROM fakta_pendaftaran_tenant f JOIN dim_event_lapak e ON e.sk_event_lapak=f.sk_event_lapak JOIN dim_waktu w ON w.sk_waktu=f.sk_waktu GROUP BY 1 ORDER BY jml DESC LIMIT 5;
