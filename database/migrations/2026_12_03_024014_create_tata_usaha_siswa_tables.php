<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('akses')) {
            DB::table('akses')->insertOrIgnore([
                ['id' => 4, 'nama' => 'Tata Usaha'],
            ]);
        }

        if (Schema::hasTable('cyber_key') && ! DB::table('cyber_key')->where('users', 'admtu')->exists()) {
            DB::table('cyber_key')->insert([
                'users' => 'admtu',
                'ket' => 'Admin Tata Usaha',
                'kel' => 'admtu',
                'unit' => null,
                'akses' => '4',
                'urut' => ((int) DB::table('cyber_key')->max('urut')) + 1,
                'password' => Hash::make('ibnuabbas'),
                'kunci' => null,
                'fid' => null,
            ]);
        }

        Schema::create('siswa_atribut', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->unsignedSmallInteger('urut')->default(1);
            $table->timestamp('deleted_at')->nullable();
            $table->index('deleted_at');
        });

        Schema::create('siswa_atribut_nilai', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('CUSTID');
            $table->unsignedBigInteger('atribut_id');
            $table->string('nilai', 100);
            $table->timestamp('deleted_at')->nullable();
            $table->index(['CUSTID', 'atribut_id']);
            $table->index('deleted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_atribut_nilai');
        Schema::dropIfExists('siswa_atribut');

        if (Schema::hasTable('cyber_key')) {
            DB::table('cyber_key')->where('users', 'admtu')->delete();
        }

        if (Schema::hasTable('akses')) {
            DB::table('akses')->where('id', 4)->delete();
        }
    }
};
