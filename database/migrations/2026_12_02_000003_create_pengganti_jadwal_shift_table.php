<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengganti_jadwal_shift', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jadwal_shift_id')->constrained('jadwal_shift')->cascadeOnDelete();
            $table->date('tanggal');
            $table->foreignId('pengasuh_id')->constrained('pengguna');
            $table->timestamps();
            $table->unique(['jadwal_shift_id', 'tanggal']);
            $table->index(['tanggal', 'pengasuh_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengganti_jadwal_shift');
    }
};
