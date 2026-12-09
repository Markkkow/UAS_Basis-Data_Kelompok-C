<?php

namespace App\Services;

/**
 * Query analytics di atas Data Warehouse (hasil ETL Pentaho).
 * $db cukup punya method select($sql, $bindings = []): array<stdClass>
 * (Illuminate\Database\ConnectionInterface memenuhi syarat). SQL dibuat portable (MySQL & SQLite).
 */
class DwAnalyticsService
{
    public function __construct(private $db)
    {
    }

    private function q(string $sql): array
    {
        return array_map(fn ($r) => (array) $r, $this->db->select($sql));
    }

    private function num(array $rows, array $keys): array
    {
        return array_map(function ($r) use ($keys) {
            foreach ($keys as $k) {
                $r[$k] = (float) $r[$k];
            }
            return $r;
        }, $rows);
    }

    public function all(): array
    {
        return [
            'penjualan' => $this->penjualan(),
            'keuangan' => $this->keuangan(),
            'pendaftaran' => $this->pendaftaran(),
        ];
    }

    /** fakta_penjualan: performa produk & zona lapak */
    public function penjualan(): array
    {
        $topSql = fn ($order) => "SELECT p.nama_produk, p.kategori_produk,
                SUM(f.jumlah_item_terjual) AS unit, SUM(f.subtotal_omzet) AS omzet
            FROM fakta_penjualan f JOIN dim_produk p ON p.sk_produk = f.sk_produk
            GROUP BY p.nama_produk, p.kategori_produk ORDER BY $order DESC LIMIT 10";

        $kategori = $this->num($this->q("SELECT p.kategori_produk AS kategori, SUM(f.subtotal_omzet) AS omzet,
                SUM(f.jumlah_item_terjual) AS unit
            FROM fakta_penjualan f JOIN dim_produk p ON p.sk_produk = f.sk_produk
            GROUP BY p.kategori_produk ORDER BY omzet DESC"), ['omzet', 'unit']);

        $zona = $this->num($this->q("SELECT e.kategori_lapak, e.lokasi_event, SUM(f.subtotal_omzet) AS omzet
            FROM fakta_penjualan f JOIN dim_event_lapak e ON e.sk_event_lapak = f.sk_event_lapak
            GROUP BY e.kategori_lapak, e.lokasi_event ORDER BY e.kategori_lapak, e.lokasi_event"), ['omzet']);

        $tot = $this->q("SELECT SUM(subtotal_omzet) AS omzet, SUM(jumlah_item_terjual) AS unit FROM fakta_penjualan")[0] ?? [];

        return [
            'top_unit' => $this->num($this->q($topSql('unit')), ['unit', 'omzet']),
            'top_omzet' => $this->num($this->q($topSql('omzet')), ['unit', 'omzet']),
            'kategori' => $kategori,
            'zona' => $zona,
            'total' => ['omzet' => (float) ($tot['omzet'] ?? 0), 'unit' => (float) ($tot['unit'] ?? 0)],
        ];
    }

    /** fakta_kinerja_keuangan: kesehatan finansial UMKM */
    public function keuangan(): array
    {
        $cols = "SUM(k.total_omzet) AS omzet, SUM(k.total_pendapatan) AS pendapatan,
                 SUM(k.total_modal) AS modal, SUM(k.laba) AS laba, SUM(k.jumlah_terjual) AS terjual,
                 SUM(CASE WHEN k.laba < 0 THEN 1 ELSE 0 END) AS rugi,
                 SUM(CASE WHEN k.laba >= 0 THEN 1 ELSE 0 END) AS untung";
        $nums = ['omzet', 'pendapatan', 'modal', 'laba', 'terjual', 'rugi', 'untung'];

        $event = $this->num($this->q("SELECT e.bk_id_event, e.nama_event, e.tanggal_event, $cols
            FROM fakta_kinerja_keuangan k JOIN dim_event_lapak e ON e.sk_event_lapak = k.sk_event_lapak
            GROUP BY e.bk_id_event, e.nama_event, e.tanggal_event ORDER BY e.tanggal_event"), $nums);

        $minggu = $this->num($this->q("SELECT w.tahun, w.minggu, $cols
            FROM fakta_kinerja_keuangan k JOIN dim_waktu w ON w.sk_waktu = k.sk_waktu
            GROUP BY w.tahun, w.minggu ORDER BY w.tahun, w.minggu"), $nums);
        foreach ($minggu as &$r) {
            $r['label'] = 'Mgg ' . $r['minggu'];
        }
        unset($r);

        $bulan = $this->num($this->q("SELECT w.tahun, w.bulan, w.nama_bulan, $cols
            FROM fakta_kinerja_keuangan k JOIN dim_waktu w ON w.sk_waktu = k.sk_waktu
            GROUP BY w.tahun, w.bulan, w.nama_bulan ORDER BY w.tahun, w.bulan"), $nums);
        foreach ($bulan as &$r) {
            $r['label'] = $r['nama_bulan'] . ' ' . $r['tahun'];
        }
        unset($r);

        $tahun = $this->num($this->q("SELECT w.tahun, $cols
            FROM fakta_kinerja_keuangan k JOIN dim_waktu w ON w.sk_waktu = k.sk_waktu
            GROUP BY w.tahun ORDER BY w.tahun"), $nums);
        foreach ($tahun as &$r) {
            $r['label'] = (string) $r['tahun'];
        }
        unset($r);

        $umkm = $this->num($this->q("SELECT d.nama_usaha, d.nama_pedagang, $cols
            FROM fakta_kinerja_keuangan k JOIN dim_pedagang d ON d.sk_pedagang = k.sk_pedagang
            GROUP BY d.sk_pedagang, d.nama_usaha, d.nama_pedagang ORDER BY laba DESC LIMIT 10"), $nums);
        foreach ($umkm as &$r) {
            $r['margin'] = $r['pendapatan'] > 0 ? round($r['laba'] / $r['pendapatan'] * 100, 1) : 0;
        }
        unset($r);

        $t = $this->num($this->q("SELECT $cols,
                SUM(CASE WHEN k.laba < 0 THEN 1 ELSE 0 END) AS laporan_rugi, COUNT(*) AS laporan
            FROM fakta_kinerja_keuangan k"), array_merge($nums, ['laporan_rugi', 'laporan']))[0] ?? [];
        $t['margin'] = ($t['pendapatan'] ?? 0) > 0 ? round($t['laba'] / $t['pendapatan'] * 100, 1) : 0;
        // UMKM yang sudah mengikuti event = pedagang berbeda (per NIK) yang punya laporan penjualan
        $t['umkm'] = (int) ($this->q("SELECT COUNT(DISTINCT d.nik_pedagang) AS n
            FROM fakta_kinerja_keuangan k JOIN dim_pedagang d ON d.sk_pedagang = k.sk_pedagang")[0]['n'] ?? 0);

        return compact('event', 'minggu', 'bulan', 'tahun', 'umkm') + ['total' => $t];
    }

    /** fakta_pendaftaran_tenant: antusiasme & okupansi */
    public function pendaftaran(): array
    {
        $status = $this->num($this->q("SELECT e.bk_id_event, e.nama_event, e.tanggal_event, CASE WHEN d.status_pendaftaran = 'Menunggu Data Produk' THEN 'Menunggu Verifikasi' ELSE d.status_pendaftaran END AS status,
                SUM(f.jumlah_pendaftaran) AS jumlah
            FROM fakta_pendaftaran_tenant f
            JOIN dim_event_lapak e ON e.sk_event_lapak = f.sk_event_lapak
            JOIN dim_pedagang d ON d.sk_pedagang = f.sk_pedagang
            GROUP BY e.bk_id_event, e.nama_event, e.tanggal_event,
                CASE WHEN d.status_pendaftaran = 'Menunggu Data Produk' THEN 'Menunggu Verifikasi' ELSE d.status_pendaftaran END
            ORDER BY e.tanggal_event"), ['jumlah']);

        $harian = $this->q("SELECT e.bk_id_event, e.nama_event, e.tanggal_event, w.tanggal, SUM(f.jumlah_pendaftaran) AS jumlah
            FROM fakta_pendaftaran_tenant f
            JOIN dim_event_lapak e ON e.sk_event_lapak = f.sk_event_lapak
            JOIN dim_waktu w ON w.sk_waktu = f.sk_waktu
            GROUP BY e.bk_id_event, e.nama_event, e.tanggal_event, w.tanggal");
        foreach ($harian as &$r) {
            $r['h_minus'] = (int) round((strtotime($r['tanggal_event']) - strtotime($r['tanggal'])) / 86400);
            $r['jumlah'] = (float) $r['jumlah'];
        }
        unset($r);

        $stok = $this->num($this->q("SELECT p.kategori_produk AS kategori, AVG(f.jumlah_produk_diajukan) AS rata_stok,
                SUM(f.jumlah_produk_diajukan) AS total_stok
            FROM fakta_pendaftaran_tenant f JOIN dim_produk p ON p.sk_produk = f.sk_produk
            GROUP BY p.kategori_produk ORDER BY total_stok DESC"), ['rata_stok', 'total_stok']);

        $k = $this->num($this->q("SELECT
                COUNT(DISTINCT CASE WHEN d.status_pendaftaran = 'Terverifikasi' THEN f.sk_pedagang END) AS tenant_terverifikasi,
                SUM(CASE WHEN d.status_pendaftaran = 'Terverifikasi' THEN f.jumlah_pendaftaran ELSE 0 END) AS diterima,
                SUM(CASE WHEN d.status_pendaftaran = 'Ditolak' THEN f.jumlah_pendaftaran ELSE 0 END) AS ditolak,
                SUM(CASE WHEN d.status_pendaftaran IN ('Menunggu Verifikasi', 'Menunggu Data Produk') THEN f.jumlah_pendaftaran ELSE 0 END) AS menunggu,
                SUM(f.jumlah_pendaftaran) AS total, AVG(f.jumlah_produk_diajukan) AS rata_stok
            FROM fakta_pendaftaran_tenant f JOIN dim_pedagang d ON d.sk_pedagang = f.sk_pedagang"),
            ['tenant_terverifikasi', 'diterima', 'ditolak', 'menunggu', 'total', 'rata_stok'])[0] ?? [];
        $diproses = ($k['diterima'] ?? 0) + ($k['ditolak'] ?? 0);
        $k['approval_rate'] = $diproses > 0 ? round($k['diterima'] / $diproses * 100, 1) : 0;

        return ['status' => $status, 'harian' => $harian, 'stok' => $stok, 'kpi' => $k];
    }
}
