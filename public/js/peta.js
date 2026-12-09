(function () {
const { initStreet, zoneColor, STATUS_COLORS } = window.CFD3D;

const P = window.PETA, $ = (id) => document.getElementById(id);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
let evIdx = 0, filter = 'semua', zone = '', street = null, selected = null;
const ev = () => P.events[evIdx];

function stat(l) { return l.mine ? 'Milik' : l.status; }

function renderEvent() {
    const e = ev(), L = e.lapak;
    $('evMeta').innerHTML = `<i class="bi bi-calendar3 me-1"></i>${esc(e.tanggal)}<br><i class="bi bi-clock me-1"></i>${esc(e.waktu)} &middot; <i class="bi bi-geo-alt me-1"></i>${esc(e.lokasi)}`
        + (P.me ? `<div class="mt-2"><span class="pt-pill st-Milik"><i class="bi bi-person-check me-1"></i>${esc(P.me.usaha || P.me.nama)}</span></div>` : '');
    const n = (s) => L.filter((l) => l.status === s).length, total = L.length || 1;
    const t = n('Tersedia'), d = n('Dipesan'), p = n('Perbaikan');
    $('occPct').textContent = Math.round((d / total) * 100) + '%';
    $('occTxt').textContent = `${d} dari ${L.length} lapak terisi`;
    $('occBar').innerHTML = `<span style="width:${(d / total) * 100}%;background:#9AA5AB"></span><span style="width:${(t / total) * 100}%;background:#3DAA7D"></span><span style="width:${(p / total) * 100}%;background:#E08A1E"></span>`;
    $('nT').textContent = t; $('nD').textContent = d; $('nP').textContent = p;
    const zs = [...new Set(L.map((l) => l.kategori))];
    $('zones').innerHTML = zs.map((z) => {
        const zl = L.filter((l) => l.kategori === z), b = zl.filter((l) => l.status === 'Dipesan').length;
        return `<div class="pt-zone"><b>${esc(z)}</b><div class="bar"><i style="width:${(b / zl.length) * 100}%;background:${zoneColor(z)}"></i></div><small>${b}/${zl.length}</small></div>`;
    }).join('');
    $('zoneSel').innerHTML = '<option value="">Semua zona</option>' + zs.map((z) => `<option>${esc(z)}</option>`).join('');
    zone = ''; selected = null; $('sel').hidden = true;
    renderList();
    if (street) street.setData(L);
}

function renderList() {
    const L = ev().lapak.filter((l) => (filter === 'semua' || l.status === filter) && (!zone || l.kategori === zone));
    $('list').innerHTML = L.length ? L.map((l) => {
        const s = stat(l);
        return `<div class="pt-item ${selected && selected.id === l.id ? 'on' : ''}" data-id="${l.id}"><div class="pt-badge" style="background:${zoneColor(l.kategori)}">${esc(l.nomor)}</div>`
            + `<div class="t"><b>${esc(l.kategori)}</b><span>${esc(l.ukuran || '')}${l.lokasi ? ' &middot; ' + esc(l.lokasi) : ''}</span></div><span class="pt-pill st-${s}">${s === 'Milik' ? 'Lapak Anda' : s}</span></div>`;
    }).join('') : '<div class="text-center text-muted small py-4">Tidak ada lapak.</div>';
}

function showSel(l) {
    selected = l; const e = ev(), s = stat(l), box = $('sel');
    let action;
    if (P.demo) action = '<button class="pt-btn" disabled>Contoh tampilan</button>';
    else if (l.mine) action = `<a class="pt-btn ghost" href="${esc(P.urls.lapak)}"><i class="bi bi-check2-circle me-1"></i>Ini lapak Anda</a>`;
    else if (l.status !== 'Tersedia') action = `<button class="pt-btn" disabled>${l.status === 'Dipesan' ? 'Sudah dipesan' : 'Sedang perbaikan'}</button>`;
    else if (!P.me) action = `<a class="pt-btn" href="${esc(P.urls.login)}"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk untuk memilih lapak</a>`;
    else if (e.sudah_daftar) action = '<button class="pt-btn" disabled>Anda sudah punya lapak di event ini</button>';
    else action = `<button class="pt-btn" id="pickBtn"><i class="bi bi-hand-index-thumb me-1"></i>Pilih lapak ${esc(l.nomor)}</button>`;
    box.innerHTML = `<div class="d-flex align-items-start gap-3 mb-3"><div class="pt-badge" style="background:${zoneColor(l.kategori)};width:46px;height:46px;flex-basis:46px">${esc(l.nomor)}</div>`
        + `<div class="flex-grow-1"><div class="fw-semibold">Lapak ${esc(l.nomor)} &middot; ${esc(l.kategori)}</div><div class="pt-sub">${esc(l.ukuran || '-')}${l.lokasi ? ' &middot; ' + esc(l.lokasi) : ''}</div><span class="pt-pill st-${s} mt-1 d-inline-block">${s === 'Milik' ? 'Lapak Anda' : s}</span></div>`
        + `<button class="pt-x" id="selX" aria-label="Tutup">&times;</button></div>${action}`;
    box.hidden = false;
    $('selX').onclick = () => { box.hidden = true; selected = null; renderList(); };
    const pb = $('pickBtn');
    if (pb) pb.onclick = () => {
        if (!confirm(`Pilih lapak ${l.nomor} (${l.kategori}) untuk ${e.nama}?`)) return;
        const f = document.createElement('form'); f.method = 'POST'; f.action = P.urls.daftar;
        [['_token', window.PETA_CSRF], ['id_event', e.id], ['id_lapak', l.id]].forEach(([k, v]) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i); });
        document.body.appendChild(f); f.submit();
    };
    renderList();
}

// ---------- UI wiring
$('evSel').innerHTML = P.events.map((e, i) => `<option value="${i}">${esc(e.nama)}</option>`).join('');
$('evSel').onchange = (e) => { evIdx = +e.target.value; renderEvent(); };
$('zoneSel').onchange = (e) => { zone = e.target.value; renderList(); };
$('tabs').onclick = (e) => { const b = e.target.closest('.pt-tab'); if (!b) return; filter = b.dataset.f; document.querySelectorAll('.pt-tab').forEach((x) => x.classList.toggle('on', x === b)); renderList(); };
$('list').onclick = (e) => { const it = e.target.closest('.pt-item'); if (!it) return; const l = ev().lapak.find((x) => x.id === +it.dataset.id); if (l) { street && street.focus(l.id); showSel(l); } };
document.querySelectorAll('.pt-mode').forEach((b) => b.onclick = () => { document.querySelectorAll('.pt-mode').forEach((x) => x.classList.toggle('on', x === b)); street && street.setView(b.dataset.view); });

const tip = $('tip');
renderEvent();
try {
    street = initStreet($('stage'), {
    lapak: ev().lapak,
    onHover(l, x, y) {
        if (!l) { tip.style.display = 'none'; return; }
        const r = $('stage').getBoundingClientRect();
        tip.innerHTML = `<b>${esc(l.nomor)}</b> &middot; ${esc(l.kategori)} &middot; ${esc(l.mine ? 'Lapak Anda' : l.status)}`;
        tip.style.display = 'block'; tip.style.left = (x - r.left) + 'px'; tip.style.top = (y - r.top) + 'px';
    },
    onSelect(l) { showSel(l); },
});
} catch (err) {
    console.error('Peta 3D gagal dimuat:', err);
    $('stage').innerHTML = '<div class="street3d-fallback">Tampilan 3D gagal dimuat (' + esc(err && err.message || err) + '). Daftar lapak di samping tetap dapat dipakai.</div>';
}


})();
