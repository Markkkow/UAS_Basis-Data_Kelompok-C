@extends('layouts.app')

@section('title', 'Peta Lapak - CFD Surabaya')

@push('styles')
<style>
    :root{--pt-ink:#1e2a26;--pt-steel:#1a7a4c;--pt-sky:#38a16f;--pt-earth:#ff9f1c;--pt-mist:#e7f5ee;--pt-slate:#76848F}
    .peta-shell{position:relative;border-radius:1.75rem;overflow:hidden;background:#dfeae4;box-shadow:0 24px 60px rgba(30,42,38,.16);border:1px solid rgba(255,255,255,.7)}
    .peta-stage{height:clamp(620px,84vh,880px);position:relative;cursor:grab}
    .peta-stage:active{cursor:grabbing}
    .street3d-fallback{height:100%;display:flex;align-items:center;justify-content:center;color:#5b6b73;padding:2rem;text-align:center}
    .peta-overlay{position:absolute;inset:0;pointer-events:none;z-index:2}
    .gp{pointer-events:auto;background:rgba(255,255,255,.74);backdrop-filter:blur(16px) saturate(1.3);-webkit-backdrop-filter:blur(16px) saturate(1.3);border:1px solid rgba(255,255,255,.75);border-radius:1.15rem;box-shadow:0 10px 30px rgba(30,42,38,.12);color:var(--pt-ink)}
    .gp-left{position:absolute;left:16px;top:16px;width:304px;max-height:calc(100% - 32px);overflow:auto;display:flex;flex-direction:column;gap:12px;background:none;border:0;box-shadow:none;backdrop-filter:none;padding:0}
    .gp-left .gp{padding:14px 16px}
    .gp-right{position:absolute;right:16px;top:16px;bottom:16px;width:330px;display:flex;flex-direction:column;overflow:hidden}
    .gp-mode{position:absolute;top:16px;left:50%;transform:translateX(-50%);display:flex;padding:5px;gap:4px;border-radius:999px}
    .gp-sel{position:absolute;bottom:16px;left:50%;transform:translateX(-50%);width:340px;padding:14px 16px}
    .pt-h{font-family:'Poppins',sans-serif;font-weight:600;font-size:.82rem;color:var(--pt-slate);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.5rem}
    .pt-big{font-family:'Poppins',sans-serif;font-weight:700;font-size:1.65rem;line-height:1}
    .pt-sub{font-size:.76rem;color:#6b7a82}
    .pt-seg{display:flex;height:9px;border-radius:99px;overflow:hidden;background:#dfe6e8;gap:2px}
    .pt-seg span{display:block;height:100%;transition:width .5s}
    .pt-legend{display:flex;justify-content:space-between;font-size:.72rem;color:#52626a;margin-top:.45rem}
    .pt-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:.3rem}
    .pt-zone{display:flex;align-items:center;gap:.6rem;font-size:.82rem;margin-bottom:.55rem}
    .pt-zone:last-child{margin-bottom:0}
    .pt-zone .bar{flex:1;height:6px;border-radius:99px;background:#dfe6e8;overflow:hidden}.pt-zone .bar i{display:block;height:100%;border-radius:99px}
    .pt-zone b{font-weight:600;min-width:84px}.pt-zone small{color:#6b7a82;min-width:38px;text-align:right}
    .pt-mode{border:0;background:transparent;border-radius:999px;padding:.45rem 1rem;font-size:.82rem;font-weight:600;color:#53636b;transition:all .15s}
    .pt-mode:hover{background:rgba(26,122,76,.1)}
    .pt-mode.on{background:var(--pt-ink);color:#fff;box-shadow:0 4px 12px rgba(30,42,38,.3)}
    .pt-tabs{display:flex;padding:12px 12px 0;gap:4px}
    .pt-tab{flex:1;border:0;background:rgba(118,132,143,.12);border-radius:.7rem;padding:.45rem 0;font-size:.78rem;font-weight:600;color:#5b6b73}
    .pt-tab.on{background:var(--pt-ink);color:#fff}
    .pt-list{flex:1;overflow:auto;padding:8px 12px 12px}
    .pt-item{display:flex;align-items:center;gap:.7rem;padding:.6rem .35rem;border-bottom:1px solid rgba(118,132,143,.18);cursor:pointer;border-radius:.6rem;transition:background .12s}
    .pt-item:hover{background:rgba(56,161,111,.13)}.pt-item.on{background:rgba(242,179,31,.18)}
    .pt-badge{width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.82rem;flex:0 0 38px}
    .pt-item .t{flex:1;min-width:0}.pt-item .t b{display:block;font-size:.86rem;font-weight:600}.pt-item .t span{font-size:.74rem;color:#6b7a82}
    .pt-pill{font-size:.68rem;font-weight:700;border-radius:99px;padding:.2rem .55rem;white-space:nowrap}
    .st-Tersedia{background:#dff3ea;color:#23785a}.st-Dipesan{background:#e7ecee;color:#5f6e76}.st-Perbaikan{background:#fdecd2;color:#a8620b}.st-Milik{background:#fff0c2;color:#8c6500}
    .pt-btn{border:0;border-radius:.8rem;background:var(--pt-steel);color:#fff;font-weight:600;font-size:.86rem;padding:.6rem 1rem;width:100%;transition:all .15s;text-align:center;display:block;text-decoration:none}
    .pt-btn:hover{background:#125c39;color:#fff}.pt-btn[disabled]{background:#aab5bb;cursor:not-allowed}
    .pt-btn.ghost{background:rgba(26,122,76,.1);color:var(--pt-steel)}
    .pt-tip{position:absolute;z-index:5;pointer-events:none;background:rgba(30,42,38,.92);color:#fff;border-radius:.7rem;padding:.45rem .7rem;font-size:.78rem;transform:translate(14px,14px);display:none;white-space:nowrap}
    .pt-x{border:0;background:transparent;color:#6b7a82;font-size:1.1rem;line-height:1;padding:0}
    .pt-select{border:1px solid rgba(118,132,143,.3);border-radius:.7rem;font-size:.84rem;padding:.4rem .6rem;background:rgba(255,255,255,.8);width:100%}
    .pt-demo{position:absolute;left:50%;top:70px;transform:translateX(-50%);z-index:3;background:rgba(174,140,96,.95);color:#fff;border-radius:99px;padding:.35rem .9rem;font-size:.76rem;font-weight:600;pointer-events:none}
    @media (max-width:991.98px){
        .peta-stage{height:62vh;min-height:420px}
        .peta-overlay{position:static;display:flex;flex-direction:column;gap:12px;padding:12px;background:#eef3f0}
        .gp-left,.gp-right,.gp-mode,.gp-sel{position:static;width:auto;transform:none;max-height:none}
        .gp-left{overflow:visible}
        .gp-right{max-height:420px}
        .gp-mode{position:absolute;top:12px;left:50%;transform:translateX(-50%);z-index:3}
        .peta-stage{position:relative}
        .gp-sel{order:-1}
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
    <div>
        <h1 class="h3 fw-bold mb-1">Peta Lapak</h1>
        <p class="text-muted mb-0">Jelajahi jalan CFD, putar dengan drag, zoom dengan scroll, lalu klik lapak untuk melihat detail.</p>
    </div>
    <a href="{{ route('lapak.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill"><i class="bi bi-grid-3x3-gap me-1"></i>Tampilan daftar</a>
</div>

<div class="peta-shell">
    <div class="peta-stage" id="stage"></div>
    <div class="pt-tip" id="tip"></div>
    @if($payload['demo'])<div class="pt-demo"><i class="bi bi-info-circle me-1"></i>Peta contoh: belum ada event aktif</div>@endif

    <div class="peta-overlay">
        <div class="gp-left">
            <div class="gp">
                <div class="pt-h">Event</div>
                <select id="evSel" class="pt-select mb-2"></select>
                <div class="pt-sub" id="evMeta"></div>
            </div>
            <div class="gp">
                <div class="pt-h">Okupansi lapak</div>
                <div class="d-flex align-items-end justify-content-between mb-2"><div class="pt-big" id="occPct">0%</div><div class="pt-sub text-end"><span id="occTxt"></span></div></div>
                <div class="pt-seg" id="occBar"></div>
                <div class="pt-legend"><span><i class="pt-dot" style="background:#3DAA7D"></i>Tersedia <b id="nT"></b></span><span><i class="pt-dot" style="background:#9AA5AB"></i>Dipesan <b id="nD"></b></span><span><i class="pt-dot" style="background:#E08A1E"></i>Perbaikan <b id="nP"></b></span></div>
            </div>
            <div class="gp">
                <div class="pt-h">Per zona</div>
                <div id="zones"></div>
            </div>
            <div class="gp">
                <div class="pt-h">Keterangan</div>
                <div class="pt-sub d-flex flex-column gap-1">
                    <span><i class="pt-dot" style="background:#3DAA7D"></i>Pin hijau: lapak tersedia</span>
                    <span><i class="pt-dot" style="background:#F2B31F"></i>Pin &amp; lingkaran emas: lapak Anda / terpilih</span>
                    <span><i class="pt-dot" style="background:#9AA5AB"></i>Atap pucat: sudah dipesan</span>
                </div>
            </div>
        </div>

        <div class="gp gp-mode" role="group" aria-label="Sudut pandang">
            <button class="pt-mode on" data-view="persp">Perspektif</button>
            <button class="pt-mode" data-view="atas">Atas</button>
            <button class="pt-mode" data-view="jalan">Jalan</button>
        </div>

        <div class="gp gp-right">
            <div class="pt-tabs" id="tabs">
                <button class="pt-tab on" data-f="semua">Semua</button>
                <button class="pt-tab" data-f="Tersedia">Tersedia</button>
                <button class="pt-tab" data-f="Dipesan">Dipesan</button>
            </div>
            <div class="px-3 pt-2"><select id="zoneSel" class="pt-select"><option value="">Semua zona</option></select></div>
            <div class="pt-list" id="list"></div>
        </div>

        <div class="gp gp-sel" id="sel" hidden></div>
    </div>
</div>
@endsection

@push('scripts')
<script>window.PETA = @json($payload); window.PETA_CSRF = @json(csrf_token());</script>
<script src="{{ parse_url(asset('js/cfd3d.js'), PHP_URL_PATH) }}"></script>
<script src="{{ parse_url(asset('js/peta.js'), PHP_URL_PATH) }}"></script>
@endpush
