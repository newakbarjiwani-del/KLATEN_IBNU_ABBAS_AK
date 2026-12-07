<?php

namespace Tests\Feature;

use App\Models\CyberKey;
use App\Models\RaportAkademik;
use App\Models\Santri;
use App\Models\TahunAkademik;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AkademikRaportTest extends TestCase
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

        Schema::create('mst_thn_aka', function (Blueprint $table) {
            $table->increments('urut');
            $table->string('thn_aka', 20)->nullable();
        });

        Schema::create('scctcust', function (Blueprint $table) {
            $table->increments('CUSTID');
            $table->string('NOCUST', 15)->nullable();
            $table->string('NMCUST', 70)->nullable();
            $table->string('DESC02', 50)->nullable();
            $table->string('CODE02', 30)->nullable();
            $table->string('DESC03', 50)->nullable();
        });

        Schema::create('akademik_rapot', function (Blueprint $table) {
            $table->increments('urut');
            $table->string('NOCUST', 10)->nullable();
            $table->string('THN_AKA', 20)->nullable();
            $table->string('FILE_RAPOT', 250)->nullable();
            $table->string('UJIAN', 7)->nullable();
            $table->date('tgl_upload')->nullable();
        });
    }

    public function test_dashboard_lists_upload_and_data_raport(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/akademik')
            ->assertOk()
            ->assertSee('Raport Akademik')
            ->assertSee('Upload Raport')
            ->assertSee('Data Raport');

        $this->actingAs($admin)
            ->get('/akademik/upload-raport')
            ->assertOk()
            ->assertSee('Nama berkas NIS_jenis.pdf', false);
    }

    public function test_pdf_upload_is_stored_against_akademik_rapot(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/uploads/*' => Http::response('', 404),
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/index.php' => Http::response('The file nilai.pdf has been uploaded.'),
        ]);
        $this->seedMasters();

        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/akademik/upload-raport', [
                'thn_aka' => '2024/2025 - GANJIL',
                'ujian' => 'AKHIR',
                'berkas' => [
                    UploadedFile::fake()->create('1301154344_type1.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('akademik.menu', 'upload-raport'))
            ->assertSessionHas('status', '1 berkas berhasil diunggah.');

        $this->assertDatabaseHas('akademik_rapot', [
            'NOCUST' => '1301154344',
            'THN_AKA' => '2024/2025 - GANJIL',
            'FILE_RAPOT' => '1301154344_type1.pdf',
            'UJIAN' => 'AKHIR',
        ]);
        Http::assertSent(function (Request $request): bool {
            $parts = collect($request->data())->keyBy('name');

            return $request->method() === 'POST'
                && $request->url() === 'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/index.php'
                && ($parts['nis']['contents'] ?? null) === '1301154344'
                && ($parts['tahun_aka']['contents'] ?? null) === '2024/2025 - GANJIL'
                && ($parts['ujian']['contents'] ?? null) === 'AKHIR'
                && ($parts['file']['filename'] ?? null) === '1301154344_type1.pdf';
        });

        $this->actingAs($admin)
            ->get('/akademik/data-raport/1/berkas')
            ->assertRedirect('http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/uploads/1301154344_type1.pdf');

        $this->assertSame(1, RaportAkademik::query()->count());
    }

    public function test_upload_updates_the_existing_row_instead_of_duplicating_it(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/uploads/*' => Http::response('', 404),
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/index.php' => Http::response('The file 1301154344_type1.pdf has been uploaded.'),
        ]);
        $this->seedMasters();
        RaportAkademik::query()->create([
            'NOCUST' => '1301154344',
            'THN_AKA' => '2024/2025 - GANJIL',
            'FILE_RAPOT' => '1301154344_type1.pdf',
            'UJIAN' => 'AKHIR',
        ]);

        $this->actingAs($this->admin())
            ->post('/akademik/upload-raport', [
                'thn_aka' => '2024/2025 - GANJIL',
                'ujian' => 'AKHIR',
                'tgl_upload' => '2026-11-17',
                'berkas' => [
                    UploadedFile::fake()->create('1301154344_type1.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('akademik.menu', 'upload-raport'))
            ->assertSessionHas('status', '1 berkas berhasil diunggah.');

        $this->assertSame(1, RaportAkademik::query()->count());
        $this->assertSame('2026-11-17', RaportAkademik::query()->value('tgl_upload'));
    }

    public function test_one_student_can_receive_two_mid_files_in_one_upload(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/uploads/*' => Http::response('', 404),
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/index.php' => Http::response('The file has been uploaded.'),
        ]);
        $this->seedMasters();

        $this->actingAs($this->admin())
            ->post('/akademik/upload-raport', [
                'thn_aka' => '2024/2025 - GANJIL',
                'ujian' => 'MID',
                'berkas' => [
                    UploadedFile::fake()->create('1301154344_type1.pdf', 20, 'application/pdf'),
                    UploadedFile::fake()->create('1301154344_type2.pdf', 20, 'application/pdf'),
                    UploadedFile::fake()->create('9999999999_type1.pdf', 20, 'application/pdf'),
                    UploadedFile::fake()->create('catatan.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('akademik.menu', 'upload-raport'))
            ->assertSessionHas('status', '2 berkas berhasil diunggah. Dilewati: catatan.pdf: nama berkas harus NIS_jenis.pdf, contoh 1301154344_type1.pdf. 9999999999_type1.pdf: siswa tidak ditemukan.');

        $this->assertSame(2, RaportAkademik::query()->count());
        $this->assertDatabaseHas('akademik_rapot', [
            'NOCUST' => '1301154344',
            'FILE_RAPOT' => '1301154344_type1.pdf',
            'UJIAN' => 'MID',
        ]);
        $this->assertDatabaseHas('akademik_rapot', [
            'NOCUST' => '1301154344',
            'FILE_RAPOT' => '1301154344_type2.pdf',
            'UJIAN' => 'MID',
        ]);
    }

    public function test_a_file_rejected_by_the_raport_server_as_too_large_is_skipped_with_a_clear_reason(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/uploads/*' => Http::response('', 404),
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/index.php' => Http::response('Request Entity Too Large', 413),
        ]);
        $this->seedMasters();

        $this->actingAs($this->admin())
            ->from(route('akademik.menu', 'upload-raport'))
            ->post('/akademik/upload-raport', [
                'thn_aka' => '2024/2025 - GANJIL',
                'ujian' => 'MID',
                'berkas' => [
                    UploadedFile::fake()->create('1301154344_type2.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertRedirect(route('akademik.menu', 'upload-raport'))
            ->assertSessionHasErrors([
                'berkas' => '1301154344_type2.pdf: Berkas terlalu besar. Server raport hanya menerima berkas di bawah 1 MB.',
            ]);

        $this->assertSame(0, RaportAkademik::query()->count());
    }

    public function test_preview_groups_files_by_student_name(): void
    {
        $this->seedMasters();

        $this->actingAs($this->admin())
            ->postJson('/akademik/upload-raport/pratinjau', [
                'nama' => [
                    '1301154344_type1.pdf',
                    '1301154344_type2.pdf',
                    '9999999999_type1.pdf',
                    'catatan.pdf',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('siswa.0.nis', '1301154344')
            ->assertJsonPath('siswa.0.nama', 'Ahmad')
            ->assertJsonPath('siswa.0.ditemukan', true)
            ->assertJsonPath('siswa.0.berkas.0', '1301154344_type1.pdf')
            ->assertJsonPath('siswa.0.berkas.1', '1301154344_type2.pdf')
            ->assertJsonPath('siswa.1.nis', '9999999999')
            ->assertJsonPath('siswa.1.ditemukan', false)
            ->assertJsonPath('gagal.0.nama', 'catatan.pdf');
    }

    public function test_upload_stays_empty_when_the_report_server_is_unreachable(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/*' => Http::failedConnection(),
        ]);
        $this->seedMasters();

        $this->actingAs($this->admin())
            ->from('/akademik/upload-raport')
            ->post('/akademik/upload-raport', [
                'thn_aka' => '2024/2025 - GANJIL',
                'ujian' => 'AKHIR',
                'berkas' => [
                    UploadedFile::fake()->create('1301154344_type1.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertRedirect('/akademik/upload-raport')
            ->assertSessionHasErrors('berkas');

        $this->assertDatabaseCount('akademik_rapot', 0);
    }

    public function test_data_page_lists_report_files_with_class_and_group(): void
    {
        $this->seedMasters();
        RaportAkademik::query()->create([
            'NOCUST' => '1301154344',
            'THN_AKA' => '2024/2025 - GANJIL',
            'FILE_RAPOT' => 'ahmad.pdf',
            'UJIAN' => 'AKHIR',
        ]);

        Santri::query()->create([
            'NOCUST' => '1402000001',
            'NMCUST' => 'Budi',
            'DESC02' => '8B',
            'CODE02' => 'SMA',
            'DESC03' => 'B',
        ]);
        RaportAkademik::query()->create([
            'NOCUST' => '1402000001',
            'THN_AKA' => '2024/2025 - GANJIL',
            'FILE_RAPOT' => 'budi.pdf',
            'UJIAN' => 'MID',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get('/akademik/data-raport')
            ->assertOk()
            ->assertSee('Ahmad')
            ->assertSee('7A')
            ->assertSee('SMP')
            ->assertSee('SMP · 7A · A', false)
            ->assertSee('ahmad.pdf')
            ->assertSee('http://101.50.2.56/Klaten_IbnuAbbas/uploadrapot/uploads/ahmad.pdf', false)
            ->assertSee('2024/2025 - GANJIL');

        $this->actingAs($admin)
            ->get('/akademik/data-raport?kelas='.urlencode('SMP|||7A|||A'))
            ->assertOk()
            ->assertSee('Ahmad')
            ->assertDontSee('Budi');
    }

    public function test_other_systems_cannot_open_akademik_raport(): void
    {
        $tahfidz = CyberKey::query()->create([
            'users' => 'admtah',
            'ket' => 'Admin Tahfidz',
            'kel' => 'admtah',
            'password' => 'pintu-tahfidz',
        ]);

        $this->actingAs($tahfidz)
            ->get('/akademik/data-raport')
            ->assertRedirect(route('tahfidz.home'));
    }

    private function seedMasters(): void
    {
        TahunAkademik::query()->create(['thn_aka' => '2024/2025 - GANJIL']);
        Santri::query()->create([
            'NOCUST' => '1301154344',
            'NMCUST' => 'Ahmad',
            'DESC02' => '7A',
            'CODE02' => 'SMP',
            'DESC03' => 'A',
        ]);
    }

    private function admin(): CyberKey
    {
        return CyberKey::query()->create([
            'users' => 'admaka',
            'ket' => 'Admin Akademik',
            'kel' => 'admaka',
            'password' => 'pintu-akademik',
        ]);
    }
}
