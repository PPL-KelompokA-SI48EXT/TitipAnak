<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->string('jenis', 20)->default('awal')->after('status');
            $table->date('berlaku_mulai')->nullable()->after('lunas_pada');
            $table->date('berlaku_sampai')->nullable()->after('berlaku_mulai');
        });
    }

    public function down(): void
    {
        Schema::table('tagihan', function (Blueprint $table) {
            $table->dropColumn(['jenis', 'berlaku_mulai', 'berlaku_sampai']);
        });
    }
};
