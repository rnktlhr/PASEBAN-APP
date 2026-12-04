<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah status awal "belum_diperiksa" agar Kominfo dan BPS tidak langsung
 * berstatus "sedang_diperiksa" sebelum ada pengajuan:
 * - romantik.status_kominfo dan romantik.status_bps
 * - metadata.status_bps
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('romantik', function (Blueprint $table) {
            $table->enum('status_kominfo', ['belum_diperiksa', 'sedang_diperiksa', 'disetujui'])->default('belum_diperiksa')->change();
            $table->enum('status_bps', ['belum_diperiksa', 'sedang_diperiksa', 'perlu_perbaikan', 'disetujui'])->default('belum_diperiksa')->change();
        });

        Schema::table('metadata', function (Blueprint $table) {
            $table->enum('status_bps', ['belum_diperiksa', 'sedang_diperiksa', 'perlu_perbaikan', 'disetujui'])->default('belum_diperiksa')->change();
        });

        // Data lama yang belum diajukan sama sekali dipindah ke status awal yang baru.
        DB::table('romantik')->where('status_dinas', 'belum_diajukan')
            ->update(['status_kominfo' => 'belum_diperiksa', 'status_bps' => 'belum_diperiksa']);
        DB::table('metadata')->where('status_kominfo', 'belum_diajukan')->where('status_bps', 'sedang_diperiksa')
            ->update(['status_bps' => 'belum_diperiksa']);
    }

    public function down(): void
    {
        DB::table('romantik')->where('status_kominfo', 'belum_diperiksa')->update(['status_kominfo' => 'sedang_diperiksa']);
        DB::table('romantik')->where('status_bps', 'belum_diperiksa')->update(['status_bps' => 'sedang_diperiksa']);
        DB::table('metadata')->where('status_bps', 'belum_diperiksa')->update(['status_bps' => 'sedang_diperiksa']);

        Schema::table('romantik', function (Blueprint $table) {
            $table->enum('status_kominfo', ['sedang_diperiksa', 'disetujui'])->default('sedang_diperiksa')->change();
            $table->enum('status_bps', ['sedang_diperiksa', 'perlu_perbaikan', 'disetujui'])->default('sedang_diperiksa')->change();
        });

        Schema::table('metadata', function (Blueprint $table) {
            $table->enum('status_bps', ['sedang_diperiksa', 'perlu_perbaikan', 'disetujui'])->default('sedang_diperiksa')->change();
        });
    }
};
