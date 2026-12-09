<?php

namespace Tests\Feature;

use App\Models\CyberKey;
use App\Models\SiswaAtribut;
use App\Models\SiswaAtributNilai;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TataUsahaMasterSiswaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('cyber_key', function (Blueprint $table) {
            $table->string('users', 15)->primary();
            $table->string('kunci', 30)->nullable();
            $table->string('fid', 20)->nullable();
            $table->string('ket', 50)->nullable();
            $table->string('kel', 20)->nullable();
            $table->integer('urut')->nullable();
            $table->string('password')->nullable();
            $table->string('unit', 50)->nullable();
            $table->string('akses', 30)->nullable();
        });

        Schema::create('scctcust', function (Blueprint $table) {
            $table->increments('CUSTID');
            $table->string('NOCUST', 15)->nullable();
            $table->string('NMCUST', 70)->nullable();
            $table->string('NUM2ND', 20)->nullable();
            $table->string('STCUST', 1)->nullable();
            $table->string('CODE01', 5)->nullable();
            $table->string('DESC01', 30)->nullable();
            $table->string('CODE02', 12)->nullable();
            $table->string('DESC02', 50)->nullable();
            $table->string('CODE03', 5)->nullable();
            $table->string('DESC03', 50)->nullable();
            $table->string('CODE04', 5)->nullable();
            $table->string('DESC04', 50)->nullable();
            $table->string('CODE05', 5)->nullable();
            $table->string('DESC05', 250)->nullable();
            $table->string('TOTPAY', 15)->nullable();
            $table->string('GENUS', 15)->nullable();
            $table->timestamp('updated_sync')->nullable();
        });

        Schema::create('siswa_atribut', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 80);
            $table->string('jenis', 10)->default('teks');
            $table->unsignedSmallInteger('urut')->default(1);
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('siswa_atribut_nilai', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('CUSTID');
            $table->unsignedBigInteger('atribut_id');
            $table->string('nilai', 100);
            $table->timestamp('deleted_at')->nullable();
        });
    }

    public function test_tata_usaha_account_sees_active_status_and_unit_name(): void
    {
        $admin = $this->admin();
        DB::table('scctcust')->insert([
            'CUSTID' => 15,
            'NOCUST' => '1301154344',
            'NMCUST' => 'Ahmad Uji',
            'STCUST' => '1',
            'CODE02' => 'TDK TERPAKAI',
            'DESC02' => 'VII',
            'DESC03' => 'A',
            'DESC05' => 'Alamat uji',
            'updated_sync' => '2026-03-09 14:30:00',
        ]);

        $this->actingAs($admin)
            ->get('/tata-usaha')
            ->assertOk()
            ->assertSee('Dashboard Tata Usaha')
            ->assertSee('Master Siswa');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa?status=bukan&unit=bukan-unit')
            ->assertOk()
            ->assertSee('Ahmad Uji')
            ->assertSee('Aktif')
            ->assertSee('Tidak terpakai')
            ->assertSee('Nomor pendaftaran')
            ->assertSee('Updated Sync')
            ->assertSee('09/03/2026 14:30')
            ->assertSee('Alamat uji')
            ->assertDontSee('STCUST')
            ->assertDontSee('Total pembayaran')
            ->assertDontSee('Kode 01')
            ->assertDontSee('Uraian 01')
            ->assertDontSee('Kode 03')
            ->assertDontSee('Kode 05')
            ->assertDontSee('>ID</th>', false);

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa?status=0')
            ->assertOk()
            ->assertDontSee('Ahmad Uji');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa/15')
            ->assertOk()
            ->assertSee('Aktif')
            ->assertSee('Alamat uji')
            ->assertSee('Updated Sync')
            ->assertDontSee('TDK TERPAKAI')
            ->assertDontSee('Total pembayaran')
            ->assertDontSee('Kode 01');
    }

    public function test_page_size_limits_how_many_students_are_shown(): void
    {
        $admin = $this->admin();
        $baris = [];

        for ($nomor = 1; $nomor <= 31; $nomor++) {
            $baris[] = [
                'CUSTID' => $nomor,
                'NOCUST' => (string) $nomor,
                'NMCUST' => sprintf('Siswa %02d', $nomor),
                'STCUST' => '1',
                'CODE02' => 'SMP',
            ];
        }

        DB::table('scctcust')->insert($baris);

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa?jumlah=30')
            ->assertOk()
            ->assertSee('30 data')
            ->assertSee('Siswa 01')
            ->assertDontSee('Siswa 31');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa?jumlah=500')
            ->assertOk()
            ->assertSee('Siswa 31');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa?jumlah=9999')
            ->assertOk()
            ->assertDontSee('Siswa 31');
    }

    public function test_account_with_a_unit_only_sees_students_from_that_unit(): void
    {
        $admin = CyberKey::query()->create([
            'users' => 'admsmp',
            'ket' => 'TU SMP',
            'kel' => 'admtu',
            'unit' => 'SMP',
            'akses' => '4',
            'password' => 'pintu-admtu',
        ]);
        DB::table('scctcust')->insert([
            [
                'CUSTID' => 15,
                'NOCUST' => '1',
                'NMCUST' => 'Siswa SMP',
                'STCUST' => '1',
                'CODE02' => 'SMP',
            ],
            [
                'CUSTID' => 16,
                'NOCUST' => '2',
                'NMCUST' => 'Siswa SMA',
                'STCUST' => '1',
                'CODE02' => 'SMA',
            ],
        ]);

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa?unit=SMA')
            ->assertOk()
            ->assertSee('Siswa SMP')
            ->assertDontSee('Siswa SMA');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa/15')
            ->assertOk()
            ->assertSee('Siswa SMP');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa/16')
            ->assertNotFound();

        $this->actingAs($admin)
            ->post('/tata-usaha/master-siswa/16/nilai', [
                'nilai' => [1 => '502'],
            ])
            ->assertNotFound();

        $this->assertSame(0, SiswaAtributNilai::query()->count());
    }

    public function test_other_systems_cannot_open_tata_usaha(): void
    {
        $admin = CyberKey::query()->create([
            'users' => 'admkes',
            'ket' => 'Admin Kesantrian',
            'kel' => 'admkes',
            'password' => 'pintu-admkes',
        ]);

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa')
            ->assertRedirect(route('kesantrian.home'));
    }

    public function test_extra_field_value_is_saved_without_a_student_column(): void
    {
        $admin = $this->admin();
        DB::table('scctcust')->insert([
            'CUSTID' => 15,
            'NOCUST' => '1301154344',
            'NMCUST' => 'Ahmad Uji',
            'STCUST' => '1',
            'CODE02' => 'SMP',
        ]);

        $this->actingAs($admin)
            ->post('/tata-usaha/master-siswa/atribut', ['nama' => 'Kamar'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Data tambahan disimpan.');

        $atribut = SiswaAtribut::query()->firstOrFail();
        $this->assertSame('Kamar', $atribut->nama);

        $this->actingAs($admin)
            ->from('/tata-usaha/master-siswa')
            ->post('/tata-usaha/master-siswa/atribut', ['nama' => 'Kamar'])
            ->assertRedirect('/tata-usaha/master-siswa')
            ->assertSessionHasErrors('nama');

        $this->actingAs($admin)
            ->post('/tata-usaha/master-siswa/15/nilai', [
                'nilai' => [$atribut->id => '502'],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Data tambahan siswa disimpan.');

        $this->assertSame('502', SiswaAtributNilai::query()->value('nilai'));
        $this->assertFalse(Schema::hasColumn('scctcust', 'kamar'));

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa')
            ->assertOk()
            ->assertSee('Kamar')
            ->assertSee('502');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa/15')
            ->assertOk()
            ->assertSee('502');
    }

    public function test_deleting_an_extra_field_hides_it_and_keeps_the_student(): void
    {
        $admin = $this->admin();
        DB::table('scctcust')->insert([
            'CUSTID' => 15,
            'NOCUST' => '1301154344',
            'NMCUST' => 'Ahmad Uji',
            'STCUST' => '1',
            'CODE02' => 'SMP',
        ]);
        $atribut = SiswaAtribut::query()->create(['nama' => 'Kamar', 'urut' => 1]);
        $nilai = SiswaAtributNilai::query()->create([
            'CUSTID' => 15,
            'atribut_id' => $atribut->id,
            'nilai' => '502',
        ]);

        $this->actingAs($admin)
            ->delete('/tata-usaha/master-siswa/15/nilai/'.$nilai->id)
            ->assertRedirect()
            ->assertSessionHas('status', 'Nilai data tambahan dihapus.');

        $this->assertSoftDeleted('siswa_atribut_nilai', ['id' => $nilai->id]);

        $this->actingAs($admin)
            ->delete('/tata-usaha/master-siswa/atribut/'.$atribut->id)
            ->assertRedirect()
            ->assertSessionHas('status', 'Data tambahan dihapus.');

        $this->assertSoftDeleted('siswa_atribut', ['id' => $atribut->id]);
        $this->assertSame(1, DB::table('scctcust')->where('NOCUST', '1301154344')->count());
        $this->assertFalse(Schema::hasColumn('scctcust', 'kamar'));

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa')
            ->assertOk()
            ->assertSee('Ahmad Uji')
            ->assertDontSee('<td>Kamar</td>', false)
            ->assertDontSee('502');
    }

    public function test_file_extra_field_stores_an_uploaded_file(): void
    {
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if ($request->url() === 'http://101.50.2.56/Klaten_IbnuAbbas/uploadfiledatatambah/index.php') {
                return Http::response('The file catatan.pdf has been uploaded.');
            }

            if (str_starts_with($request->url(), 'http://101.50.2.56/Klaten_IbnuAbbas/uploadfiledatatambah/uploads/')) {
                return $request->method() === 'HEAD'
                    ? Http::response('', 404)
                    : Http::response('%PDF-1.4', 200, ['Content-Type' => 'application/pdf']);
            }

            return Http::response('Unexpected '.$request->url(), 500);
        });
        $admin = $this->admin();
        DB::table('scctcust')->insert([
            'CUSTID' => 15,
            'NOCUST' => '1301154344',
            'NMCUST' => 'Ahmad Uji',
            'STCUST' => '1',
            'CODE02' => 'SMP',
        ]);

        $this->actingAs($admin)
            ->post('/tata-usaha/master-siswa/atribut', [
                'nama' => 'Lampiran',
                'jenis' => 'file',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Data tambahan disimpan.');

        $atribut = SiswaAtribut::query()->firstOrFail();
        $this->assertSame('file', $atribut->jenis);

        $this->actingAs($admin)
            ->from('/tata-usaha/master-siswa/15')
            ->post('/tata-usaha/master-siswa/15/nilai', [
                'berkas' => [
                    $atribut->id => UploadedFile::fake()->create('skrip.php', 20, 'text/plain'),
                ],
            ])
            ->assertRedirect('/tata-usaha/master-siswa/15')
            ->assertSessionHasErrors('berkas.'.$atribut->id);

        $this->actingAs($admin)
            ->post('/tata-usaha/master-siswa/15/nilai', [
                'berkas' => [
                    $atribut->id => UploadedFile::fake()->create('catatan.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Data tambahan siswa disimpan.');

        $path = (string) SiswaAtributNilai::query()->value('nilai');
        $this->assertNotSame('', $path);
        $this->assertStringNotContainsString('/', $path);
        $this->assertStringContainsString('.pdf', $path);

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa/15/berkas/'.$atribut->id)
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/tata-usaha/master-siswa')
            ->assertOk()
            ->assertSee('File')
            ->assertSee('Buka berkas')
            ->assertDontSee($path);
    }

    public function test_sync_preview_requires_api_connection(): void
    {
        $this->actingAs($this->admin())
            ->from('/tata-usaha/master-siswa')
            ->post('/tata-usaha/master-siswa/sync/preview')
            ->assertRedirect('/tata-usaha/master-siswa')
            ->assertSessionHas('error', 'Sinkronisasi siswa membutuhkan koneksi API.');
    }

    public function test_sync_preview_shows_new_changed_and_same_groups(): void
    {
        Config::set('services.klaten_api.url', 'http://api.test');
        session(['portal_api_token' => 'token-uji']);

        Http::fake([
            'http://api.test/*' => Http::response([
                'sukses' => true,
                'dibaca' => 3,
                'baru' => 1,
                'berubah' => 1,
                'sama' => 1,
                'hanya_lokal' => 1,
                'data_baru' => [
                    [
                        'CUSTID' => 90,
                        'NOCUST' => '2021001',
                        'NMCUST' => 'Siswa Baru',
                        'NUM2ND' => '',
                        'STCUST' => '1',
                        'CODE01' => '',
                        'DESC01' => '',
                        'CODE02' => 'SMP',
                        'DESC02' => 'VII',
                        'CODE03' => '',
                        'DESC03' => 'A',
                        'CODE04' => '',
                        'DESC04' => '',
                        'CODE05' => '',
                        'DESC05' => 'Alamat baru',
                        'TOTPAY' => '0',
                        'GENUS' => '',
                    ],
                ],
                'data_berubah' => [
                    [
                        'CUSTID' => 15,
                        'NOCUST' => '1301154344',
                        'NMCUST' => 'Ahmad Baru',
                        'NUM2ND' => '',
                        'STCUST' => '1',
                        'CODE01' => '',
                        'DESC01' => '',
                        'CODE02' => 'SMP',
                        'DESC02' => 'VIII',
                        'CODE03' => '',
                        'DESC03' => '',
                        'CODE04' => '',
                        'DESC04' => '',
                        'CODE05' => '',
                        'DESC05' => '',
                        'TOTPAY' => '',
                        'GENUS' => '',
                        'perubahan' => [
                            ['kolom' => 'NMCUST', 'lama' => 'Ahmad Lama', 'baru' => 'Ahmad Baru'],
                            ['kolom' => 'DESC02', 'lama' => 'VII', 'baru' => 'VIII'],
                        ],
                    ],
                ],
                'data_sama' => [
                    [
                        'CUSTID' => 20,
                        'NOCUST' => '2021002',
                        'NMCUST' => 'Siswa Sama',
                        'NUM2ND' => 'B2',
                        'STCUST' => '1',
                        'CODE01' => '',
                        'DESC01' => '',
                        'CODE02' => 'SMP',
                        'DESC02' => 'IX',
                        'CODE03' => '',
                        'DESC03' => '',
                        'CODE04' => '',
                        'DESC04' => '',
                        'CODE05' => '',
                        'DESC05' => '',
                        'TOTPAY' => '1000',
                        'GENUS' => 'L',
                    ],
                ],
                'data_hanya_lokal' => [
                    [
                        'CUSTID' => 77,
                        'NOCUST' => '999',
                        'NMCUST' => 'Hanya Lokal',
                        'NUM2ND' => '',
                        'STCUST' => '0',
                        'CODE01' => '',
                        'DESC01' => '',
                        'CODE02' => 'SMA',
                        'DESC02' => 'X',
                        'CODE03' => '',
                        'DESC03' => '',
                        'CODE04' => '',
                        'DESC04' => '',
                        'CODE05' => '',
                        'DESC05' => '',
                        'TOTPAY' => '',
                        'GENUS' => '',
                    ],
                ],
                'per_halaman' => 50,
                'sama_halaman' => 1,
                'sama_total_halaman' => 1,
                'hanya_lokal_halaman' => 1,
                'hanya_lokal_total_halaman' => 1,
            ]),
        ]);

        $this->actingAs($this->admin())
            ->post('/tata-usaha/master-siswa/sync/preview')
            ->assertOk()
            ->assertSee('Preview sync siswa')
            ->assertSee('Siswa Baru')
            ->assertSee('Alamat baru')
            ->assertSee('Ahmad Baru')
            ->assertSee('Ahmad Lama')
            ->assertSee('Siswa Sama')
            ->assertSee('Total pembayaran')
            ->assertSee('1000')
            ->assertSee('Hanya Lokal')
            ->assertSee('Nomor pendaftaran')
            ->assertSee('Terapkan sync');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'sync-siswa%2Fpreview')
                || str_contains($request->url(), 'sync-siswa/preview');
        });
    }

    public function test_sync_preview_daftar_uses_page_query_for_pagination(): void
    {
        Config::set('services.klaten_api.url', 'http://api.test');
        session(['portal_api_token' => 'token-uji']);

        Http::fake([
            'http://api.test/*' => Http::response([
                'sukses' => true,
                'dibaca' => 100,
                'baru' => 0,
                'berubah' => 0,
                'sama' => 100,
                'hanya_lokal' => 0,
                'per_halaman' => 50,
                'data_baru' => [],
                'data_berubah' => [],
                'data_sama' => [
                    [
                        'CUSTID' => 51,
                        'NOCUST' => '2017011551',
                        'NMCUST' => 'Halaman Dua',
                        'NUM2ND' => '',
                        'STCUST' => '1',
                        'CODE01' => '',
                        'DESC01' => '',
                        'CODE02' => 'SMP',
                        'DESC02' => 'Alumni SMP',
                        'CODE03' => '',
                        'DESC03' => '',
                        'CODE04' => '',
                        'DESC04' => '',
                        'CODE05' => '',
                        'DESC05' => '',
                        'TOTPAY' => '',
                        'GENUS' => '',
                    ],
                ],
                'data_hanya_lokal' => [],
                'sama_halaman' => 2,
                'sama_total_halaman' => 2,
                'hanya_lokal_halaman' => 1,
                'hanya_lokal_total_halaman' => 1,
            ]),
        ]);

        $this->actingAs($this->admin())
            ->get('/tata-usaha/master-siswa/sync/preview/daftar?jenis=sama&page=2')
            ->assertOk()
            ->assertSee('Halaman Dua')
            ->assertSee('Halaman 2 / 2');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), 'sync-siswa/daftar')
                || str_contains($request->url(), 'sync-siswa%2Fdaftar');
        });
    }

    public function test_sync_siswa_calls_the_api_and_shows_summary(): void
    {
        Config::set('services.klaten_api.url', 'http://api.test');
        session(['portal_api_token' => 'token-uji']);

        Http::fake([
            'http://api.test/*' => Http::response([
                'sukses' => true,
                'dibaca' => 120,
                'ditambah' => 5,
                'diperbarui' => 10,
                'sama' => 105,
            ]),
        ]);

        $this->actingAs($this->admin())
            ->from('/tata-usaha/master-siswa')
            ->post('/tata-usaha/master-siswa/sync')
            ->assertRedirect('/tata-usaha/master-siswa')
            ->assertSessionHas('status', 'Sinkronisasi selesai. Dibaca 120, ditambah 5, diperbarui 10, sama 105.');

        Http::assertSent(function ($request): bool {
            $url = $request->url();

            return (str_contains($url, 'r=tatausaha%2Fsync-siswa') || str_contains($url, 'r=tatausaha/sync-siswa'))
                && ! str_contains($url, 'preview');
        });
    }

    private function admin(): CyberKey
    {
        return CyberKey::query()->create([
            'users' => 'admtu',
            'ket' => 'Admin Tata Usaha',
            'kel' => 'admtu',
            'akses' => '4',
            'password' => 'pintu-admtu',
        ]);
    }
}
