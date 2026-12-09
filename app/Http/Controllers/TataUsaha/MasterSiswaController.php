<?php

namespace App\Http\Controllers\TataUsaha;

use App\Http\Controllers\Controller;
use App\Http\Requests\TataUsaha\StoreSiswaAtributRequest;
use App\Http\Requests\TataUsaha\StoreSiswaNilaiRequest;
use App\Kesantrian\UnitRaport;
use App\Models\ReferensiPelanggaran;
use App\Models\Santri;
use App\Models\SiswaAtribut;
use App\Models\SiswaAtributNilai;
use App\Services\KlatenApiException;
use App\Services\RaportFileStorage;
use App\Services\RaportStorageException;
use App\TataUsaha\SiswaInfo;
use App\TataUsaha\TataUsahaMenu;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterSiswaController extends Controller
{
    /**
     * @var list<int>
     */
    private const PILIHAN_JUMLAH = [30, 50, 100, 250, 500];

    public function __construct(private RaportFileStorage $files) {}

    public function index(Request $request): View|RedirectResponse
    {
        $cari = $this->cari($request);
        $unitTerkunci = $this->unitTerkunci();
        $unit = $unitTerkunci ?? $this->unit($request);
        $status = $this->status($request);
        $jumlah = $this->jumlah($request);

        try {
            $unitDikenal = $this->daftarUnit();

            if ($unitTerkunci === null && $unit !== '' && ! $unitDikenal->contains($unit)) {
                $unit = '';
            }

            $siswa = Santri::query()
                ->when($cari !== '', function ($query) use ($cari): void {
                    $like = '%'.addcslashes($cari, '%_\\').'%';
                    $query->where(function ($inner) use ($like): void {
                        $inner->where('NOCUST', 'like', $like)
                            ->orWhere('NMCUST', 'like', $like);
                    });
                })
                ->when($unit !== '', fn ($query) => UnitRaport::batasi($query, 'CODE02', $unit))
                ->when($status !== '', fn ($query) => $query->whereRaw('TRIM(STCUST) = ?', [$status]))
                ->orderBy('NMCUST')
                ->orderBy('CUSTID')
                ->paginate($jumlah)
                ->withQueryString();

            $atribut = SiswaAtribut::query()->orderBy('urut')->orderBy('id')->get();
            $nilai = $this->nilaiHalaman($siswa->getCollection(), $atribut);
        } catch (QueryException) {
            return $this->databaseUnavailable();
        }

        return view('tata-usaha.master-siswa', [
            'account' => auth()->user(),
            'groups' => TataUsahaMenu::groups(),
            'current' => TataUsahaMenu::find('master-siswa'),
            'siswa' => $siswa,
            'atribut' => $atribut,
            'nilai' => $nilai,
            'unitDikenal' => $unitDikenal,
            'cari' => $cari,
            'unit' => $unit,
            'unitTerkunci' => $unitTerkunci,
            'status' => $status,
            'jumlah' => $jumlah,
            'pilihanJumlah' => self::PILIHAN_JUMLAH,
        ]);
    }

    public function show(int $custid): View
    {
        $santri = Santri::query()->findOrFail($custid);
        $this->pastikanUnit($santri);
        $atribut = SiswaAtribut::query()->orderBy('urut')->orderBy('id')->get();
        $nilai = SiswaAtributNilai::query()
            ->where('CUSTID', $santri->CUSTID)
            ->get()
            ->keyBy('atribut_id');

        return view('tata-usaha.master-siswa-detail', [
            'account' => auth()->user(),
            'groups' => TataUsahaMenu::groups(),
            'current' => TataUsahaMenu::find('master-siswa'),
            'santri' => $santri,
            'kolom' => SiswaInfo::KOLOM_ADMIN,
            'atribut' => $atribut,
            'nilai' => $nilai,
        ]);
    }

    public function syncPreview(): View|RedirectResponse
    {
        set_time_limit(180);

        $api = $this->apiKlaten();

        if ($api === null) {
            return back()->with('error', 'Sinkronisasi siswa membutuhkan koneksi API.');
        }

        try {
            $hasil = $api->post('tatausaha/sync-siswa/preview', [], 180);
        } catch (KlatenApiException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $preview = $this->bentukPreviewSync($hasil);

        return view('tata-usaha.master-siswa-sync-preview', [
            'account' => auth()->user(),
            'groups' => TataUsahaMenu::groups(),
            'current' => TataUsahaMenu::find('master-siswa'),
            'preview' => $preview,
            'samaPaginator' => $this->paginatorSyncPreview('sama', $preview),
            'lokalPaginator' => $this->paginatorSyncPreview('hanya_lokal', $preview),
        ]);
    }

    public function syncPreviewDaftar(Request $request): View|RedirectResponse
    {
        set_time_limit(180);

        $api = $this->apiKlaten();

        if ($api === null) {
            return redirect()
                ->route('tatausaha.menu', 'master-siswa')
                ->with('error', 'Sinkronisasi siswa membutuhkan koneksi API.');
        }

        $jenis = $request->string('jenis')->toString();
        $halaman = max(1, (int) $request->query('page', $request->query('halaman', 1)));

        if (! in_array($jenis, ['sama', 'hanya_lokal'], true)) {
            return redirect()->route('tatausaha.menu', 'master-siswa');
        }

        try {
            $hasil = $api->get('tatausaha/sync-siswa/daftar', [
                'jenis' => $jenis,
                'halaman' => $halaman,
                'jumlah' => 50,
            ], 180);
        } catch (KlatenApiException $exception) {
            return redirect()
                ->route('tatausaha.menu', 'master-siswa')
                ->with('error', $exception->getMessage());
        }

        $preview = $this->bentukPreviewSync($hasil);

        return view('tata-usaha.master-siswa-sync-preview', [
            'account' => auth()->user(),
            'groups' => TataUsahaMenu::groups(),
            'current' => TataUsahaMenu::find('master-siswa'),
            'preview' => $preview,
            'samaPaginator' => $this->paginatorSyncPreview('sama', $preview),
            'lokalPaginator' => $this->paginatorSyncPreview('hanya_lokal', $preview),
        ]);
    }

    public function sync(): RedirectResponse
    {
        set_time_limit(180);

        $api = $this->apiKlaten();

        if ($api === null) {
            return redirect()
                ->route('tatausaha.menu', 'master-siswa')
                ->with('error', 'Sinkronisasi siswa membutuhkan koneksi API.');
        }

        try {
            $hasil = $api->post('tatausaha/sync-siswa', [], 180);
        } catch (KlatenApiException $exception) {
            return redirect()
                ->route('tatausaha.menu', 'master-siswa')
                ->with('error', $exception->getMessage());
        }

        Cache::forget('scctcust.kelas');

        $dibaca = (int) ($hasil['dibaca'] ?? 0);
        $ditambah = (int) ($hasil['ditambah'] ?? 0);
        $diperbarui = (int) ($hasil['diperbarui'] ?? 0);
        $sama = (int) ($hasil['sama'] ?? 0);

        return redirect()
            ->route('tatausaha.menu', 'master-siswa')
            ->with(
                'status',
                "Sinkronisasi selesai. Dibaca {$dibaca}, ditambah {$ditambah}, diperbarui {$diperbarui}, sama {$sama}."
            );
    }

    public function storeAtribut(StoreSiswaAtributRequest $request): RedirectResponse
    {
        $nama = trim($request->string('nama')->toString());
        $sudahAda = SiswaAtribut::query()->where('nama', $nama)->exists();

        if ($sudahAda) {
            return back()
                ->withErrors(['nama' => 'Data tambahan ini sudah ada.'])
                ->withInput();
        }

        $jenis = $request->string('jenis')->toString();

        SiswaAtribut::query()->create([
            'nama' => $nama,
            'jenis' => in_array($jenis, ['file', 'foto'], true) ? 'file' : 'teks',
            'urut' => ((int) SiswaAtribut::query()->max('urut')) + 1,
        ]);

        return back()->with('status', 'Data tambahan disimpan.');
    }

    public function destroyAtribut(int $id): RedirectResponse
    {
        $atribut = SiswaAtribut::query()->findOrFail($id);
        SiswaAtributNilai::query()->where('atribut_id', $atribut->id)->update([
            'deleted_at' => now(),
        ]);
        $atribut->delete();

        return back()->with('status', 'Data tambahan dihapus.');
    }

    public function storeNilai(StoreSiswaNilaiRequest $request, int $custid): RedirectResponse
    {
        $santri = Santri::query()->findOrFail($custid);
        $this->pastikanUnit($santri);
        $masukan = $request->validated('nilai');
        $masukan = is_array($masukan) ? $masukan : [];

        foreach (SiswaAtribut::query()->orderBy('urut')->get() as $atribut) {
            $tersimpan = SiswaAtributNilai::query()
                ->where('CUSTID', $santri->CUSTID)
                ->where('atribut_id', $atribut->id)
                ->first();

            if ($atribut->berupaBerkas()) {
                try {
                    $this->simpanBerkas($request, $santri->CUSTID, $atribut, $tersimpan);
                } catch (RaportStorageException $exception) {
                    return back()->with('error', $exception->getMessage())->withInput();
                }

                continue;
            }

            $teks = trim((string) ($masukan[$atribut->id] ?? $masukan[(string) $atribut->id] ?? ''));

            if ($teks === '') {
                $tersimpan?->delete();

                continue;
            }

            if ($tersimpan === null) {
                SiswaAtributNilai::query()->create([
                    'CUSTID' => $santri->CUSTID,
                    'atribut_id' => $atribut->id,
                    'nilai' => $teks,
                ]);

                continue;
            }

            $tersimpan->nilai = $teks;
            $tersimpan->save();
        }

        return back()->with('status', 'Data tambahan siswa disimpan.');
    }

    public function destroyNilai(int $custid, int $id): RedirectResponse
    {
        $santri = Santri::query()->findOrFail($custid);
        $this->pastikanUnit($santri);
        $nilai = SiswaAtributNilai::query()
            ->where('CUSTID', $custid)
            ->whereKey($id)
            ->firstOrFail();
        $nilai->delete();

        return back()->with('status', 'Nilai data tambahan dihapus.');
    }

    public function berkas(int $custid, int $atribut): Response|StreamedResponse
    {
        $santri = Santri::query()->findOrFail($custid);
        $this->pastikanUnit($santri);
        $jenis = (string) SiswaAtribut::query()->whereKey($atribut)->value('jenis');
        $nilai = SiswaAtributNilai::query()
            ->where('CUSTID', $custid)
            ->where('atribut_id', $atribut)
            ->firstOrFail();
        $path = (string) $nilai->nilai;

        if (! in_array($jenis, ['file', 'foto'], true)) {
            abort(404);
        }

        if ($this->berkasLokal($path)) {
            if (! Storage::disk('local')->exists($path)) {
                abort(404);
            }

            return Storage::disk('local')->response($path);
        }

        if (! $this->berkasRemote($path)) {
            abort(404);
        }

        $isi = $this->files->contents(RaportFileStorage::FILE_TAMBAHAN, $path);

        if ($isi === null) {
            abort(404);
        }

        return response($isi, 200, [
            'Content-Type' => $this->files->mime($path),
            'Content-Disposition' => 'inline; filename="'.$path.'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function simpanBerkas(StoreSiswaNilaiRequest $request, int $custid, SiswaAtribut $atribut, ?SiswaAtributNilai $tersimpan): void
    {
        $berkas = $request->file('berkas.'.$atribut->id);

        if (! $berkas instanceof UploadedFile) {
            return;
        }

        $path = $this->files->storeNamed(
            RaportFileStorage::FILE_TAMBAHAN,
            $berkas,
            $this->namaBerkasTambahan($berkas, $custid, $atribut->id),
        );

        if ($tersimpan === null) {
            SiswaAtributNilai::query()->create([
                'CUSTID' => $custid,
                'atribut_id' => $atribut->id,
                'nilai' => $path,
            ]);

            return;
        }

        $lama = (string) $tersimpan->nilai;
        $tersimpan->nilai = $path;
        $tersimpan->save();

        if ($lama !== $path && $this->berkasLokal($lama)) {
            Storage::disk('local')->delete($lama);
        }
    }

    private function namaBerkasTambahan(UploadedFile $berkas, int $custid, int $atributId): string
    {
        $ext = strtolower($berkas->getClientOriginalExtension() ?: 'bin');
        $asal = pathinfo($berkas->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug(Str::limit((string) $asal, 30, ''));

        if ($slug === '') {
            $slug = 'berkas';
        }

        return $this->files->namedFilename(
            $custid.'-'.$atributId.'-'.$slug.'-'.Str::lower(Str::random(4)).'.'.$ext,
            'berkas',
        );
    }

    /**
     * @param  array<string, mixed>  $hasil
     * @return array{
     *   dibaca: int,
     *   baru: int,
     *   berubah: int,
     *   sama: int,
     *   hanya_lokal: int,
     *   per_halaman: int,
     *   data_baru: list<array<string, mixed>>,
     *   data_berubah: list<array<string, mixed>>,
     *   data_sama: list<array<string, mixed>>,
     *   data_hanya_lokal: list<array<string, mixed>>,
     *   sama_halaman: int,
     *   sama_total_halaman: int,
     *   hanya_lokal_halaman: int,
     *   hanya_lokal_total_halaman: int
     * }
     */
    private function bentukPreviewSync(array $hasil): array
    {
        return [
            'dibaca' => (int) ($hasil['dibaca'] ?? 0),
            'baru' => (int) ($hasil['baru'] ?? 0),
            'berubah' => (int) ($hasil['berubah'] ?? 0),
            'sama' => (int) ($hasil['sama'] ?? 0),
            'hanya_lokal' => (int) ($hasil['hanya_lokal'] ?? 0),
            'per_halaman' => (int) ($hasil['per_halaman'] ?? 50),
            'data_baru' => is_array($hasil['data_baru'] ?? null) ? $hasil['data_baru'] : [],
            'data_berubah' => is_array($hasil['data_berubah'] ?? null) ? $hasil['data_berubah'] : [],
            'data_sama' => is_array($hasil['data_sama'] ?? null) ? $hasil['data_sama'] : [],
            'data_hanya_lokal' => is_array($hasil['data_hanya_lokal'] ?? null) ? $hasil['data_hanya_lokal'] : [],
            'sama_halaman' => (int) ($hasil['sama_halaman'] ?? 1),
            'sama_total_halaman' => max(1, (int) ($hasil['sama_total_halaman'] ?? 1)),
            'hanya_lokal_halaman' => (int) ($hasil['hanya_lokal_halaman'] ?? 1),
            'hanya_lokal_total_halaman' => max(1, (int) ($hasil['hanya_lokal_total_halaman'] ?? 1)),
        ];
    }

    /**
     * @param  array{
     *   sama: int,
     *   hanya_lokal: int,
     *   per_halaman: int,
     *   data_sama: list<array<string, mixed>>,
     *   data_hanya_lokal: list<array<string, mixed>>,
     *   sama_halaman: int,
     *   hanya_lokal_halaman: int
     * }  $preview
     */
    private function paginatorSyncPreview(string $jenis, array $preview): LengthAwarePaginator
    {
        $perHalaman = max(1, $preview['per_halaman']);

        if ($jenis === 'sama') {
            $items = $preview['data_sama'];
            $total = $preview['sama'];
            $halaman = max(1, $preview['sama_halaman']);
            $fragment = 'sama';
        } else {
            $items = $preview['data_hanya_lokal'];
            $total = $preview['hanya_lokal'];
            $halaman = max(1, $preview['hanya_lokal_halaman']);
            $fragment = 'hanya-lokal';
        }

        return (new LengthAwarePaginator(
            $items,
            $total,
            $perHalaman,
            $halaman,
            [
                'path' => route('tatausaha.master-siswa.sync.preview.daftar'),
                'pageName' => 'page',
                'query' => ['jenis' => $jenis],
            ],
        ))->fragment($fragment);
    }

    private function berkasLokal(string $path): bool
    {
        return (str_starts_with($path, 'siswa-berkas/') || str_starts_with($path, 'siswa-foto/'))
            && ! str_contains($path, '..');
    }

    private function berkasRemote(string $path): bool
    {
        return $path !== ''
            && ! str_contains($path, '/')
            && ! str_contains($path, '\\')
            && ! str_contains($path, '..');
    }

    private function jumlah(Request $request): int
    {
        $jumlah = (int) $request->query('jumlah', 30);

        return in_array($jumlah, self::PILIHAN_JUMLAH, true) ? $jumlah : 30;
    }

    private function cari(Request $request): string
    {
        $cari = trim((string) $request->query('q', ''));

        if ($cari === '' || mb_strlen($cari) > 70) {
            return '';
        }

        return $cari;
    }

    private function status(Request $request): string
    {
        $status = trim((string) $request->query('status', ''));

        return in_array($status, ['0', '1'], true) ? $status : '';
    }

    private function unit(Request $request): string
    {
        return trim((string) $request->query('unit', ''));
    }

    private function unitTerkunci(): ?string
    {
        $unit = trim((string) auth()->user()?->unit);

        if ($unit === '') {
            return null;
        }

        return ReferensiPelanggaran::canonicalUnit($unit) ?? $unit;
    }

    private function pastikanUnit(Santri $santri): void
    {
        $terkunci = $this->unitTerkunci();

        if ($terkunci === null) {
            return;
        }

        $milik = strtoupper(trim((string) $santri->CODE02));
        $kode = array_map(
            fn (string $nilai): string => strtoupper($nilai),
            UnitRaport::kode($terkunci),
        );

        abort_unless(in_array($milik, $kode, true), 404);
    }

    /**
     * @return Collection<int, string>
     */
    private function daftarUnit(): Collection
    {
        /** @var array<int, string> $cached */
        $cached = Cache::remember('scctcust.unit-master', now()->addMinutes(10), function (): array {
            return Santri::query()
                ->whereNotNull('CODE02')
                ->where('CODE02', '!=', '')
                ->distinct()
                ->orderBy('CODE02')
                ->pluck('CODE02')
                ->map(fn (mixed $nilai): string => trim((string) $nilai))
                ->filter(fn (string $nilai): bool => $nilai !== '')
                ->unique()
                ->values()
                ->all();
        });

        return collect($cached);
    }

    private function databaseUnavailable(): RedirectResponse
    {
        return redirect()
            ->route('tatausaha.home')
            ->withErrors([
                'database' => 'Tidak dapat terhubung ke database. Periksa koneksi, lalu coba lagi.',
            ]);
    }

    /**
     * @param  Collection<int, Santri>  $siswa
     * @param  Collection<int, SiswaAtribut>  $atribut
     * @return Collection<string, string>
     */
    private function nilaiHalaman(Collection $siswa, Collection $atribut): Collection
    {
        if ($siswa->isEmpty() || $atribut->isEmpty()) {
            return collect();
        }

        return SiswaAtributNilai::query()
            ->whereIn('CUSTID', $siswa->pluck('CUSTID'))
            ->whereIn('atribut_id', $atribut->pluck('id'))
            ->get()
            ->mapWithKeys(fn (SiswaAtributNilai $baris): array => [
                $baris->CUSTID.'-'.$baris->atribut_id => (string) $baris->nilai,
            ]);
    }
}
