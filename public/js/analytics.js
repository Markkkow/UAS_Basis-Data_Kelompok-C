/* Dashboard Analytics CFD Surabaya. Membaca window.DW_DATA (lihat DwAnalyticsService). */
(function () {
    'use strict';
    var D = window.DW_DATA;
    // Palet kategorikal berurutan tetap (biru, oranye, aqua, kuning, magenta, hijau) - lihat dataviz/palette.md
    var C = ['#257de0', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#008a17'];
    var INK = '#191919', MUTED = '#666666', GRID = '#e9ecea', SURFACE = '#ffffff';
    var nf = new Intl.NumberFormat('id-ID'), cf = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
    var rp = function (v) { return 'Rp' + nf.format(Math.round(v)); };
    var rpShort = function (v) { return 'Rp' + cf.format(v); };

    Chart.defaults.font.family = "'Poppins','Segoe UI',sans-serif";
    Chart.defaults.color = MUTED;
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.tooltip.padding = 10;

    var charts = {};
    /* Persentase langsung tampil di irisan donut + legenda (tanpa hover) */
    function pctOf(ds, i) {
        var t = ds.data.reduce(function (a, b) { return a + (+b || 0); }, 0);
        return t ? ds.data[i] / t * 100 : 0;
    }
    var donutPct = {
        id: 'donutPct',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx, meta = chart.getDatasetMeta(0), ds = chart.data.datasets[0];
            ctx.save();
            ctx.font = '700 13px system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            meta.data.forEach(function (arc, i) {
                var p = pctOf(ds, i);
                if (p < 3 || arc.hidden) return;
                var pos = arc.tooltipPosition();
                var t = p.toFixed(p < 10 ? 1 : 0) + '%';
                ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(0,0,0,.4)'; ctx.fillStyle = '#fff';
                ctx.strokeText(t, pos.x, pos.y);
                ctx.fillText(t, pos.x, pos.y);
            });
            ctx.restore();
        }
    };
    function donutLegend(chart) {
        var ds = chart.data.datasets[0];
        return chart.data.labels.map(function (l, i) {
            return { text: l + ' \u00b7 ' + pctOf(ds, i).toFixed(1) + '%', fillStyle: ds.backgroundColor[i],
                     strokeStyle: ds.backgroundColor[i], hidden: !chart.getDataVisibility(i), index: i };
        });
    }
    function make(id, cfg) {
        var el = document.getElementById(id);
        if (!el) return null;
        if (charts[id]) charts[id].destroy();
        cfg.options = cfg.options || {};
        cfg.options.responsive = true;
        cfg.options.maintainAspectRatio = false;
        return (charts[id] = new Chart(el, cfg));
    }
    function money(axis) { return { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { callback: rpShort } }; }
    var xClean = { grid: { display: false }, border: { color: GRID } };
    var moneyTip = { callbacks: { label: function (c) {
        var v = c.chart.options.indexAxis === 'y' ? c.parsed.x : c.parsed.y; return ' ' + c.dataset.label + ': ' + rp(v); } } };
    var bar = function (label, data, i) { return { label: label, data: data, backgroundColor: C[i], borderRadius: 4, borderSkipped: 'bottom', maxBarThickness: 28 }; };

    /* ---------- 1. fakta_penjualan ---------- */
    function topProduk() {
        var m = document.getElementById('topMetric') ? document.getElementById('topMetric').value : 'omzet';
        var rows = m === 'unit' ? D.penjualan.top_unit : D.penjualan.top_omzet;
        var sub = document.getElementById('topSub');
        if (sub) sub.textContent = m === 'unit' ? 'Berdasarkan unit terjual' : 'Berdasarkan omzet';
        make('chTopProduk', {
            type: 'bar',
            data: { labels: rows.map(function (r) { return r.nama_produk; }), datasets: [{
                label: m === 'unit' ? 'Unit terjual' : 'Omzet', data: rows.map(function (r) { return r[m]; }),
                backgroundColor: C[0], borderRadius: 4, borderSkipped: 'start', maxBarThickness: 18 }] },
            options: { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) {
                var r = rows[c.dataIndex]; return [' Omzet: ' + rp(r.omzet), ' Unit: ' + nf.format(r.unit), ' Kategori: ' + r.kategori_produk]; } } } },
                scales: { x: m === 'unit' ? { beginAtZero: true, grid: { color: GRID }, border: { display: false } } : money(), y: xClean } }
        });
    }
    function kategori() {
        var el = document.getElementById('kategoriMetric'), m = el ? el.value : 'omzet';
        var rows = D.penjualan.kategori, total = rows.reduce(function (a, r) { return a + r[m]; }, 0);
        var sub = document.getElementById('kategoriSub');
        if (sub) sub.textContent = m === 'unit' ? 'Kontribusi tiap kategori produk berdasarkan unit terjual' : 'Kontribusi tiap kategori produk berdasarkan omzet';
        var fmt = function (v) { return m === 'unit' ? nf.format(Math.round(v)) + ' unit' : rp(v); };
        make('chKategori', {
            type: 'doughnut',
            data: { labels: rows.map(function (r) { return r.kategori; }), datasets: [{ label: m === 'unit' ? 'Unit terjual' : 'Omzet', data: rows.map(function (r) { return r[m]; }),
                backgroundColor: C.slice(0, rows.length), borderColor: SURFACE, borderWidth: 2 }] },
            plugins: [donutPct],
            options: { cutout: '58%', plugins: { legend: { position: 'bottom', labels: { generateLabels: donutLegend } }, tooltip: { callbacks: { label: function (c) {
                return ' ' + c.label + ': ' + fmt(c.parsed) + ' (' + (c.parsed / total * 100).toFixed(1) + '%)'; } } } } }
        });
        var btn = document.querySelector('[data-table-for="chKategori"]');
        if (btn && btn.classList.contains('on')) {
            var tbl = document.querySelector('.chart-table[data-for="chKategori"]');
            if (tbl) tbl.innerHTML = tableFor('chKategori');
        }
    }
    function zona() {
        var z = D.penjualan.zona, kat = [], lok = [];
        z.forEach(function (r) { if (kat.indexOf(r.kategori_lapak) < 0) kat.push(r.kategori_lapak); if (lok.indexOf(r.lokasi_event) < 0) lok.push(r.lokasi_event); });
        make('chZona', {
            type: 'bar',
            data: { labels: kat, datasets: lok.map(function (l, i) {
                return bar(l, kat.map(function (k) { var f = z.filter(function (r) { return r.kategori_lapak === k && r.lokasi_event === l; })[0]; return f ? f.omzet : 0; }), i); }) },
            options: { plugins: { legend: { position: 'bottom' }, tooltip: moneyTip }, scales: { y: money(), x: xClean } }
        });
    }

    /* ---------- 2. fakta_kinerja_keuangan ---------- */
    function eventKeu() {
        var elP = document.getElementById('eventPeriode'), elT = document.getElementById('eventTahun');
        var pe = elP ? elP.value : 'bulan', th = elT ? elT.value : 'all';
        if (elT) { elT.disabled = (pe === 'tahun'); }
        var rows = (D.keuangan[pe] || []).map(function (r) { return r; });
        if (pe === 'event') { rows.forEach(function (r) { r.tahun = +String(r.tanggal_event).substring(0, 4); }); }
        if (pe !== 'tahun' && th !== 'all') { rows = rows.filter(function (r) { return String(r.tahun) === String(th); }); }
        var note = '';
        if (pe === 'event' && rows.length > 12) { rows = rows.slice(rows.length - 12); note = ' · 12 event terakhir'; }
        var lab = function (r) {
            var sfx = (th === 'all' && pe !== 'tahun') ? ' ' + r.tahun : '';
            if (pe === 'bulan') return r.nama_bulan + sfx;
            if (pe === 'minggu') return 'Mgg ' + r.minggu + sfx;
            if (pe === 'tahun') return String(r.tahun);
            return String(r.nama_event).replace(/^CFD Demo /, '');
        };
        var sub = document.getElementById('eventKeuSub');
        if (sub) sub.textContent = note ? note.replace(/^ \u00b7 /, '') : '';
        make('chEventKeu', {
            type: 'bar',
            data: { labels: rows.map(lab), datasets: [
                Object.assign(bar('Omzet', rows.map(function (r) { return r.omzet; }), 0), { type: 'bar', order: 2 }),
                Object.assign(bar('Modal', rows.map(function (r) { return r.modal; }), 1), { type: 'bar', order: 2 }),
                { type: 'line', label: 'Laba bersih', data: rows.map(function (r) { return r.laba; }), borderColor: C[2], backgroundColor: C[2],
                  borderWidth: 2, pointRadius: rows.length > 30 ? 2 : 4, pointBackgroundColor: C[2], pointBorderColor: SURFACE, pointBorderWidth: 2, tension: 0.25, order: 1 }] },
            options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' }, tooltip: moneyTip },
                scales: { y: money(), x: Object.assign({ ticks: { maxRotation: 50, minRotation: 30, autoSkip: true, maxTicksLimit: 26 } }, xClean) } }
        });
        var btn = document.querySelector('[data-table-for="chEventKeu"]');
        if (btn && btn.classList.contains('on')) {
            var tbl = document.querySelector('.chart-table[data-for="chEventKeu"]');
            if (tbl) tbl.innerHTML = tableFor('chEventKeu');
        }
    }
    function tren() {
        var elP = document.getElementById('trenPeriode'), elT = document.getElementById('trenTahun');
        var pe = elP ? elP.value : 'bulan', th = elT ? elT.value : 'all';
        if (elT) { elT.disabled = (pe === 'tahun'); }
        var rows = D.keuangan[pe] || [];
        if (pe !== 'tahun' && th !== 'all') { rows = rows.filter(function (r) { return String(r.tahun) === String(th); }); }
        var lab = function (r) {
            var sfx = (th === 'all' && pe !== 'tahun') ? ' ' + r.tahun : '';
            if (pe === 'bulan') return r.nama_bulan + sfx;
            if (pe === 'minggu') return 'Mgg ' + r.minggu + sfx;
            return String(r.tahun);
        };
        var line = function (label, key, i) { return { label: label, data: rows.map(function (r) { return r[key]; }), borderColor: C[i], backgroundColor: C[i],
            borderWidth: 2, pointRadius: rows.length > 30 ? 2 : 4, pointBackgroundColor: C[i], pointBorderColor: SURFACE, pointBorderWidth: 2, tension: 0.25 }; };
        make('chTren', {
            type: 'line',
            data: { labels: rows.map(lab), datasets: [line('Total pendapatan', 'pendapatan', 0), line('Laba bersih', 'laba', 2)] },
            options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' }, tooltip: moneyTip },
                scales: { y: money(), x: Object.assign({ ticks: { maxRotation: 50, minRotation: 30, autoSkip: true, maxTicksLimit: 26 } }, xClean) } }
        });
        var btn = document.querySelector('[data-table-for="chTren"]');
        if (btn && btn.classList.contains('on')) {
            var tbl = document.querySelector('.chart-table[data-for="chTren"]');
            if (tbl) tbl.innerHTML = tableFor('chTren');
        }
    }
    /* Visualisasi laporan penjualan: untung vs rugi */
    var UNTUNG = C[2], RUGI = '#d64545';
    function laporanDonut() {
        var t = D.keuangan.total, rugi = +t.laporan_rugi || 0, untung = (+t.laporan || 0) - rugi;
        var ds = { label: 'Laporan', data: [untung, rugi], backgroundColor: [UNTUNG, RUGI], borderColor: SURFACE, borderWidth: 2 };
        make('chLapDonut', {
            type: 'doughnut',
            data: { labels: ['Untung', 'Rugi'], datasets: [ds] },
            plugins: [donutPct],
            options: { cutout: '58%', plugins: { legend: { position: 'bottom', labels: { generateLabels: donutLegend } }, tooltip: { callbacks: { label: function (c) {
                return ' ' + c.label + ': ' + nf.format(c.parsed) + ' laporan (' + (c.parsed / ((untung + rugi) || 1) * 100).toFixed(1) + '%)'; } } } } }
        });
    }
    function laporanPeriode() {
        var elP = document.getElementById('lapPeriode'), elT = document.getElementById('lapTahun');
        var pe = elP ? elP.value : 'bulan', th = elT ? elT.value : 'all';
        if (elT) { elT.disabled = (pe === 'tahun'); }
        var rows = D.keuangan[pe] || [];
        if (pe !== 'tahun' && th !== 'all') { rows = rows.filter(function (r) { return String(r.tahun) === String(th); }); }
        var lab = function (r) {
            var sfx = (th === 'all' && pe !== 'tahun') ? ' ' + r.tahun : '';
            if (pe === 'bulan') return r.nama_bulan + sfx;
            if (pe === 'minggu') return 'Mgg ' + r.minggu + sfx;
            return String(r.tahun);
        };
        make('chLapPeriode', {
            type: 'bar',
            data: { labels: rows.map(lab), datasets: [
                { label: 'Untung', data: rows.map(function (r) { return r.untung; }), backgroundColor: UNTUNG, borderColor: SURFACE, borderWidth: 1, maxBarThickness: 30 },
                { label: 'Rugi', data: rows.map(function (r) { return r.rugi; }), backgroundColor: RUGI, borderColor: SURFACE, borderWidth: 1, maxBarThickness: 30 }] },
            options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } },
                scales: { x: Object.assign({ stacked: true, ticks: { maxRotation: 50, minRotation: 30, autoSkip: true, maxTicksLimit: 26 } }, xClean),
                          y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } } } }
        });
        var btn = document.querySelector('[data-table-for="chLapPeriode"]');
        if (btn && btn.classList.contains('on')) {
            var tbl = document.querySelector('.chart-table[data-for="chLapPeriode"]');
            if (tbl) tbl.innerHTML = tableFor('chLapPeriode');
        }
    }
    function umkm() {
        var u = D.keuangan.umkm;
        make('chUmkm', {
            type: 'bar',
            data: { labels: u.map(function (r) { return r.nama_usaha; }), datasets: [{ label: 'Laba', data: u.map(function (r) { return r.laba; }),
                backgroundColor: C[2], borderRadius: 4, borderSkipped: 'start', maxBarThickness: 18 }] },
            options: { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) {
                return ' Laba: ' + rp(c.parsed.x); } } } }, scales: { x: money(), y: xClean } }
        });
    }

    /* ---------- 3. fakta_pendaftaran_tenant ---------- */
    function isoWeek(d) {
        var t = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
        var day = t.getUTCDay() || 7;
        t.setUTCDate(t.getUTCDate() + 4 - day);
        var y0 = new Date(Date.UTC(t.getUTCFullYear(), 0, 1));
        return { y: t.getUTCFullYear(), w: Math.ceil(((t - y0) / 86400000 + 1) / 7) };
    }
    var BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    function status() {
        var elP = document.getElementById('statusPeriode'), elT = document.getElementById('statusTahun');
        var pe = elP ? elP.value : 'bulan', th = elT ? elT.value : 'all';
        if (elT) { elT.disabled = (pe === 'tahun'); }
        var order = ['Terverifikasi', 'Ditolak', 'Menunggu Verifikasi'];
        var groups = {}, keys = [], names = {};
        D.pendaftaran.status.forEach(function (r) {
            var d = new Date(String(r.tanggal_event).substring(0, 10) + 'T00:00:00'), yr = d.getFullYear();
            if (pe !== 'tahun' && th !== 'all' && String(yr) !== String(th)) return;
            var sfx = (th === 'all' && pe !== 'tahun') ? ' ' + yr : '', key, name, sort;
            if (pe === 'tahun') { key = String(yr); name = key; sort = yr * 1000; }
            else if (pe === 'minggu') { var w = isoWeek(d); key = w.y + '-' + w.w; name = 'Mgg ' + w.w + sfx; sort = w.y * 1000 + w.w; }
            else if (pe === 'bulan') { key = yr + '-' + d.getMonth(); name = BLN[d.getMonth()] + sfx; sort = yr * 1000 + d.getMonth(); }
            else { key = String(r.bk_id_event); name = String(r.nama_event).replace(/^CFD Demo /, ''); sort = d.getTime(); }
            if (!groups[key]) { groups[key] = {}; keys.push(key); names[key] = { n: name, s: sort }; }
            groups[key][r.status] = (groups[key][r.status] || 0) + r.jumlah;
        });
        keys.sort(function (a, b) { return names[a].s - names[b].s; });
        var note = '';
        if (pe === 'event' && keys.length > 12) { keys = keys.slice(keys.length - 12); note = ' \u00b7 12 event terakhir'; }
        var sub = document.getElementById('statusSub');
        if (sub) sub.textContent = 'Dipecah menurut status verifikasi' + note;
        make('chStatus', {
            type: 'bar',
            data: { labels: keys.map(function (k) { return names[k].n; }), datasets: order.map(function (st, i) {
                return { label: st, backgroundColor: C[i], borderColor: SURFACE, borderWidth: 1, maxBarThickness: 30,
                    data: keys.map(function (k) { return groups[k][st] || 0; }) }; }) },
            options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { position: 'bottom' } },
                scales: { x: Object.assign({ stacked: true, ticks: { maxRotation: 50, minRotation: 30, autoSkip: true, maxTicksLimit: 26 } }, xClean),
                          y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } } } }
        });
        var btn = document.querySelector('[data-table-for="chStatus"]');
        if (btn && btn.classList.contains('on')) {
            var tbl = document.querySelector('.chart-table[data-for="chStatus"]');
            if (tbl) tbl.innerHTML = tableFor('chStatus');
        }
    }
    function stok() {
        var s = D.pendaftaran.stok;
        make('chStok', {
            type: 'bar',
            data: { labels: s.map(function (r) { return r.kategori; }), datasets: [{ label: 'Total stok diajukan', data: s.map(function (r) { return r.total_stok; }),
                backgroundColor: C[3], borderRadius: 4, borderSkipped: 'bottom', maxBarThickness: 32 }] },
            options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } }, x: xClean } }
        });
    }
    function harian() {
        var sel = document.getElementById('harianEvent') ? document.getElementById('harianEvent').value : 'all';
        var rows = D.pendaftaran.harian.filter(function (r) { return sel === 'all' || String(r.bk_id_event) === String(sel); });
        var by = {}; rows.forEach(function (r) { by[r.h_minus] = (by[r.h_minus] || 0) + r.jumlah; });
        var hs = Object.keys(by).map(Number).sort(function (a, b) { return b - a; });
        make('chHarian', {
            type: 'line',
            data: { labels: hs.map(function (h) { return 'H-' + h; }), datasets: [{ label: 'Pendaftaran', data: hs.map(function (h) { return by[h]; }),
                borderColor: C[0], backgroundColor: C[0], borderWidth: 2, pointRadius: 4, pointBackgroundColor: C[0], pointBorderColor: SURFACE, pointBorderWidth: 2, tension: 0.25 }] },
            options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: GRID }, border: { display: false } }, x: xClean } }
        });
    }

    /* ---------- UX: tampilan tabel, tab tersimpan di URL, resize saat tab dibuka ---------- */
    function tableFor(id) {
        var ch = charts[id]; if (!ch) return '';
        var ds = ch.data.datasets, labels = ch.data.labels;
        var f = function (v) { return typeof v === 'number' ? (Math.abs(v) >= 1000 ? nf.format(Math.round(v)) : String(Math.round(v * 10) / 10)) : v; };
        var h = '<table class="table table-sm table-striped mb-0"><thead><tr><th>Kategori</th>' + ds.map(function (d) { return '<th class="text-end">' + (d.label || 'Nilai') + '</th>'; }).join('') + '</tr></thead><tbody>';
        labels.forEach(function (l, i) { h += '<tr><td>' + l + '</td>' + ds.map(function (d) { return '<td class="text-end">' + f(d.data[i]) + '</td>'; }).join('') + '</tr>'; });
        return h + '</tbody></table>';
    }
    document.querySelectorAll('[data-table-for]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-table-for'), box = document.querySelector('[data-box-for="' + id + '"]');
            var on = btn.classList.toggle('on');
            var tbl = box.parentNode.querySelector('.chart-table[data-for="' + id + '"]');
            if (on) {
                if (!tbl) { tbl = document.createElement('div'); tbl.className = 'chart-table'; tbl.setAttribute('data-for', id); box.parentNode.appendChild(tbl); }
                tbl.innerHTML = tableFor(id); tbl.style.display = ''; box.style.display = 'none';
            } else { if (tbl) tbl.style.display = 'none'; box.style.display = ''; if (charts[id]) charts[id].resize(); }
            btn.innerHTML = on ? '<i class="bi bi-bar-chart me-1"></i>Grafik' : '<i class="bi bi-table me-1"></i>Tabel';
        });
    });
    document.querySelectorAll('[data-hash]').forEach(function (t) {
        t.addEventListener('shown.bs.tab', function () {
            try { history.replaceState(null, '', '#' + t.getAttribute('data-hash')); } catch (e) {}
            Object.keys(charts).forEach(function (k) { charts[k].resize(); });
        });
    });
    var h0 = (location.hash || '').replace('#', ''), tb = h0 && document.querySelector('[data-hash="' + h0 + '"]');
    if (tb && window.bootstrap) { window.bootstrap.Tab.getOrCreateInstance(tb).show(); }

    function bind(id, fn) { var el = document.getElementById(id); if (el) el.addEventListener('change', fn); }
    topProduk(); kategori(); zona(); eventKeu(); tren(); laporanDonut(); laporanPeriode(); umkm(); status(); stok(); harian();
    bind('topMetric', topProduk); bind('statusPeriode', status); bind('statusTahun', status); bind('kategoriMetric', kategori); bind('eventPeriode', eventKeu); bind('eventTahun', eventKeu); bind('trenPeriode', tren); bind('trenTahun', tren); bind('lapPeriode', laporanPeriode); bind('lapTahun', laporanPeriode); bind('harianEvent', harian);
})();
