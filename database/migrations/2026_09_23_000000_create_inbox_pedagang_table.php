<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inbox_pedagang')) {
            return;
        }

        Schema::create('inbox_pedagang', function (Blueprint $table) {
            $table->id('id_inbox');

            $nik = $table->string('nik_pedagang', 16);
            // Foreign key di MySQL mensyaratkan collation sama dengan pedagang.nik_pedagang,
            // jadi collation-nya dibaca dari kolom tersebut (bukan di-hardcode).
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $row = DB::selectOne(
                    'SELECT COLLATION_NAME AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    ['pedagang', 'nik_pedagang']
                );
                if ($row && $row->c) {
                    $nik->collation($row->c);
                }
            }

            $table->string('tipe', 30);
            $table->string('judul', 150);
            $table->text('pesan');

            // Harus sama persis dengan pendaftaran_tenant.id_pendaftaran (tipe dibaca dari kolom tujuan).
            $tipe = 'bigint unsigned';
            if (Schema::getConnection()->getDriverName() === 'mysql') {
                $r = DB::selectOne(
                    'SELECT COLUMN_TYPE AS t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
                    ['pendaftaran_tenant', 'id_pendaftaran']
                );
                if ($r && $r->t) {
                    $tipe = strtolower($r->t);
                }
            }
            $unsigned = str_contains($tipe, 'unsigned');
            if (str_starts_with($tipe, 'bigint')) {
                $kolom = $table->bigInteger('id_pendaftaran')->nullable();
            } else {
                $kolom = $table->integer('id_pendaftaran')->nullable();
            }
            if ($unsigned) {
                $kolom->unsigned();
            }

            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->foreign('nik_pedagang')
                ->references('nik_pedagang')
                ->on('pedagang')
                ->cascadeOnDelete();

            $table->foreign('id_pendaftaran')
                ->references('id_pendaftaran')
                ->on('pendaftaran_tenant')
                ->nullOnDelete();

            $table->index('nik_pedagang');
            $table->index('read_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_pedagang');
    }
};