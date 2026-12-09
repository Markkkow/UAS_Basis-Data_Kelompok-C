<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perapihan skema OLTP agar konsisten dengan kode aplikasi dan ETL Pentaho.
 *
 *  1. event_cfd.lokasi            -> lokasi_event (sama dengan dim_event_lapak)
 *  2. laporan_penjualan           + id_event, + total_omzet (dipakai kode, sebelumnya tidak ada),
 *                                   nik_pedagang dibackfill + FK, id_pendaftaran diberi FK
 *  3. pendaftaran_tenant          kolom salinan produk dibuang (data ada di tabel produk)
 *  4. users, password_reset_tokens dibuang (login memakai pedagang & admins)
 *  5. index untuk query ETL / dashboard
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. nama kolom
        if (Schema::hasColumn('event_cfd', 'lokasi') && ! Schema::hasColumn('event_cfd', 'lokasi_event')) {
            Schema::table('event_cfd', fn (Blueprint $t) => $t->renameColumn('lokasi', 'lokasi_event'));
        }

        // 2. laporan_penjualan
        Schema::table('laporan_penjualan', function (Blueprint $t) {
            if (! Schema::hasColumn('laporan_penjualan', 'id_event')) {
                $t->unsignedBigInteger('id_event')->nullable()->after('id_pendaftaran');
            }
            if (! Schema::hasColumn('laporan_penjualan', 'total_omzet')) {
                $t->decimal('total_omzet', 15, 2)->default(0)->after('jumlah_terjual');
            }
        });

        // backfill dari pendaftaran + detail penjualan
        foreach (DB::table('pendaftaran_tenant')->select('id_pendaftaran', 'id_event', 'nik_pedagang')->get() as $p) {
            DB::table('laporan_penjualan')->where('id_pendaftaran', $p->id_pendaftaran)
                ->update(['id_event' => $p->id_event, 'nik_pedagang' => $p->nik_pedagang]);
        }
        foreach (DB::table('laporan_penjualan')->pluck('id_laporan') as $id) {
            $sum = DB::table('detail_penjualan')->where('id_laporan', $id)->sum('subtotal');
            DB::table('laporan_penjualan')->where('id_laporan', $id)->update([
                'total_omzet' => $sum > 0 ? $sum : DB::raw('total_pendapatan'),
            ]);
        }
        // baris yatim (pendaftaran sudah tidak ada) tidak bisa memenuhi FK
        DB::table('laporan_penjualan')->whereNull('id_pendaftaran')->orWhereNull('id_event')->delete();

        if ($this->isMysql()) {
            DB::statement('ALTER TABLE laporan_penjualan MODIFY id_pendaftaran BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE laporan_penjualan MODIFY id_event BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE laporan_penjualan MODIFY nik_pedagang VARCHAR(16) NOT NULL');
            Schema::table('laporan_penjualan', function (Blueprint $t) {
                $t->foreign('id_pendaftaran', 'fk_laporan_pendaftaran')->references('id_pendaftaran')->on('pendaftaran_tenant')->cascadeOnDelete();
                $t->foreign('id_event', 'fk_laporan_event')->references('id_event')->on('event_cfd')->cascadeOnDelete();
                $t->foreign('nik_pedagang', 'fk_laporan_pedagang')->references('nik_pedagang')->on('pedagang')->cascadeOnDelete();
            });
        }

        if (! Schema::hasColumn('pendaftaran_tenant', 'tanggal_verifikasi')) {
            Schema::table('pendaftaran_tenant', fn (Blueprint $t) => $t->date('tanggal_verifikasi')->nullable()->after('status_pendaftaran'));
        }

        // 3. kolom salinan produk (data sudah dipindah ke tabel produk oleh migration 2026_10_06)
        Schema::table('pendaftaran_tenant', function (Blueprint $t) {
            foreach (['nama_produk', 'jenis_produk', 'jumlah_produk', 'keterangan_tambahan', 'foto_produk'] as $c) {
                if (Schema::hasColumn('pendaftaran_tenant', $c)) {
                    $t->dropColumn($c);
                }
            }
        });

        // 4. tabel bawaan Laravel yang tidak dipakai
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        // 5. index
        Schema::table('pendaftaran_tenant', function (Blueprint $t) {
            $t->index(['id_event', 'status_pendaftaran'], 'idx_pendaftaran_event_status');
            $t->index(['nik_pedagang', 'status_pendaftaran'], 'idx_pendaftaran_nik_status');
            $t->index('tanggal_pendaftaran', 'idx_pendaftaran_tanggal');
        });
        Schema::table('laporan_penjualan', function (Blueprint $t) {
            $t->index('id_event', 'idx_laporan_event');
            $t->index('tanggal_laporan', 'idx_laporan_tanggal');
        });
    }

    public function down(): void
    {
        // Perapihan satu arah; gunakan migrate:fresh bila perlu kembali ke skema lama.
    }

    private function isMysql(): bool
    {
        return Schema::getConnection()->getDriverName() === 'mysql';
    }
};
