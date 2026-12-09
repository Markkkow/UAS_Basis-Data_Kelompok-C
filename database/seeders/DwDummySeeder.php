<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Mengisi DW dengan data dummy: php artisan db:seed --class=DwDummySeeder */
class DwDummySeeder extends Seeder
{
    public function run(): void
    {
        $conn = DB::connection(config('database.dw_connection'));
        foreach (preg_split('/;\s*\n/', file_get_contents(database_path('dw/dw_dummy_data.sql'))) as $stmt) {
            $stmt = trim(preg_replace('/^\s*--.*$/m', '', $stmt));
            if ($stmt !== '') {
                $conn->unprepared($stmt);
            }
        }
    }
}
