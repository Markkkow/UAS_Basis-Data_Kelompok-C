<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Admin dan data demo dibuat otomatis oleh migration 2026_11_28_010000_seed_default_data,
 * jadi `php artisan migrate` saja sudah cukup. Seeder ini hanya untuk mengisi ulang manual.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
        ]);
    }
}
