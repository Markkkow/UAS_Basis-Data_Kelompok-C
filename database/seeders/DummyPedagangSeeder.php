<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo OLTP: 50 pedagang (demo01..demo50, password "password") dan
 * event CFD mingguan (tiap Minggu) dari 5 Januari 2025 sampai 20 Desember 2026 (3 event terakhir masih Aktif untuk demo pendaftaran),
 * lengkap dengan lapak, pendaftaran, laporan penjualan, dan detail penjualan.
 * Deterministik (seed tetap) dan aman dijalankan ulang.
 */
class DummyPedagangSeeder extends Seeder
{
    private const MULAI = '2025-01-05';
    private const AKHIR = '2026-12-20';

    public function run(): void
    {
        mt_srand(2025);
        $today = Carbon::today();

        $this->buatPedagangDanProduk();

        if (DB::table('event_cfd')->where('nama_event', 'like', 'CFD Demo %')->exists()) {
            $this->command?->info('Event demo sudah ada, dilewati. Pedagang & produk diperbarui.');
            return;
        }

        $pedagang = DB::table('pedagang')->where('username', 'like', 'demo%')->orderBy('username')->get();
        $produkByNik = DB::table('produk')->whereIn('nik_pedagang', $pedagang->pluck('nik_pedagang'))
            ->get()->keyBy('nik_pedagang');

        $venues = [
            ['Tunjungan', 'Jalan Tunjungan, Surabaya', 1.25],
            ['Darmo', 'Jalan Raya Darmo, Surabaya', 1.0],
            ['Taman Bungkul', 'Taman Bungkul, Surabaya', 1.1],
        ];
        $zona = [
            'Kuliner' => ['A' => 10, 'B' => 10, 'ukuran' => '2x2 m', 'lokasi' => 'Sisi Utara'],
            'Fashion' => ['C' => 6, 'D' => 6, 'ukuran' => '2x1.5 m', 'lokasi' => 'Sisi Tengah'],
            'Kerajinan' => ['E' => 8, 'ukuran' => '1.5x1.5 m', 'lokasi' => 'Sisi Selatan'],
            'Jasa & Lainnya' => ['F' => 6, 'ukuran' => '2x2 m', 'lokasi' => 'Ujung Jalan'],
        ];
        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $catatan = ['Penjualan ramai pagi hari', 'Stok habis sebelum jam 9', 'Hujan gerimis mengurangi pembeli',
            'Pembeli sepi di siang hari', 'Banyak pembeli rombongan sepeda', 'Lokasi lapak strategis',
            'Penjualan sesuai target', 'Ada pembeli grosir', 'Promo beli 2 gratis 1 berjalan baik', 'Penjualan stabil'];

        // kualitas tiap pedagang: memengaruhi laris/tidaknya dagangan
        $kualitas = [];
        foreach ($pedagang as $p) {
            $kualitas[$p->nik_pedagang] = 0.6 + mt_rand(0, 75) / 100;
        }

        $tgl = Carbon::parse(self::MULAI);
        $akhir = Carbon::parse(self::AKHIR);
        $i = 0;

        while ($tgl->lte($akhir)) {
            $venue = $venues[$i % 3];
            $selesai = $tgl->copy()->setTime(10, 0)->lt(now());
            $tren = 1 + 0.003 * $i;

            $idEvent = DB::table('event_cfd')->insertGetId([
                'nama_event' => 'CFD Demo ' . $venue[0] . ' ' . $tgl->day . ' ' . $bulan[$tgl->month - 1] . ' ' . $tgl->year,
                'tanggal_event' => $tgl->toDateString(),
                'waktu_mulai' => '06:00:00',
                'waktu_selesai' => '10:00:00',
                'lokasi_event' => $venue[1],
                'status_event' => $selesai ? 'Selesai' : 'Aktif',
                'tanggal_buka_pendaftaran' => $tgl->copy()->subDays(21)->toDateString(),
            ], 'id_event');

            // lapak
            $lapakRows = [];
            foreach ($zona as $kategori => $cfg) {
                foreach ($cfg as $baris => $jumlah) {
                    if (! is_int($jumlah)) {
                        continue;
                    }
                    for ($k = 1; $k <= $jumlah; $k++) {
                        $lapakRows[] = [
                            'id_event' => $idEvent, 'kategori_lapak' => $kategori, 'baris' => $baris, 'kolom' => $k,
                            'nomor_lapak' => $baris . $k, 'lokasi_lapak' => $venue[0] . ' - ' . $cfg['lokasi'],
                            'ukuran_lapak' => $cfg['ukuran'], 'status_lapak' => 'Tersedia',
                        ];
                    }
                }
            }
            DB::table('lapak_tenant')->insert($lapakRows);
            $lapakPerZona = DB::table('lapak_tenant')->where('id_event', $idEvent)
                ->orderBy('id_lapak')->get()->groupBy('kategori_lapak')
                ->map(fn ($g) => $g->pluck('id_lapak')->all())->all();

            // pendaftaran
            $daftarRows = []; $terpakai = [];
            foreach ($pedagang as $p) {
                if (! ($p->username === 'demo01' && $tgl->eq($akhir)) && mt_rand(1, 100) > ($selesai ? 58 : 45)) {
                    continue;
                }
                $produk = $produkByNik[$p->nik_pedagang];
                $z = $this->zonaProduk($produk->kategori_produk);
                $idLapak = array_shift($lapakPerZona[$z]);
                if ($idLapak === null) {
                    continue;
                }
                $terpakai[] = $idLapak;
                $hariSebelum = max(2, (int) round(3 + abs(mt_rand(-100, 100)) / 100 * 17));
                $status = $selesai ? 'Terverifikasi' : (mt_rand(1, 100) <= 70 ? 'Terverifikasi' : 'Menunggu Verifikasi');
                $tglDaftar = $tgl->copy()->subDays($hariSebelum);
                if ($selesai && mt_rand(1, 100) <= 6) {
                    $status = 'Ditolak';
                }
                $menungguProduk = $p->username === 'demo01' && $tgl->eq($akhir);
                if ($menungguProduk) { $status = 'Menunggu Data Produk'; }
                $daftarRows[] = [
                    'nik_pedagang' => $p->nik_pedagang, 'id_event' => $idEvent, 'id_lapak' => $idLapak,
                    'id_produk' => $menungguProduk ? null : $produk->id_produk, 'tanggal_pendaftaran' => $tglDaftar->toDateString(),
                    'status_pendaftaran' => $status,
                    'catatan_admin' => $status === 'Ditolak' ? 'Dokumen perizinan belum lengkap' : null,
                    'tanggal_verifikasi' => in_array($status, ['Menunggu Verifikasi', 'Menunggu Data Produk'], true) ? null : $tglDaftar->copy()->addDay()->toDateString(),
                ];
            }
            foreach (array_chunk($daftarRows, 100) as $chunk) {
                DB::table('pendaftaran_tenant')->insert($chunk);
            }
            $statusPerLapak = collect($daftarRows)->pluck('status_pendaftaran', 'id_lapak');
            foreach ($terpakai as $idLapak) {
                // lapak ditolak kembali kosong
                if ($statusPerLapak[$idLapak] !== 'Ditolak') {
                    DB::table('lapak_tenant')->where('id_lapak', $idLapak)->update(['status_lapak' => 'Dipesan']);
                }
            }

            // perizinan otomatis (diterbitkan saat verifikasi) dan notifikasi inbox
            $semuaDaftar = DB::table('pendaftaran_tenant')->where('id_event', $idEvent)->get();
            $izin = []; $inbox = [];
            $sudahDibaca = $tgl->lt(Carbon::parse('2026-11-01'));
            foreach ($semuaDaftar as $pd) {
                if (! in_array($pd->status_pendaftaran, ['Terverifikasi', 'Ditolak'], true)) { continue; }
                $diterima = $pd->status_pendaftaran === 'Terverifikasi';
                $tv = Carbon::parse($pd->tanggal_verifikasi)->setTime(9, 0);
                $izin[] = [
                    'nik_pedagang' => $pd->nik_pedagang, 'id_event' => $idEvent, 'jenis_perizinan' => 'Izin Berjualan CFD',
                    'tanggal_pengajuan' => $tv->toDateString(), 'tanggal_berlaku' => $tgl->toDateString(),
                    'status_perizinan' => $diterima ? 'Terverifikasi' : 'Ditolak', 'dokumen_perizinan' => '',
                ];
                $inbox[] = [
                    'nik_pedagang' => $pd->nik_pedagang, 'tipe' => $diterima ? 'diterima' : 'ditolak',
                    'judul' => $diterima ? 'Verifikasi Diterima' : 'Verifikasi Ditolak',
                    'pesan' => $diterima
                        ? 'Selamat! Pendaftaran Anda pada ' . $venue[0] . ' ' . $tgl->day . ' ' . $bulan[$tgl->month - 1] . ' ' . $tgl->year . ' telah berhasil diverifikasi oleh admin.'
                        : 'Pendaftaran Anda ditolak. Alasan: ' . $pd->catatan_admin,
                    'id_pendaftaran' => $pd->id_pendaftaran,
                    'read_at' => $sudahDibaca ? $tv->toDateTimeString() : null,
                    'created_at' => $tv->toDateTimeString(), 'updated_at' => $tv->toDateTimeString(),
                ];
            }
            foreach (array_chunk($izin, 100) as $chunk) { DB::table('perizinan')->insert($chunk); }
            foreach (array_chunk($inbox, 100) as $chunk) { DB::table('inbox_pedagang')->insert($chunk); }

            // laporan penjualan hanya untuk event yang sudah selesai
            if ($selesai) {
                $pend = DB::table('pendaftaran_tenant')->where('id_event', $idEvent)
                    ->where('status_pendaftaran', 'Terverifikasi')->get();
                $lapRows = [];
                foreach ($pend as $pd) {
                    $produk = $produkByNik[$pd->nik_pedagang];
                    $st = min(0.98, max(0.2, 0.5 * $kualitas[$pd->nik_pedagang] * ($venue[2] ** 0.6) * $tren * (0.82 + mt_rand(0, 33) / 100)));
                    $qty = (int) ($produk->stok_produk * $st);
                    $omzet = $qty * $produk->harga;
                    $modal = (int) (round($produk->stok_produk * $produk->harga * (0.32 + mt_rand(0, 23) / 100) / 1000) * 1000);
                    $lapRows[] = [
                        'id_pendaftaran' => $pd->id_pendaftaran, 'nik_pedagang' => $pd->nik_pedagang, 'id_event' => $idEvent,
                        'tanggal_laporan' => $tgl->toDateString() . ' 10:30:00', 'total_omzet' => $omzet,
                        'jumlah_terjual' => $qty, 'total_pendapatan' => $omzet, 'total_modal' => $modal,
                        'catatan_penjualan' => $catatan[array_rand($catatan)], 'updated_at' => $tgl->toDateString() . ' 10:30:00',
                    ];
                }
                foreach (array_chunk($lapRows, 100) as $chunk) {
                    DB::table('laporan_penjualan')->insert($chunk);
                }
                $detail = [];
                $lapIns = DB::table('laporan_penjualan')->where('id_event', $idEvent)->get()->keyBy('id_pendaftaran');
                foreach ($pend as $pd) {
                    $l = $lapIns[$pd->id_pendaftaran] ?? null;
                    if (! $l) { continue; }
                    $produk = $produkByNik[$pd->nik_pedagang];
                    $detail[] = [
                        'id_laporan' => $l->id_laporan, 'id_produk' => $produk->id_produk,
                        'jumlah_item_terjual' => $l->jumlah_terjual, 'harga_satuan' => $produk->harga,
                        'subtotal' => $l->total_omzet,
                    ];
                }
                foreach (array_chunk($detail, 100) as $chunk) {
                    DB::table('detail_penjualan')->insert($chunk);
                }
            }

            $tgl->addWeek();
            $i++;
        }

        $this->command?->info("$i event demo (2025-2026) beserta pendaftaran dan laporan berhasil dibuat.");
        $this->command?->info('Username pedagang: demo01 s/d demo50 | Password: password');
    }

