<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ttd_wali_kamar', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('berkas', 100);
            $table->timestamp('deleted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ttd_wali_kamar');
    }
};
