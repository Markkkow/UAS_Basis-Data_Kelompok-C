<?php

namespace App\Http\Controllers;

use App\Models\EventCfd;
use App\Models\LapakTenant;
use App\Models\PendaftaranTenant;
use Illuminate\Support\Facades\Auth;

/** Peta lapak 3D: data event + lapak (publik) dan alur pilih lapak untuk pedagang yang login. */
class PetaLapakController extends Controller
{
    public function index()
    {
        return view('peta.index', ['payload' => $this->payload()]);
    }

    public function data()
    {
        return response()->json($this->payload());
    }

    private function payload(): array
    {
        $pedagang = Auth::guard('pedagang')->user();
        $events = EventCfd::aktifBerjalan()->orderBy('tanggal_event')->orderBy('waktu_mulai')->get();
        $ids = $events->pluck('id_event');

        $saya = $pedagang
            ? PendaftaranTenant::where('nik_pedagang', $pedagang->nik_pedagang)
                ->whereIn('id_event', $ids)
                ->whereIn('status_pendaftaran', PendaftaranTenant::STATUS_AKTIF)
                ->get()->keyBy('id_event')
            : collect();

        $lapakPerEvent = LapakTenant::whereIn('id_event', $ids)
            ->orderBy('kategori_lapak')->orderBy('baris')->orderBy('kolom')
            ->get()->groupBy('id_event');

        $out = [];
        foreach ($events as $e) {
            $list = $lapakPerEvent->get($e->id_event, collect());
            if ($list->isEmpty()) {
                continue;
            }
            $miliknya = optional($saya->get($e->id_event))->id_lapak;
            $out[] = [
                'id' => (int) $e->id_event,
                'nama' => $e->nama_event,
                'tanggal' => \Carbon\Carbon::parse($e->tanggal_event)->translatedFormat('l, d F Y'),
                'waktu' => substr((string) $e->waktu_mulai, 0, 5) . ' - ' . substr((string) $e->waktu_selesai, 0, 5),
                'lokasi' => $e->lokasi_event,
                'sudah_daftar' => (bool) $miliknya,
                'lapak' => $list->map(fn ($l) => $this->lapak($l, $miliknya))->values()->all(),
            ];
        }

        $demo = empty($out);
        if ($demo) {
            $out[] = $this->demoEvent();
        }

        return [
            'demo' => $demo,
            'events' => $out,
            'me' => $pedagang ? ['nama' => $pedagang->nama_pedagang, 'usaha' => $pedagang->nama_usaha] : null,
            'urls' => ['daftar' => route('lapak.daftar'), 'login' => route('login'), 'register' => route('register'), 'lapak' => route('lapak.index')],
        ];
    }

    private function lapak($l, $miliknya): array
    {
        $baris = $l->baris;
        $kolom = $l->kolom;
        if ((! $baris || ! $kolom) && preg_match('/^([A-Za-z]+)(\d+)$/', (string) $l->nomor_lapak, $m)) {
            $baris = $baris ?: strtoupper($m[1]);
            $kolom = $kolom ?: (int) $m[2];
        }

        return [
            'id' => (int) $l->id_lapak,
            'kategori' => $l->kategori_lapak ?: 'Lainnya',
            'baris' => $baris ?: 'A',
            'kolom' => (int) ($kolom ?: 1),
            'nomor' => $l->nomor_lapak,
            'ukuran' => $l->ukuran_lapak,
            'lokasi' => $l->lokasi_lapak,
            'status' => $l->status_lapak ?: 'Tersedia',
            'mine' => $miliknya !== null && (int) $miliknya === (int) $l->id_lapak,
        ];
    }

    /** Peta contoh agar halaman tidak kosong sebelum ada event/lapak di database. */
    private function demoEvent(): array
    {
        $zona = [
            'Kuliner' => ['A' => 10, 'B' => 10, 'u' => '2x2 m', 'l' => 'Sisi Utara'],
            'Fashion' => ['C' => 6, 'D' => 6, 'u' => '2x1.5 m', 'l' => 'Sisi Tengah'],
            'Kerajinan' => ['E' => 8, 'u' => '1.5x1.5 m', 'l' => 'Sisi Selatan'],
            'Jasa & Lainnya' => ['F' => 6, 'u' => '2x2 m', 'l' => 'Ujung Jalan'],
        ];
        $dipesan = ['A2', 'A3', 'A7', 'B5', 'C1', 'C2', 'D6', 'E3', 'F1'];
        $id = 0;
        $lapak = [];
        foreach ($zona as $kat => $d) {
            foreach ($d as $baris => $n) {
                if (strlen((string) $baris) !== 1 || ! ctype_alpha($baris) || ! is_int($n)) {
                    continue;
                }
                for ($k = 1; $k <= $n; $k++) {
                    $nomor = $baris . $k;
                    $lapak[] = ['id' => ++$id, 'kategori' => $kat, 'baris' => $baris, 'kolom' => $k, 'nomor' => $nomor,
                        'ukuran' => $d['u'], 'lokasi' => $d['l'], 'status' => in_array($nomor, $dipesan, true) ? 'Dipesan' : 'Tersedia', 'mine' => false];
                }
            }
        }

        return ['id' => 0, 'nama' => 'CFD Jalan Tunjungan (contoh)', 'tanggal' => 'Minggu, contoh tampilan', 'waktu' => '06:00 - 10:00',
            'lokasi' => 'Jalan Tunjungan, Surabaya', 'sudah_daftar' => false, 'lapak' => $lapak];
    }
}
