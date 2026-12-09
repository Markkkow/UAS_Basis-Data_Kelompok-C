<?php

namespace App\Http\Controllers;

use App\Models\EventCfd;
use App\Models\LaporanPenjualan;
use App\Models\Produk;
use App\Models\PendaftaranTenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PenjualanController extends Controller
{
    public function laporan()
    {
        $nik = Auth::guard('pedagang')->user()->nik_pedagang;
        $eventSelesaiIds = EventCfd::sudahSelesai()->pluck('id_event');

        $pendaftaran = PendaftaranTenant::with(['event', 'lapak', 'produk', 'laporanPenjualan.detailPenjualan.produk'])
            ->where('nik_pedagang', $nik)
            ->where('status_pendaftaran', 'Terverifikasi')
            ->whereIn('id_event', $eventSelesaiIds)
            ->orderByDesc('id_event')
            ->get();

        $belumLapor = $pendaftaran->whereNull('laporanPenjualan');
        $sudahLapor = $pendaftaran->whereNotNull('laporanPenjualan');

        return view('penjualan.laporan', compact('belumLapor', 'sudahLapor'));
    }

    public function simpanLaporan(Request $request, PendaftaranTenant $pendaftaran)
    {
        $nik = Auth::guard('pedagang')->user()->nik_pedagang;

        if ($pendaftaran->nik_pedagang !== $nik || $pendaftaran->status_pendaftaran !== 'Terverifikasi') {
            abort(403);
        }

        $eventSudahSelesai = EventCfd::sudahSelesai()
            ->where('id_event', $pendaftaran->id_event)
            ->exists();

        if (! $eventSudahSelesai) {
            return back()->withErrors(['laporan' => 'Laporan penjualan baru dapat diisi setelah waktu event selesai.']);
        }

        $produk = $pendaftaran->produk;
        if (! $produk) {
            return back()->withErrors(['laporan' => 'Produk untuk pendaftaran ini belum tersedia di tabel produk.']);
        }

        $data = $request->validate([
            'jumlah_terjual' => 'required|integer|min:0|max:' . (int) $produk->stok_produk,
            'total_modal' => 'required|numeric|min:0|max:999999999999.99',
            'catatan_penjualan' => 'nullable|string|max:1000',
        ]);

        $totalPendapatan = (int) $data['jumlah_terjual'] * (int) $produk->harga;

        $laporan = LaporanPenjualan::updateOrCreate(
            ['id_pendaftaran' => $pendaftaran->id_pendaftaran],
            [
                'nik_pedagang' => $pendaftaran->nik_pedagang,
                'id_event' => $pendaftaran->id_event,
                'total_omzet' => $totalPendapatan,
                'jumlah_terjual' => $data['jumlah_terjual'],
                'total_pendapatan' => $totalPendapatan,
                'total_modal' => $data['total_modal'],
                'catatan_penjualan' => $data['catatan_penjualan'] ?? null,
                'tanggal_laporan' => $pendaftaran->laporanPenjualan?->tanggal_laporan ?? now(),
                'updated_at' => now(),
            ]
        );

        $laporan->detailPenjualan()->updateOrCreate(
            ['id_produk' => $produk->id_produk],
            [
                'jumlah_item_terjual' => $data['jumlah_terjual'],
                'harga_satuan' => $produk->harga,
                'subtotal' => $totalPendapatan,
            ]
        );

        return redirect()->route('penjualan.laporan')
            ->with('success', 'Laporan penjualan berhasil disimpan. Detail penjualan tercatat.');
    }
}