    private function zonaProduk(?string $kategori): string
    {
        return match (true) {
            $kategori === 'Fashion' => 'Fashion',
            $kategori === 'Kerajinan' => 'Kerajinan',
            $kategori === 'Lainnya' => 'Jasa & Lainnya',
            default => 'Kuliner',
        };
    }

    private function buatPedagangDanProduk(): void
    {
        $namaDepan = ['Andi', 'Bima', 'Citra', 'Dinda', 'Eko', 'Fajar', 'Gita', 'Hana', 'Indra', 'Jihan', 'Kevin', 'Laras', 'Maya',
            'Nadia', 'Oscar', 'Putri', 'Raka', 'Salsa', 'Tio', 'Vina', 'Wahyu', 'Yuni', 'Zaki', 'Alya', 'Bagas', 'Cindy', 'Daffa',
            'Elsa', 'Farhan', 'Galih', 'Hendra', 'Intan', 'Joko', 'Karin', 'Lukman', 'Mila', 'Naufal', 'Olivia', 'Rian', 'Sinta',
            'Tegar', 'Ulfa', 'Vito', 'Wulan', 'Yoga', 'Zahra', 'Arman', 'Bella', 'Dion', 'Niken'];
        $usaha = [
            ['Kopi Sudut Kota', 'Es Kopi Susu', 'Minuman', 18000], ['Rasa Nusantara', 'Nasi Ayam Sambal', 'Makanan Berat', 22000],
            ['Sweet Corner', 'Brownies Mini', 'Makanan Ringan', 15000], ['Sate Senja', 'Sate Ayam', 'Makanan Berat', 28000],
            ['Jajan Pasar Kita', 'Kue Tradisional', 'Makanan Ringan', 12000], ['Teh Taman', 'Teh Lemon', 'Minuman', 10000],
            ['Burger Lokal', 'Burger Beef', 'Makanan Berat', 25000], ['Craft Corner', 'Gantungan Kunci', 'Kerajinan', 15000],
            ['Anyaman Nusa', 'Tas Anyaman Pandan', 'Kerajinan', 85000], ['Lilin Wangi', 'Lilin Aromaterapi', 'Kerajinan', 35000],
            ['Fashion Jalanan', 'Kaos Lokal', 'Fashion', 85000], ['Batik Arek', 'Kemeja Batik', 'Fashion', 140000],
        ];
        $hash = Hash::make('password');

        for ($i = 1; $i <= 50; $i++) {
            $kode = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $u = $usaha[($i - 1) % count($usaha)];
            $nik = '357800000000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);

            DB::table('pedagang')->updateOrInsert(['username' => 'demo' . $kode], [
                'nik_pedagang' => $nik,
                'nama_pedagang' => $namaDepan[$i - 1] . ' ' . ['Pratama', 'Saputra', 'Lestari', 'Ramadhan', 'Permata'][($i - 1) % 5],
                'nama_usaha' => $u[0] . ' ' . $kode,
                'sosial_media_usaha' => '@' . strtolower(str_replace(' ', '', $u[0])) . $kode,
                'no_telepon' => '08123000' . str_pad((string) $i, 6, '0', STR_PAD_LEFT),
                'email' => 'pedagang' . $kode . '@cfd-demo.test',
                'alamat' => 'Jl. Darmo No. ' . (10 + $i) . ', Surabaya',
                'ktp_pedagang' => null, 'password' => $hash, 'status_verifikasi' => 'Terverifikasi',
            ]);

            DB::table('produk')->updateOrInsert(['nik_pedagang' => $nik, 'nama_produk' => $u[1]], [
                'kategori_produk' => $u[2], 'harga' => $u[3] + (($i * 7) % 5) * 1000,
                'stok_produk' => str_contains('Kerajinan Fashion', $u[2]) ? 30 + (($i * 13) % 31) : 120 + (($i * 17) % 181),
                'deskripsi_produk' => 'Data demo untuk pengujian dashboard penjualan.', 'foto_produk' => null,
            ]);
        }
    }
}
