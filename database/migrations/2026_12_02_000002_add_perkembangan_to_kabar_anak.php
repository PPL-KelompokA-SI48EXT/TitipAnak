<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kabar_anak', function (Blueprint $table) {
            $table->text('kondisi')->nullable();
            $table->boolean('perkembangan')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('kabar_anak', function (Blueprint $table) {
            $table->dropColumn(['kondisi', 'perkembangan']);
        });
    }
};
