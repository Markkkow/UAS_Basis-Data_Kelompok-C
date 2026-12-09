<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Membuat tabel Data Warehouse (dim_* & fakta_*) dari database/dw/schema_dw.sql.
 * Di produksi tabel ini diisi oleh ETL Pentaho; untuk demo gunakan DwDummySeeder.
 * Catatan: schema_dw.sql melakukan DROP TABLE IF EXISTS, jadi jangan dijalankan ulang di DW yang sudah berisi data asli.
 */
return new class extends Migration
{
    public function up(): void
    {
        $conn = DB::connection(config('database.dw_connection'));
        if ($conn->getSchemaBuilder()->hasTable('fakta_penjualan')) {
            return;
        }
        foreach (preg_split('/;\s*\n/', file_get_contents(database_path('dw/schema_dw.sql'))) as $stmt) {
            $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
            if ($stmt !== '') {
                $conn->unprepared($stmt);
            }
        }
    }

    public function down(): void
    {
        $conn = DB::connection(config('database.dw_connection'));
        foreach (['fakta_pendaftaran_tenant', 'fakta_kinerja_keuangan', 'fakta_penjualan', 'dim_laporan_penjualan',
                  'dim_produk', 'dim_pedagang', 'dim_event_lapak', 'dim_waktu'] as $t) {
            $conn->getSchemaBuilder()->dropIfExists($t);
        }
    }
};
