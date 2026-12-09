<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Membuat akun admin awal. Password dibaca dari ADMIN_PASSWORD di .env,
 * tidak lagi ditulis di dalam migration.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = env('ADMIN_USERNAME') ?: 'admin';
        $password = env('ADMIN_PASSWORD') ?: '037545';


        DB::table('admins')->updateOrInsert(
            ['username' => $username],
            ['nama_admin' => 'Administrator CFD', 'password' => Hash::make($password)]
        );
    }
}
