<?php

namespace App\Http\Controllers\Kesantrian;

use App\Http\Controllers\Controller;
use App\Kesantrian\KesantrianMenu;
use App\Kesantrian\UnitRaport;
use App\Models\KategoriRaportKesantrian;
use App\Models\NilaiRaportKesantrian;
use App\Models\RaportKesantrian;
use App\Models\ReferensiPelanggaran;
use App\Models\SiswaAtribut;
use App\Models\SiswaAtributNilai;
use App\Models\TahunAkademik;
use App\Models\TtdWaliKamar;
use App\Services\RaportKesantrianCetakBuilder;
use App\Services\SpreadsheetFile;
use App\Tables\ColumnGroup;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class DataRaportKesantrianController extends Controller
{
    public function __construct(private RaportKesantrianCetakBuilder $cetakBuilder) {}

    public function index(Request $request): View
    {
        $unit = UnitRaport::dipilih($request->query('unit'));
        $kategori = KategoriRaportKesantrian::untuk($unit);
        $years = TahunAkademik::query()->orderBy('urut', 'desc')->get();

        $selectedPeriode = TahunAkademik::dikenal((string) $request->input('periode', ''));
        $tglAwal = $this->tanggal((string) $request->input('tgl_awal', ''));
        $tglAkhir = $this->tanggal((string) $request->input('tgl_akhir', ''));
        $search = mb_substr(trim((string) $request->input('q', '')), 0, 70);
        $columnGroups = [
            'periode' => ['sql' => 'r.periode', 'label' => 'Tahun akademik'],
            'NOCUST' => ['sql' => 'r.NOCUST', 'label' => 'NIS'],
            'NMCUST' => ['sql' => 's.NMCUST', 'label' => 'Nama Siswa'],
            'kelompok' => ['sql' => 's.DESC03', 'label' => 'Kelompok'],
            'tgl' => ['sql' => 'r.tgl', 'label' => 'Tanggal'],
        ];
        $groupKey = ColumnGroup::key($request, $columnGroups);
        $records = ColumnGroup::order($this->filtered($request, $unit), $groupKey, $columnGroups)
            ->orderBy('r.urut', 'desc')
            ->paginate(25)
            ->withQueryString();
        $this->lampirkanNilai($records->getCollection());
        $this->lampirkanDataTambahan($records->getCollection());

        return view('kesantrian.data-raport-kesantrian', [
            'account' => auth()->user(),
            'groups' => KesantrianMenu::groups(),
            'current' => KesantrianMenu::find('data-raport-kesantrian'),
            'years' => $years,
            'selectedPeriode' => $selectedPeriode,
            'tglAwal' => $tglAwal,
            'tglAkhir' => $tglAkhir,
            'search' => $search,
            'records' => $records,
            'groupKey' => $groupKey,
            'groupLabel' => ColumnGroup::label($groupKey, $columnGroups),
            'kategori' => $kategori,
            'units' => ReferensiPelanggaran::UNITS,
            'selectedUnit' => $unit,
            'lockedUnit' => UnitRaport::terkunci(),
            'tandaTanganWali' => Schema::hasTable('ttd_wali_kamar')
                ? TtdWaliKamar::query()->orderBy('nama')->get()
                : collect(),
            'waliHujroh' => $this->daftarWaliHujroh(),
        ]);
    }

    public function export(Request $request, SpreadsheetFile $sheets): BinaryFileResponse|RedirectResponse
    {
        $unit = UnitRaport::dipilih($request->query('unit'));
        $kategori = KategoriRaportKesantrian::untuk($unit);
        $items = $kategori->flatMap(fn (KategoriRaportKesantrian $kelompok) => $kelompok->items);
        if ($items->isEmpty()) {
            return redirect()
                ->route('kesantrian.menu', ['menu' => 'data-raport-kesantrian', 'unit' => $unit])
                ->with('error', 'Buat kategori dan butir raport untuk unit ini terlebih dahulu.');
        }

        $records = $this->filtered($request, $unit)->orderBy('r.urut', 'desc')->get();
        $this->lampirkanNilai($records);
        $this->lampirkanDataTambahan($records);
        $header = ['No', 'Tahun akademik', 'NIS', 'Kamar', 'Hujroh', 'Wali Hujroh', 'Nama', 'Kelompok', 'Tanggal'];
        foreach ($items as $item) {
            $header[] = $item->nama;
        }
        $header[] = 'Catatan';
        $rows = [$header];

        foreach ($records as $index => $row) {
            $line = [
                $index + 1,
                (string) $row->periode,
                trim((string) $row->NOCUST),
                (string) ($row->kamar ?? ''),
                (string) ($row->hujroh ?? ''),
                (string) ($row->wali_hujroh ?? ''),
                trim((string) $row->NMCUST),
                trim((string) $row->kelompok),
                (string) $row->tgl,
            ];
            foreach ($items as $item) {
                $line[] = (string) ($row->nilai[$item->id] ?? '');
            }
            $line[] = (string) $row->Catatan;
            $rows[] = $line;
        }

        return $sheets->download('raport-kesantrian.xlsx', $rows, 'Raport');
    }

    public function cetak(Request $request, int $urut): Response
    {
        return $this->unduhHtml($request, $urut, RaportKesantrianCetakBuilder::VERSI_V1);
    }

    public function cetakV2(Request $request, int $urut): Response
    {
        return $this->unduhHtml($request, $urut, RaportKesantrianCetakBuilder::VERSI_V2);
    }

    public function cetakData(Request $request, int $urut): JsonResponse
    {
        $versi = $request->query('versi') === RaportKesantrianCetakBuilder::VERSI_V2
            ? RaportKesantrianCetakBuilder::VERSI_V2
            : RaportKesantrianCetakBuilder::VERSI_V1;
        [$row, $kategori] = $this->siapkanCetak($request, $urut);

        return response()->json([
            'sukses' => true,
            'data' => $this->cetakBuilder->buat($row, $kategori, $versi),
        ]);
    }

    private function unduhHtml(Request $request, int $urut, string $versi): Response
    {
        [$row, $kategori] = $this->siapkanCetak($request, $urut);
        $data = $this->cetakBuilder->dataView($row, $kategori, $versi);
        $view = $versi === RaportKesantrianCetakBuilder::VERSI_V2
            ? 'kesantrian.raport-kesantrian-cetak-tripoli'
            : 'kesantrian.raport-kesantrian-cetak';
        $html = view($view, $data)->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$data['berkas'].'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @return array{0: object, 1: Collection<int, KategoriRaportKesantrian>}
     */
    private function siapkanCetak(Request $request, int $urut): array
    {
        $unit = UnitRaport::dipilih($request->query('unit'));
        $row = $this->filtered($request, $unit)
            ->addSelect(['s.DESC02 as kelas'])
            ->where('r.urut', $urut)
            ->first();
        abort_if($row === null, 404);

        $kategori = KategoriRaportKesantrian::untuk($unit)
            ->filter(fn (KategoriRaportKesantrian $kelompok): bool => $kelompok->items->isNotEmpty())
            ->values();
        $barisCetak = collect([$row]);
        $this->lampirkanNilai($barisCetak);
        $this->lampirkanDataTambahan($barisCetak);

        return [$row, $kategori];
    }

    private function filtered(Request $request, string $unit): Builder
    {
        $selectedPeriode = TahunAkademik::dikenal((string) $request->input('periode', ''));
        $tglAwal = $this->tanggal((string) $request->input('tgl_awal', ''));
        $tglAkhir = $this->tanggal((string) $request->input('tgl_akhir', ''));
        $search = mb_substr(trim((string) $request->input('q', '')), 0, 70);
        $like = '%'.addcslashes($search, '%_\\').'%';

        return UnitRaport::batasi(
            DB::table('akademik_raport_kesantrian as r')
                ->leftJoin('scctcust as s', 'r.NOCUST', '=', 's.NOCUST'),
            's.CODE02',
            $unit,
        )
            ->select([
                'r.urut',
                'r.NOCUST',
                'r.tgl',
                'r.periode',
                'r.Catatan',
                's.NMCUST',
                's.CUSTID',
                's.DESC03 as kelompok',
            ])
            ->when($selectedPeriode !== '', fn (Builder $query) => $query->where('r.periode', $selectedPeriode))
            ->when($tglAwal !== '', fn (Builder $query) => $query->where('r.tgl', '>=', $tglAwal))
            ->when($tglAkhir !== '', fn (Builder $query) => $query->where('r.tgl', '<=', $tglAkhir))
            ->when($search !== '', function (Builder $query) use ($like): void {
                $query->where(function (Builder $inner) use ($like): void {
                    $inner->where('r.NOCUST', 'like', $like)
                        ->orWhere('s.NMCUST', 'like', $like);
                });
            });
    }

    public function destroy(int $urut): RedirectResponse
    {
        $unit = UnitRaport::dipilih(request()->input('unit'));

        try {
            $owned = $this->filtered(request(), $unit)->where('r.urut', $urut)->exists();
            if (! $owned) {
                return back()->with('error', 'Data raport tidak ditemukan atau telah dihapus.');
            }

            NilaiRaportKesantrian::query()->where('raport_urut', $urut)->delete();
            RaportKesantrian::query()->where('urut', $urut)->delete();

            return back()->with('status', 'Data raport santri berhasil dihapus.');
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menghapus data: '.$e->getMessage());
        }
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
        ]);

        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return back()->with('error', 'Tidak ada data yang dipilih untuk dihapus.');
        }

        try {
            $unit = UnitRaport::dipilih($request->input('unit'));
            $owned = $this->filtered($request, $unit)->whereIn('r.urut', $ids)->pluck('r.urut');
            NilaiRaportKesantrian::query()->whereIn('raport_urut', $owned)->delete();
            $count = RaportKesantrian::query()->whereIn('urut', $owned)->delete();

            return back()->with('status', "Berhasil menghapus {$count} data raport santri terpilih.");
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal menghapus data: '.$e->getMessage());
        }
    }

    private function tanggal(string $nilai): string
    {
        $nilai = trim($nilai);

        if ($nilai === '' || $nilai === '0000-00-00') {
            return '';
        }

        $parsed = date_create($nilai);

        return $parsed === false ? '' : $parsed->format('Y-m-d');
    }

    /**
     * @return Collection<int, string>
     */
    private function daftarWaliHujroh(): Collection
    {
        if (! Schema::hasTable('siswa_atribut') || ! Schema::hasTable('siswa_atribut_nilai')) {
            return collect();
        }

        $atributId = SiswaAtribut::query()->where('nama', 'Wali Hujroh')->value('id');

        if ($atributId === null) {
            return collect();
        }

        return SiswaAtributNilai::query()
            ->where('atribut_id', $atributId)
            ->where('nilai', '!=', '')
            ->orderBy('nilai')
            ->pluck('nilai')
            ->map(fn (mixed $nama): string => trim((string) $nama))
            ->filter(fn (string $nama): bool => $nama !== '')
            ->unique()
            ->values();
    }

    private function lampirkanNilai(mixed $rows): void
    {
        $ids = collect($rows)->pluck('urut')->filter()->all();
        if ($ids === []) {
            return;
        }

        $nilai = [];
        foreach (NilaiRaportKesantrian::query()->whereIn('raport_urut', $ids)->get() as $row) {
            $nilai[$row->raport_urut][$row->item_id] = $row->nilai;
        }

        foreach ($rows as $row) {
            $row->nilai = $nilai[$row->urut] ?? [];
        }
    }

    /**
     * @param  iterable<int, object>  $rows
     */
    private function lampirkanDataTambahan(iterable $rows): void
    {
        $baris = collect($rows);
        $kolom = [
            'Kamar' => 'kamar',
            'Hujroh' => 'hujroh',
            'Wali Hujroh' => 'wali_hujroh',
        ];

        foreach ($baris as $row) {
            foreach ($kolom as $nama) {
                $row->{$nama} = '';
            }
        }

        if ($baris->isEmpty() || ! Schema::hasTable('siswa_atribut') || ! Schema::hasTable('siswa_atribut_nilai')) {
            return;
        }

        $atribut = SiswaAtribut::query()
            ->whereIn('nama', array_keys($kolom))
            ->get()
            ->reject(fn (SiswaAtribut $item): bool => $item->berupaBerkas())
            ->keyBy('nama');

        if ($atribut->isEmpty()) {
            return;
        }

        $nilai = SiswaAtributNilai::query()
            ->whereIn('CUSTID', $baris->pluck('CUSTID')->filter()->unique()->all())
            ->whereIn('atribut_id', $atribut->pluck('id'))
            ->get()
            ->groupBy(fn (SiswaAtributNilai $item): string => $item->CUSTID.'-'.$item->atribut_id);

        foreach ($baris as $row) {
            foreach ($kolom as $nama => $kolomBaris) {
                $id = $atribut->get($nama)?->id;
                $row->{$kolomBaris} = $id === null
                    ? ''
                    : (string) ($nilai->get($row->CUSTID.'-'.$id)?->first()?->nilai ?? '');
            }
        }
    }
}
