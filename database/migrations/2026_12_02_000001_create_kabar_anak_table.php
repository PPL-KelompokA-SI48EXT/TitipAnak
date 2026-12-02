<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kabar_anak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anak_id')->constrained('anak');
            $table->foreignId('pengasuh_id')->constrained('pengguna');
            $table->foreignId('laporan_insiden_id')->nullable()->constrained('laporan_insiden');
            $table->uuid('token_kirim')->unique();
            $table->string('judul', 150);
            $table->text('catatan')->nullable();
            $table->text('tindakan')->nullable();
            $table->timestamp('waktu_kejadian');
            $table->string('path_foto')->nullable();
            $table->timestamp('dibaca_pada')->nullable();
            $table->timestamps();
            $table->index(['anak_id', 'created_at']);
            $table->index(['anak_id', 'dibaca_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kabar_anak');
    }
};
