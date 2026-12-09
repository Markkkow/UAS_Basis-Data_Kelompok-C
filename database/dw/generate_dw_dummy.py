#!/usr/bin/env python3
"""Generator data dummy DW CFD Surabaya -> dw_dummy_data.sql (deterministik, seed tetap).
Jalankan: python3 database/dw/generate_dw_dummy.py"""
import random, datetime as dt, os
R = random.Random(2026)
OUT = os.path.join(os.path.dirname(__file__), 'dw_dummy_data.sql')
TODAY = dt.date(2026, 11, 28)
BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']
BLN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']

# ---------- dim_waktu
waktu = []
d = dt.date(2024, 12, 1)  # mundur 1 bulan: pendaftaran bisa dibuka sebelum event pertama
while d <= dt.date(2026, 12, 31):
    waktu.append((int(d.strftime('%Y%m%d')), d.isoformat(), d.isocalendar()[1], d.month, BULAN[d.month-1],
                  (d.month-1)//3+1, 1 if d.month <= 6 else 2, d.year))
    d += dt.timedelta(days=1)
def sk_w(date): return int(date.strftime('%Y%m%d'))

# ---------- event & lapak
VENUES = [('Tunjungan', 'Jalan Tunjungan, Surabaya', 1.25), ('Darmo', 'Jalan Raya Darmo, Surabaya', 1.0),
          ('Taman Bungkul', 'Taman Bungkul, Surabaya', 1.1)]
ZONES = {  # kategori: (baris->jumlah kolom, lokasi)
    'Kuliner': ({'A': 10, 'B': 10}, 'Sisi Utara'), 'Fashion': ({'C': 6, 'D': 6}, 'Sisi Tengah'),
    'Kerajinan': ({'E': 8}, 'Sisi Selatan'), 'Jasa & Lainnya': ({'F': 6}, 'Ujung Jalan')}
ZONE_FACTOR = {'Kuliner': 1.0, 'Fashion': 0.8, 'Kerajinan': 0.7, 'Jasa & Lainnya': 0.65}
events = []
d = dt.date(2025, 1, 5); i = 0
while d <= dt.date(2026, 11, 29):
    v = VENUES[i % 3]
    events.append(dict(id=i+1, date=d, venue=v, nama=f"CFD {v[0]} {d.day} {BLN[d.month-1]}",
                       status='Selesai' if d < TODAY else 'Aktif', trend=1+0.008*i))
    d += dt.timedelta(days=7); i += 1
event_lapak = []; lapak_by = {}  # (event_id, zone) -> list sk
sk = 0; bk_lapak = 0
for e in events:
    for z, (rows, lok) in ZONES.items():
        for baris, n in rows.items():
            for k in range(1, n+1):
                sk += 1; bk_lapak += 1
                event_lapak.append((sk, e['id'], e['nama'], e['date'].isoformat(), '06:00:00', '10:00:00', e['venue'][1],
                                    e['status'], bk_lapak, z, f'{baris}{k}', f"{e['venue'][0]} - {lok}"))
                lapak_by.setdefault((e['id'], z), []).append(sk)

# ---------- pedagang & produk
POOL = {
 'Kuliner': [('Rawon Setan','Makanan Berat',(25,35)),('Soto Ambengan','Makanan Berat',(20,30)),('Rujak Cingur','Makanan Berat',(18,28)),
   ('Lontong Balap','Makanan Berat',(15,22)),('Nasi Pecel Madiun','Makanan Berat',(14,20)),('Tahu Campur Lamongan','Makanan Berat',(18,26)),
   ('Bakso Malang','Makanan Berat',(15,22)),('Es Degan Original','Minuman',(8,12)),('Es Teh Jumbo','Minuman',(5,8)),
   ('Kopi Susu Gula Aren','Minuman',(12,18)),('Es Dawet Ayu','Minuman',(8,12)),('Wedang Jahe','Minuman',(7,10)),
   ('Jus Alpukat','Minuman',(12,17)),('Cilok Bumbu Kacang','Snack & Dessert',(8,12)),('Pisang Goreng Madu','Snack & Dessert',(10,15)),
   ('Kue Cubit Rainbow','Snack & Dessert',(10,16)),('Cireng Rujak','Snack & Dessert',(8,12)),('Martabak Mini','Snack & Dessert',(15,25))],
 'Fashion': [('Kaos Sablon Suroboyo','Fashion',(75,95)),('Kemeja Batik Madura','Fashion',(120,180)),('Tote Bag Kanvas','Fashion',(45,65)),
   ('Topi Rajut','Fashion',(35,55)),('Hijab Voal Motif','Fashion',(50,80)),('Dress Tenun','Fashion',(110,160)),('Kaos Kaki Motif','Fashion',(15,25))],
 'Kerajinan': [('Gantungan Kunci Resin','Kerajinan',(10,20)),('Tas Anyaman Pandan','Kerajinan',(60,110)),('Miniatur Becak','Kerajinan',(35,65)),
   ('Lukisan Kaca Mini','Kerajinan',(80,150)),('Lilin Aromaterapi','Kerajinan',(25,45)),('Kalung Batik','Kerajinan',(30,55)),('Dompet Kulit','Kerajinan',(70,120))],
 'Jasa & Lainnya': [('Tanaman Hias Mini','Lainnya',(25,45)),('Parfum Refill','Lainnya',(35,60)),('Aksesoris HP','Lainnya',(20,45)),('Stiker Custom','Lainnya',(10,25))]}
STOK = {'Makanan Berat':(60,120),'Minuman':(80,200),'Snack & Dessert':(70,180),'Fashion':(20,50),'Kerajinan':(15,40),'Lainnya':(20,60)}
PREF = ['Dapur','Warung','Kedai','Rumah','Gerai','Lapak','Toko','Studio']
USAHA = ['Bu Sri','Cak Man','Arek Suroboyo','Bunga Kecil','Mas Eko','Jaya Abadi','Sinar Pagi','Mbak Rina','Pak Joko','Kampung Lawas','Rasa Nusantara',
 'Berkah Rizki','Ning Dewi','Cak Hadi','Kembang Jagad','Surya Mandiri','Mekar Sari','Tunjungan Craft','Bahari','Lestari','Cipta Karya','Nusa Indah',
 'Gang Dolly Baru','Ijo Royo','Sumber Rejeki','Karya Bersama','Pesona Ampel','Warna Warni','Kali Mas','Teratai','Wijaya Kusuma','Mutiara','Sidodadi',
 'Pelangi','Harapan Jaya','Cahaya Timur','Rukun Makmur','Semanggi','Ketintang','Gubeng Kreatif','Wonokromo','Rungkut Mandiri']
NAMA = ['Siti Aminah','Budi Santoso','Rina Wulandari','Hadi Prasetyo','Dewi Lestari','Joko Susilo','Sri Rahayu','Eko Wahyudi','Nur Hidayati','Agus Salim',
 'Fitri Handayani','Rudi Hartono','Lilis Suryani','Bambang Irawan','Yuni Astuti','Andi Kurniawan','Wati Susanti','Hendra Gunawan','Mira Septiani','Dian Permana',
 'Tono Sutrisno','Endang Pujiastuti','Fauzi Rahman','Ayu Ningsih','Slamet Riyadi','Tutik Handayani','Imam Syafii','Putri Maharani','Doni Saputra','Lia Kartika',
 'Wawan Setiawan','Nita Anggraini','Rizal Fahmi','Ika Puspita','Yoga Pratama','Sari Wulan','Teguh Santoso','Retno Palupi','Arif Budiman','Maya Sari','Heru Cahyono','Ratna Dewi']
JALAN = ['Ngagel Jaya','Darmo Permai','Gubeng Kertajaya','Rungkut Asri','Wonokromo','Kenjeran','Mulyorejo','Tegalsari','Pucang Anom','Manyar','Ketintang','Tambaksari']
R.shuffle(USAHA); R.shuffle(NAMA)
# komposisi: 32 terverifikasi, 5 ditolak, 5 menunggu
ZMIX = ['Kuliner']*15 + ['Fashion']*10 + ['Kerajinan']*10 + ['Jasa & Lainnya']*7
R.shuffle(ZMIX)
STAT = ['Terverifikasi']*28 + ['Ditolak']*8 + ['Menunggu Verifikasi']*6
pedagang = []; produk = []; P = []
pid = 0; prid = 0
for n in range(42):
    z = ZMIX[n]; stat = STAT[n]; pid += 1
    usaha = f"{R.choice(PREF)} {USAHA[n]}"
    nik = '3578' + ''.join(R.choice('0123456789') for _ in range(12))
    pedagang.append((pid, pid, nik, NAMA[n], usaha, f"Jl. {R.choice(JALAN)} No. {R.randint(1,99)}, Surabaya",
                     {'Terverifikasi':'Terverifikasi','Ditolak':'Ditolak','Menunggu Verifikasi':'Belum Verifikasi'}[stat], stat))
    prods = []
    for nm, cat, (lo, hi) in R.sample(POOL[z], 2):
        prid += 1; harga = R.randint(lo, hi) * 1000
        produk.append((prid, prid, usaha, nm, cat, harga)); prods.append(prid)
    P.append(dict(sk=pid, zone=z, stat=stat, prods=prods, quality=R.uniform(0.6, 1.35), cost=R.uniform(0.32, 0.55)))
PROD = {p[0]: p for p in produk}

# ---------- pendaftaran, laporan, fakta
CATATAN = ['Penjualan ramai pagi hari','Stok habis sebelum jam 9','Hujan gerimis mengurangi pembeli','Pembeli sepi di siang hari','Banyak pembeli rombongan sepeda',
 'Lokasi lapak strategis','Perlu tambah stok untuk event berikutnya','Penjualan sesuai target','Ada pembeli grosir','Lapak kurang terlihat dari jalan utama','Promo beli 2 gratis 1 berjalan baik','Penjualan stabil']
dim_lap = []; f_jual = []; f_kin = []; f_daftar = []
nreg = 0; nlap = 0; used = set()
def pick_lapak(eid, zone):
    for s in lapak_by[(eid, zone)]:
        if s not in used: used.add(s); return s
    return None
def register(e, p, past):
    global nreg, nlap
    s = pick_lapak(e['id'], p['zone'])
    if s is None: return
    nreg += 1
    d = max(int(R.triangular(1, 21, 3)), 1 if past else 2)  # lonjakan mendekati hari H
    tgl = e['date'] - dt.timedelta(days=d)
    pr = R.choice(p['prods']); cat = PROD[pr][4]; harga = PROD[pr][5]
    stok = R.randint(*STOK[cat]); f_daftar.append((sk_w(tgl), s, p['sk'], pr, nreg, 1, stok))
    if not (past and p['stat'] == 'Terverifikasi'): return
    zone_f = ZONE_FACTOR[p['zone']]
    st = min(0.98, max(0.2, 0.62 * p['quality'] * zone_f**0.5 * e['venue'][2]**0.6 * e['trend'] * R.uniform(0.82, 1.15)))
    qty = int(stok * st); omzet = qty * harga; modal = round(stok * harga * p['cost'])
    pend = omzet; laba = pend - modal  # CFD tidak memungut retribusi: pendapatan = omzet
    nlap += 1
    dim_lap.append((nlap, nlap, R.choice(CATATAN)))
    w = sk_w(e['date'])
    f_jual.append((w, s, pr, nlap, qty, harga, omzet))
    f_kin.append((w, s, p['sk'], nlap, omzet, pend, modal, laba, qty))
for e in events:
    past = e['status'] == 'Selesai'
    for p in P:
        if p['stat'] == 'Terverifikasi' and R.random() < (0.7 if past else 0.6): register(e, p, past)
        elif p['stat'] == 'Ditolak' and past and e['id'] in p.setdefault('rej', set(R.sample(range(1, len(events)+1), 10))): register(e, p, past)
        elif p['stat'] == 'Menunggu Verifikasi' and not past: register(e, p, past)

# ---------- tulis SQL
def lit(v):
    if isinstance(v, str): return "'" + v.replace("'", "''") + "'"
    return str(v)
def emit(f, table, rows, chunk=100):
    for i in range(0, len(rows), chunk):
        part = rows[i:i+chunk]
        f.write(f"INSERT INTO {table} VALUES\n" + ",\n".join("(" + ", ".join(lit(x) for x in r) + ")" for r in part) + ";\n")
with open(OUT, 'w', encoding='utf-8') as f:
    f.write("-- Data dummy DW CFD Surabaya (dibuat oleh generate_dw_dummy.py, jangan edit manual)\n")
    for t in ['fakta_pendaftaran_tenant','fakta_kinerja_keuangan','fakta_penjualan','dim_laporan_penjualan','dim_produk','dim_pedagang','dim_event_lapak','dim_waktu']:
        f.write(f"DELETE FROM {t};\n")
    emit(f,'dim_waktu',waktu); emit(f,'dim_event_lapak',event_lapak); emit(f,'dim_pedagang',pedagang); emit(f,'dim_produk',produk)
    emit(f,'dim_laporan_penjualan',dim_lap); emit(f,'fakta_penjualan',f_jual); emit(f,'fakta_kinerja_keuangan',f_kin); emit(f,'fakta_pendaftaran_tenant',f_daftar)
print(f"waktu={len(waktu)} event_lapak={len(event_lapak)} pedagang={len(pedagang)} produk={len(produk)} laporan={len(dim_lap)} "
      f"jual={len(f_jual)} kinerja={len(f_kin)} daftar={len(f_daftar)} rugi={sum(1 for r in f_kin if r[7]<0)}")
