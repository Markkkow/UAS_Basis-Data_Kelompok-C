<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Data awal otomatis saat `php artisan migrate`, tanpa perintah seeder terpisah:
 *   - akun admin (ADMIN_USERNAME / ADMIN_PASSWORD di .env, bawaan admin / 037545)
 *   - data demo: 50 pedagang (demo01..demo50, password "password"), lapak, produk, laporan
 *   - data demo data warehouse untuk halaman Analytics
 * Matikan data demo dengan SEED_DEMO_DATA=false di .env.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---- admin ----
        $username = env('ADMIN_USERNAME') ?: 'admin';
        $password = env('ADMIN_PASSWORD') ?: '037545';   // ?: agar nilai kosong di .env tidak dipakai

        DB::table('admins')->updateOrInsert(
            ['username' => $username],
            ['nama_admin' => 'Administrator CFD', 'password' => Hash::make($password)]
        );

        // ---- data demo ----
        if (! filter_var(env('SEED_DEMO_DATA', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $this->jalankan(\Database\Seeders\DummyPedagangSeeder::class);

        if (Schema::hasTable('fakta_penjualan')) {
            $this->jalankan(\Database\Seeders\DwDummySeeder::class);
        }
    }

    public function down(): void
    {
        // data awal dibuang bersama tabelnya oleh migration sebelumnya
    }

    private function jalankan(string $seeder): void
    {
        try {
            Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
        } catch (\Throwable $e) {
            // jangan menggagalkan seluruh migrate; admin tetap terbuat
            Log::error("Seeder {$seeder} gagal: " . $e->getMessage());
            fwrite(STDERR, "PERINGATAN: seeder {$seeder} gagal: " . $e->getMessage() . PHP_EOL);
        }
    }
};
