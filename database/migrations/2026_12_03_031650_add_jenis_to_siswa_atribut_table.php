<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa_atribut', function (Blueprint $table) {
            $table->string('jenis', 10)->default('teks')->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('siswa_atribut', function (Blueprint $table) {
            $table->dropColumn('jenis');
        });
    }
};
