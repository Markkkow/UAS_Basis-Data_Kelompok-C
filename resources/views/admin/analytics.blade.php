@extends('layouts.app')

@section('title', 'Analytics - CFD Surabaya')

@push('styles')
<style>
    .an-hero{background:linear-gradient(125deg,#14211b,#1f4636 60%,#1a7a4c);color:#fff;border-radius:1.6rem;padding:1.8rem 2rem;position:relative;overflow:hidden}
    .an-hero:before{content:"";position:absolute;width:300px;height:300px;border-radius:50%;right:-90px;top:-150px;background:rgba(255,255,255,.07)}
    .an-hero:after{content:"";position:absolute;width:180px;height:180px;border-radius:50%;right:140px;bottom:-110px;background:rgba(255,159,28,.12)}
    .an-hero-stat{background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.14);border-radius:1rem;padding:.8rem 1rem;backdrop-filter:blur(4px)}
    .an-hero-stat small{opacity:.75;font-size:.74rem;text-transform:uppercase;letter-spacing:.04em}
    .an-hero-stat div{font-family:'Poppins',sans-serif;font-weight:700;font-size:1.25rem}

    .an-tabs{display:inline-flex;gap:.25rem;background:#fff;border:1px solid #e4ebe7;border-radius:999px;padding:.3rem;box-shadow:0 2px 10px rgba(20,40,30,.05);max-width:100%;overflow-x:auto}
    .an-tabs .nav-link{border-radius:999px;color:#5d6a64;font-weight:600;font-size:.88rem;padding:.55rem 1.1rem;white-space:nowrap;transition:all .18s}
    .an-tabs .nav-link:hover{color:var(--cfd-green);background:var(--cfd-green-light)}
    .an-tabs .nav-link.active{background:var(--cfd-green);color:#fff;box-shadow:0 4px 12px rgba(26,122,76,.28)}

    .kpi{background:#fff;border:1px solid #e4ebe7;border-radius:1.15rem;padding:1.05rem 1.15rem;height:100%;display:flex;gap:.9rem;align-items:center;transition:transform .18s,box-shadow .18s}
    .kpi:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(20,40,30,.08)}
    .kpi-icon{flex:0 0 46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:1.25rem;background:var(--cfd-green-light);color:var(--cfd-green)}
    .kpi-icon.warn{background:#fff4e0;color:#c77800}.kpi-icon.blue{background:#e8f1fc;color:#257de0}.kpi-icon.bad{background:#fdeceb;color:#c8372d}
    .kpi-label{font-size:.76rem;color:#728078;text-transform:uppercase;letter-spacing:.03em}
    .kpi-value{font-family:'Poppins',sans-serif;font-weight:700;font-size:1.3rem;line-height:1.25}
    .kpi-note{font-size:.75rem;color:#8a968f}

    .insight{display:flex;gap:.7rem;align-items:flex-start;background:#f4faf7;border:1px solid #d9eee2;border-radius:1rem;padding:.85rem 1.1rem;font-size:.88rem;color:#3d4a44}
    .insight i{color:var(--cfd-green);font-size:1.1rem;margin-top:.05rem}

    .chart-card{border:1px solid #e4ebe7;border-radius:1.3rem;background:#fff;height:100%;transition:box-shadow .18s}
    .chart-card:hover{box-shadow:0 10px 28px rgba(20,40,30,.07)}
    .chart-title{font-family:'Poppins',sans-serif;font-weight:600;font-size:1.02rem;margin:0}
    .chart-sub{font-size:.8rem;color:#78857e}
    .chart-box{position:relative;height:320px}.chart-box.tall{height:380px}
    .chart-table{max-height:380px;overflow:auto}
    .chart-table table{font-size:.82rem}.chart-table th{position:sticky;top:0;background:#f6f9f7;color:#5d6a64;font-weight:600}
    .btn-view{border:1px solid #e0e8e3;background:#fff;color:#5d6a64;border-radius:.6rem;font-size:.78rem;padding:.25rem .6rem}
    .btn-view:hover,.btn-view.on{background:var(--cfd-green-light);color:var(--cfd-green);border-color:#cfe6d9}
    .an-select{border-radius:.6rem;font-size:.8rem;border-color:#e0e8e3;padding:.25rem 2rem .25rem .6rem}
    .rank{display:inline-flex;width:24px;height:24px;border-radius:8px;background:#eef3f0;color:#5d6a64;font-weight:700;font-size:.75rem;align-items:center;justify-content:center}
    .rank.r1{background:#fff1cf;color:#a86b00}.rank.r2{background:#eceff1;color:#56636b}.rank.r3{background:#fbe5d6;color:#a4501d}
    .tab-pane.fade.show{animation:anIn .3s ease}
    @keyframes anIn{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
    @media(max-width:767.98px){.an-hero{padding:1.3rem}.chart-box,.chart-box.tall{height:300px}}
</style>
@endpush

@section('content')
@php
    $p = $data['penjualan']; $k = $data['keuangan']; $d = $data['pendaftaran'];
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $kt = $k['total']; $kp = $d['kpi'];
    $ada = !empty($k['event']);
    $evTop = collect($k['event'])->sortByDesc('omzet')->first();
    $zonaTop = collect($p['zona'])->groupBy('kategori_lapak')->map(fn ($g) => $g->sum('omzet'))->sortDesc();
    $lokTop = collect($p['zona'])->groupBy('lokasi_event')->map(fn ($g) => $g->sum('omzet'))->sortDesc();
    $puncakH = collect($d['harian'])->groupBy('h_minus')->map(fn ($g) => $g->sum('jumlah'))->sortDesc();
    $evAkhir = collect($k['event'])->last();
@endphp

<div class="an-hero shadow-soft mb-4">
    <div class="position-relative" style="z-index:1">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <span class="badge rounded-pill bg-light text-success mb-2"><i class="bi bi-bar-chart-line me-1"></i>Analytics</span>
                <h1 class="h3 fw-bold mb-1">Ringkasan Kinerja CFD Surabaya</h1>
            </div>
            @if($ada)
            <span class="badge rounded-pill bg-white bg-opacity-10 border border-light border-opacity-25 fw-normal py-2 px-3"><i class="bi bi-calendar3 me-1"></i>{{ count($k['event']) }} event selesai · terakhir {{ \Carbon\Carbon::parse($evAkhir['tanggal_event'])->translatedFormat('d M Y') }}</span>
            @endif
        </div>
        <div class="row g-2 g-md-3">
            <div class="col-6 col-md-3"><div class="an-hero-stat"><small>Total omzet</small><div>{{ $rp($kt['omzet'] ?? 0) }}</div></div></div>
            <div class="col-6 col-md-3"><div class="an-hero-stat"><small>Laba bersih</small><div>{{ $rp($kt['laba'] ?? 0) }}</div></div></div>
            <div class="col-6 col-md-3"><div class="an-hero-stat"><small>Item terjual</small><div>{{ number_format($p['total']['unit'], 0, ',', '.') }}</div></div></div>
            <div class="col-6 col-md-3"><div class="an-hero-stat"><small>Tenant terverifikasi</small><div>{{ (int) ($kp['tenant_terverifikasi'] ?? 0) }}</div></div></div>
        </div>
    </div>
</div>

@unless($ada)
<div class="card border-0 shadow-sm rounded-4"><div class="card-body text-center py-5">
    <i class="bi bi-database-x fs-1 text-success"></i>
    <h4 class="fw-bold mt-3">Data analytics belum tersedia</h4>
    <p class="text-muted mb-0">Tabel data warehouse masih kosong. Jalankan ETL atau <code>php artisan db:seed --class=DwDummySeeder</code>.</p>
</div></div>
@else

<div class="mb-4"><ul class="an-tabs nav" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-penjualan" data-hash="penjualan"><i class="bi bi-bag-check me-1"></i>Penjualan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-keuangan" data-hash="keuangan"><i class="bi bi-cash-coin me-1"></i>Keuangan</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-pendaftaran" data-hash="pendaftaran"><i class="bi bi-person-plus me-1"></i>Pendaftaran</button></li>
</ul></div>

<div class="tab-content">
{{-- ===== PENJUALAN ===== --}}
<div class="tab-pane fade show active" id="tab-penjualan">
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon"><i class="bi bi-cash-stack"></i></div><div><div class="kpi-label">Total omzet</div><div class="kpi-value">{{ $rp($p['total']['omzet']) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon blue"><i class="bi bi-box-seam"></i></div><div><div class="kpi-label">Item terjual</div><div class="kpi-value">{{ number_format($p['total']['unit'], 0, ',', '.') }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon warn"><i class="bi bi-tags"></i></div><div><div class="kpi-label">Kategori terlaris <span class="text-muted">(omzet)</span></div><div class="kpi-value fs-6">{{ $p['kategori'][0]['kategori'] ?? '-' }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon"><i class="bi bi-trophy"></i></div><div><div class="kpi-label">Produk terlaris <span class="text-muted">(omzet)</span></div><div class="kpi-value fs-6">{{ $p['top_omzet'][0]['nama_produk'] ?? '-' }}</div></div></div></div>
    </div>
    <div class="insight mb-4"><i class="bi bi-lightbulb-fill"></i><div>Zona dengan omzet terbesar adalah <strong>{{ $zonaTop->keys()->first() }}</strong> ({{ $rp($zonaTop->first() ?? 0) }}). Lokasi event paling menguntungkan: <strong>{{ $lokTop->keys()->first() }}</strong>.</div></div>
    <div class="row g-4">
        <div class="col-lg-7"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div><h5 class="chart-title">10 Produk Terlaris</h5><div class="chart-sub" id="topSub">Berdasarkan omzet</div></div>
                <div class="d-flex gap-2"><select id="topMetric" class="form-select form-select-sm an-select w-auto"><option value="omzet">Omzet</option><option value="unit">Unit</option></select><button class="btn-view" data-table-for="chTopProduk"><i class="bi bi-table me-1"></i>Tabel</button></div>
            </div>
            <div class="chart-box tall" data-box-for="chTopProduk"><canvas id="chTopProduk"></canvas></div>
        </div></div>
        <div class="col-lg-5"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3"><div><h5 class="chart-title">Porsi per Kategori</h5><div class="chart-sub" id="kategoriSub">Kontribusi tiap kategori produk berdasarkan omzet</div></div><div class="d-flex gap-2"><select id="kategoriMetric" class="form-select form-select-sm an-select w-auto" aria-label="Ukuran"><option value="omzet">Omzet</option><option value="unit">Unit</option></select><button class="btn-view" data-table-for="chKategori"><i class="bi bi-table me-1"></i>Tabel</button></div></div>
            <div class="chart-box tall" data-box-for="chKategori"><canvas id="chKategori"></canvas></div>
        </div></div>
        <div class="col-12"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><div><h5 class="chart-title">Omzet per Zona Lapak &amp; Lokasi Event</h5><div class="chart-sub">Membandingkan zona di tiap lokasi</div></div><button class="btn-view" data-table-for="chZona"><i class="bi bi-table me-1"></i>Tabel</button></div>
            <div class="chart-box" data-box-for="chZona"><canvas id="chZona"></canvas></div>
        </div></div>
    </div>
</div>

{{-- ===== KEUANGAN ===== --}}
<div class="tab-pane fade" id="tab-keuangan">
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl"><div class="kpi"><div class="kpi-icon"><i class="bi bi-cash-stack"></i></div><div><div class="kpi-label">Total omzet</div><div class="kpi-value">{{ $rp($kt['omzet'] ?? 0) }}</div></div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="kpi-icon warn"><i class="bi bi-wallet2"></i></div><div><div class="kpi-label">Total modal</div><div class="kpi-value">{{ $rp($kt['modal'] ?? 0) }}</div></div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></div><div><div class="kpi-label">Laba bersih</div><div class="kpi-value {{ ($kt['laba'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">{{ $rp($kt['laba'] ?? 0) }}</div><div class="kpi-note">Margin {{ number_format($kt['margin'] ?? 0, 1, ',', '.') }}%</div></div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="kpi-icon bad"><i class="bi bi-exclamation-triangle"></i></div><div><div class="kpi-label">Laporan rugi</div><div class="kpi-value">{{ (int) ($kt['laporan_rugi'] ?? 0) }}<span class="fs-6 text-muted fw-normal"> / {{ (int) ($kt['laporan'] ?? 0) }}</span></div></div></div></div>
        <div class="col-6 col-xl"><div class="kpi"><div class="kpi-icon blue"><i class="bi bi-shop"></i></div><div><div class="kpi-label">UMKM sudah ikut event</div><div class="kpi-value">{{ (int) ($kt['umkm'] ?? 0) }}</div><div class="kpi-note">punya laporan penjualan</div></div></div></div>
    </div>
    <div class="insight mb-4"><i class="bi bi-lightbulb-fill"></i><div>Omzet tertinggi ada di <strong>{{ $evTop['nama_event'] ?? '-' }}</strong> ({{ $rp($evTop['omzet'] ?? 0) }}). Margin keseluruhan {{ number_format($kt['margin'] ?? 0, 1, ',', '.') }}%, dengan {{ (int) ($kt['laporan_rugi'] ?? 0) }} laporan mencatat rugi.</div></div>
    <div class="row g-4">
        <div class="col-12"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div><h5 class="chart-title">Omzet, Modal &amp; Laba</h5><div class="chart-sub" id="eventKeuSub"></div></div>
                @php $thnList = collect($k['tahun'] ?? [])->pluck('tahun')->sortDesc()->values(); @endphp
                <div class="d-flex gap-2 flex-wrap">
                    <select id="eventPeriode" class="form-select form-select-sm an-select w-auto" aria-label="Periode"><option value="bulan" selected>Per bulan</option><option value="minggu">Per minggu</option><option value="tahun">Per tahun</option><option value="event">Per event</option></select>
                    <select id="eventTahun" class="form-select form-select-sm an-select w-auto" aria-label="Tahun"><option value="all">Semua tahun</option>@foreach($thnList as $th)<option value="{{ $th }}" @selected($loop->first)>{{ $th }}</option>@endforeach</select>
                    <button class="btn-view" data-table-for="chEventKeu"><i class="bi bi-table me-1"></i>Tabel</button>
                </div>
            </div>
            <div class="chart-box tall" data-box-for="chEventKeu"><canvas id="chEventKeu"></canvas></div>
        </div></div>
        <div class="col-12"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div><h5 class="chart-title">Tren Pendapatan &amp; Laba</h5><div class="chart-sub">Perkembangan antar periode</div></div>
                <div class="d-flex gap-2 flex-wrap">
                    <select id="trenPeriode" class="form-select form-select-sm an-select w-auto" aria-label="Periode"><option value="bulan" selected>Per bulan</option><option value="minggu">Per minggu</option><option value="tahun">Per tahun</option></select>
                    <select id="trenTahun" class="form-select form-select-sm an-select w-auto" aria-label="Tahun"><option value="all">Semua tahun</option>@foreach($thnList as $th)<option value="{{ $th }}" @selected($loop->first)>{{ $th }}</option>@endforeach</select>
                    <button class="btn-view" data-table-for="chTren"><i class="bi bi-table me-1"></i>Tabel</button>
                </div>
            </div>
            <div class="chart-box" data-box-for="chTren"><canvas id="chTren"></canvas></div>
        </div></div>
        <div class="col-lg-4"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><div><h5 class="chart-title">Status Laporan</h5><div class="chart-sub">Laporan untung vs rugi (semua periode)</div></div><button class="btn-view" data-table-for="chLapDonut"><i class="bi bi-table me-1"></i>Tabel</button></div>
            <div class="chart-box tall" data-box-for="chLapDonut"><canvas id="chLapDonut"></canvas></div>
        </div></div>
        <div class="col-lg-8"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div><h5 class="chart-title">Laporan Untung &amp; Rugi per Periode</h5><div class="chart-sub">Jumlah laporan penjualan menurut hasilnya</div></div>
                <div class="d-flex gap-2 flex-wrap">
                    <select id="lapPeriode" class="form-select form-select-sm an-select w-auto" aria-label="Periode"><option value="bulan" selected>Per bulan</option><option value="minggu">Per minggu</option><option value="tahun">Per tahun</option></select>
                    <select id="lapTahun" class="form-select form-select-sm an-select w-auto" aria-label="Tahun"><option value="all">Semua tahun</option>@foreach($thnList as $th)<option value="{{ $th }}" @selected($loop->first)>{{ $th }}</option>@endforeach</select>
                    <button class="btn-view" data-table-for="chLapPeriode"><i class="bi bi-table me-1"></i>Tabel</button>
                </div>
            </div>
            <div class="chart-box tall" data-box-for="chLapPeriode"><canvas id="chLapPeriode"></canvas></div>
        </div></div>
        <div class="col-lg-6"><div class="chart-card p-4">
            <h5 class="chart-title">Leaderboard UMKM</h5><div class="chart-sub mb-3">10 UMKM dengan laba tertinggi</div>
            <div class="chart-box tall"><canvas id="chUmkm"></canvas></div>
        </div></div>
        <div class="col-lg-6"><div class="chart-card p-4">
            <h5 class="chart-title">Peringkat UMKM</h5><div class="chart-sub mb-3">Pendapatan dan laba tiap UMKM</div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th></th><th>Usaha</th><th class="text-end">Pendapatan</th><th class="text-end">Laba</th></tr></thead>
                <tbody>@foreach($k['umkm'] as $i => $r)<tr><td><span class="rank {{ $i < 3 ? 'r'.($i + 1) : '' }}">{{ $i + 1 }}</span></td><td><strong>{{ $r['nama_usaha'] }}</strong><div class="small text-muted">{{ $r['nama_pedagang'] }}</div></td><td class="text-end">{{ $rp($r['pendapatan']) }}</td><td class="text-end fw-semibold {{ $r['laba'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $rp($r['laba']) }}</td></tr>@endforeach</tbody>
            </table></div>
        </div></div>
    </div>
</div>

{{-- ===== PENDAFTARAN ===== --}}
<div class="tab-pane fade" id="tab-pendaftaran">
    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon"><i class="bi bi-patch-check"></i></div><div><div class="kpi-label">Tenant terverifikasi</div><div class="kpi-value">{{ (int) ($kp['tenant_terverifikasi'] ?? 0) }}</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon blue"><i class="bi bi-percent"></i></div><div><div class="kpi-label">Approval rate</div><div class="kpi-value">{{ number_format($kp['approval_rate'] ?? 0, 1, ',', '.') }}%</div><div class="kpi-note">diterima / (diterima + ditolak)</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon warn"><i class="bi bi-hourglass-split"></i></div><div><div class="kpi-label">Total pendaftaran</div><div class="kpi-value">{{ (int) ($kp['total'] ?? 0) }}</div><div class="kpi-note">{{ (int) ($kp['menunggu'] ?? 0) }} menunggu verifikasi</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-icon"><i class="bi bi-boxes"></i></div><div><div class="kpi-label">Rata-rata stok diajukan</div><div class="kpi-value">{{ number_format($kp['rata_stok'] ?? 0, 1, ',', '.') }}</div></div></div></div>
    </div>
    <div class="insight mb-4"><i class="bi bi-lightbulb-fill"></i><div>Pendaftaran paling ramai terjadi pada <strong>H-{{ $puncakH->keys()->first() }}</strong>. Saat ini {{ (int) ($kp['menunggu'] ?? 0) }} pendaftaran masih menunggu verifikasi admin.</div></div>
    <div class="row g-4">
        <div class="col-lg-7"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div><h5 class="chart-title">Pendaftar per Periode</h5><div class="chart-sub" id="statusSub">Dipecah menurut status verifikasi</div></div>
                @php $thnDaftar = collect($d['status'] ?? [])->map(fn ($r) => substr((string) $r['tanggal_event'], 0, 4))->unique()->sortDesc()->values(); @endphp
                <div class="d-flex gap-2 flex-wrap">
                    <select id="statusPeriode" class="form-select form-select-sm an-select w-auto" aria-label="Periode"><option value="bulan" selected>Per bulan</option><option value="minggu">Per minggu</option><option value="tahun">Per tahun</option><option value="event">Per event</option></select>
                    <select id="statusTahun" class="form-select form-select-sm an-select w-auto" aria-label="Tahun"><option value="all">Semua tahun</option>@foreach($thnDaftar as $th)<option value="{{ $th }}" @selected($loop->first)>{{ $th }}</option>@endforeach</select>
                    <button class="btn-view" data-table-for="chStatus"><i class="bi bi-table me-1"></i>Tabel</button>
                </div>
            </div>
            <div class="chart-box tall" data-box-for="chStatus"><canvas id="chStatus"></canvas></div>
        </div></div>
        <div class="col-lg-5"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-3"><div><h5 class="chart-title">Total Stok per Kategori</h5><div class="chart-sub">Total stok yang diajukan sebelum event</div></div><button class="btn-view" data-table-for="chStok"><i class="bi bi-table me-1"></i>Tabel</button></div>
            <div class="chart-box tall" data-box-for="chStok"><canvas id="chStok"></canvas></div>
        </div></div>
        <div class="col-12"><div class="chart-card p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div><h5 class="chart-title">Tren Pendaftaran Menjelang Event</h5><div class="chart-sub">H-n = n hari sebelum hari pelaksanaan</div></div>
                <div class="d-flex gap-2"><select id="harianEvent" class="form-select form-select-sm an-select w-auto"><option value="all">Semua event</option>@foreach(collect($d['status'])->unique('bk_id_event') as $e)<option value="{{ $e['bk_id_event'] }}">{{ $e['nama_event'] }}</option>@endforeach</select><button class="btn-view" data-table-for="chHarian"><i class="bi bi-table me-1"></i>Tabel</button></div>
            </div>
            <div class="chart-box" data-box-for="chHarian"><canvas id="chHarian"></canvas></div>
        </div></div>
    </div>
</div>
</div>
@endunless
@endsection

@push('scripts')
<script>window.DW_DATA = @json($data);</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="{{ asset('js/analytics.js') }}?v={{ filemtime(public_path('js/analytics.js')) }}"></script>
@endpush
