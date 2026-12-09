<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket_layanan', function (Blueprint $table) {
            $table->foreignId('kelompok_usia_id')
                ->nullable()
                ->after('nama')
                ->constrained('kelompok_usia')
                ->nullOnDelete();
            $table->unsignedSmallInteger('durasi_hari')
                ->default(30)
                ->after('harga');
        });
    }

    public function down(): void
    {
        Schema::table('paket_layanan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kelompok_usia_id');
            $table->dropColumn('durasi_hari');
        });
    }
};
