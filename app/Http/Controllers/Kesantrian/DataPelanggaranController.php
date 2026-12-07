<?php

namespace App\Http\Controllers\Kesantrian;

use App\Http\Controllers\Controller;
use App\Kesantrian\KesantrianMenu;
use App\Models\Santri;
use App\Models\TahunAkademik;
use App\Services\KlatenApi;
use App\Services\KlatenApiException;
use App\Tables\ColumnGroup;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DataPelanggaranController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $api = $this->apiKlaten();

        if ($api !== null) {
            return $this->indexDariApi($request, $api);
        }

        try {
            $years = TahunAkademik::query()->orderByDesc('urut')->get();
            $classes = Santri::daftarKelas();

            $selectedYear = TahunAkademik::dikenal((string) $request->query('thn_aka', ''));
            $selectedClass = Santri::teksTerdaftar('DESC02', (string) $request->query('kelas', ''));
            $search = mb_substr(trim((string) $request->query('q', '')), 0, 70);

            $identitas = DB::table('scctcust')
                ->select('NOCUST')
                ->selectRaw('MIN(NMCUST) as NMCUST')
                ->selectRaw('MIN(DESC02) as DESC02')
                ->groupBy('NOCUST')
                ->havingRaw('COUNT(DISTINCT TRIM(NMCUST)) = 1');

            $query = DB::table('akademik_pelanggaran as p')
                ->leftJoinSub($identitas, 'c', function ($join): void {
                    $join->on('c.NOCUST', '=', 'p.NOCUST');
                })
                ->select(
                    'p.NOCUST',
                    'c.NMCUST',
                    'c.DESC02 as kelas',
                    'p.thn_aka',
                    DB::raw('COALESCE(SUM(p.skor_kredit), 0) as total_pelanggaran'),
                    DB::raw('COALESCE(SUM(p.skor_debet), 0) as total_remisi'),
                    DB::raw('COALESCE(SUM(p.skor_kredit), 0) - COALESCE(SUM(p.skor_debet), 0) as total_skor'),
                    DB::raw('COUNT(p.urut) as total_catatan')
                )
                ->groupBy('p.NOCUST', 'c.NMCUST', 'c.DESC02', 'p.thn_aka');

            if ($selectedYear !== '') {
                $query->where('p.thn_aka', $selectedYear);
            }

            if ($selectedClass !== '') {
                $query->where('c.DESC02', $selectedClass);
            }

            if ($search !== '') {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(function ($q) use ($like): void {
                    $q->where('p.NOCUST', 'like', $like)
                        ->orWhere('c.NMCUST', 'like', $like);
                });
            }

            $columnGroups = [
                'NOCUST' => ['sql' => 'p.NOCUST', 'label' => 'NIS'],
                'NMCUST' => ['sql' => 'c.NMCUST', 'label' => 'Nama Siswa'],
                'kelas' => ['sql' => 'c.DESC02', 'label' => 'Kelas'],
                'total_pelanggaran' => ['sql' => 'total_pelanggaran', 'label' => 'Pelanggaran'],
                'total_remisi' => ['sql' => 'total_remisi', 'label' => 'Remisi'],
                'total_skor' => ['sql' => 'total_skor', 'label' => 'Total'],
                'thn_aka' => ['sql' => 'p.thn_aka', 'label' => 'Thn Akademik'],
            ];
            $groupKey = ColumnGroup::key($request, $columnGroups);
            $records = ColumnGroup::order($query, $groupKey, $columnGroups)
                ->orderByDesc('total_skor')
                ->orderBy('c.NMCUST')
                ->paginate(30)
                ->withQueryString();
        } catch (QueryException) {
            return $this->databaseUnavailable();
        }

        return view('kesantrian.data-pelanggaran', [
            'account' => auth()->user(),
            'groups' => KesantrianMenu::groups(),
            'current' => KesantrianMenu::find('data-pelanggaran'),
            'years' => $years,
            'classes' => $classes,
            'selectedYear' => $selectedYear,
            'selectedClass' => $selectedClass,
            'search' => $search,
            'records' => $records,
            'groupKey' => $groupKey,
            'groupLabel' => ColumnGroup::label($groupKey, $columnGroups),
        ]);
    }

    public function detail(Request $request): JsonResponse
    {
        $nis = mb_substr(trim((string) $request->query('nis', '')), 0, 15);
        $nama = mb_substr(trim((string) $request->query('nama', '')), 0, 70);
        $thnAka = mb_substr(trim((string) $request->query('thn', '')), 0, 30);

        if ($nis === '') {
            return response()->json(['message' => 'NIS tidak valid.'], 422);
        }

        $api = $this->apiKlaten();

        if ($api !== null) {
            return $this->detailDariApi($api, $nis, $nama, $thnAka);
        }

        try {
            $namaTersimpan = Santri::query()
                ->where('NOCUST', $nis)
                ->orderBy('CUSTID')
                ->pluck('NMCUST')
                ->map(fn (mixed $nilai): string => trim((string) $nilai))
                ->filter(fn (string $nilai): bool => $nilai !== '')
                ->unique()
                ->values();
            $santri = null;

            if ($nama !== '' && $namaTersimpan->contains($nama)) {
                $santri = Santri::query()
                    ->where('NOCUST', $nis)
                    ->where('NMCUST', $nama)
                    ->orderBy('CUSTID')
                    ->first();
            } elseif ($nama === '' && $namaTersimpan->count() === 1) {
                $santri = Santri::query()
                    ->where('NOCUST', $nis)
                    ->orderBy('CUSTID')
                    ->first();
            }

            $items = DB::table('akademik_pelanggaran as p')
                ->leftJoin('akademik_ref_langgar as r', function ($join): void {
                    $join->on('r.urut', '=', 'p.id_pelanggaran')
                        ->orOn('r.urut', '=', 'p.id_remisi');
                })
                ->where('p.NOCUST', $nis)
                ->when($thnAka !== '', fn ($q) => $q->where('p.thn_aka', $thnAka))
                ->orderByDesc('p.tgl_kejadian')
                ->orderByDesc('p.urut')
                ->get([
                    'p.urut',
                    'p.tgl_kejadian',
                    'p.skor_kredit',
                    'p.skor_debet',
                    'p.id_pelanggaran',
                    'p.id_remisi',
                    'p.keterangan',
                    'p.thn_aka',
                    'r.jenis_pelangaran',
                ]);
        } catch (QueryException) {
            return response()->json(['message' => 'Tidak dapat terhubung ke database.'], 503);
        }

        return response()->json([
            'nis' => $nis,
            'nama' => $santri?->nama() ?: ($nama !== '' ? $nama : '-'),
            'kelas' => trim((string) ($santri?->DESC02 ?? '')),
            'thn_aka' => $thnAka,
            'total_pelanggaran' => (int) $items->sum('skor_kredit'),
            'total_remisi' => (int) $items->sum('skor_debet'),
            'total_skor' => (int) ($items->sum('skor_kredit') - $items->sum('skor_debet')),
            'items' => $items->map(fn ($item) => [
                'urut' => $item->urut,
                'tanggal' => $item->tgl_kejadian ? Carbon::parse($item->tgl_kejadian)->format('d/m/Y') : '-',
                'jenis' => $item->id_pelanggaran !== null ? 'Pelanggaran' : 'Remisi',
                'pelanggaran' => $item->id_pelanggaran !== null
                    ? (string) ($item->jenis_pelangaran ?? 'Pelanggaran')
                    : 'Remisi',
                'skor_kredit' => $item->id_pelanggaran !== null ? (string) $item->skor_kredit : '',
                'skor_debet' => $item->id_pelanggaran === null ? (string) $item->skor_debet : '',
                'keterangan' => $item->keterangan ?? '-',
                'thn_aka' => $item->thn_aka,
            ]),
        ]);
    }

    private function indexDariApi(Request $request, KlatenApi $api): View|RedirectResponse
    {
        $columnGroups = [
            'NOCUST' => ['sql' => 'p.NOCUST', 'label' => 'NIS'],
            'NMCUST' => ['sql' => 'c.NMCUST', 'label' => 'Nama Siswa'],
            'kelas' => ['sql' => 'c.DESC02', 'label' => 'Kelas'],
            'total_pelanggaran' => ['sql' => 'total_pelanggaran', 'label' => 'Pelanggaran'],
            'total_remisi' => ['sql' => 'total_remisi', 'label' => 'Remisi'],
            'total_skor' => ['sql' => 'total_skor', 'label' => 'Total'],
            'thn_aka' => ['sql' => 'p.thn_aka', 'label' => 'Thn Akademik'],
        ];
        $groupKey = ColumnGroup::key($request, $columnGroups);
        $search = mb_substr(trim((string) $request->query('q', '')), 0, 70);

        try {
            $tahun = $api->get('kesantrian/tahun-akademik')['data'] ?? [];
            $kelas = $api->get('kesantrian/kelas')['data'] ?? [];
            $years = collect(is_array($tahun) ? $tahun : [])
                ->map(fn (mixed $nilai): object => (object) [
                    'thn_aka' => is_array($nilai) ? (string) ($nilai['thn_aka'] ?? '') : (string) $nilai,
                ]);
            $classes = collect(is_array($kelas) ? $kelas : [])
                ->map(fn (mixed $nilai): string => (string) $nilai)
                ->filter(fn (string $nilai): bool => $nilai !== '')
                ->values();
            $selectedYear = $years->contains(fn (object $tahun): bool => $tahun->thn_aka === (string) $request->query('thn_aka', ''))
                ? (string) $request->query('thn_aka')
                : '';
            $selectedClass = $classes->contains((string) $request->query('kelas', ''))
                ? (string) $request->query('kelas')
                : '';
            $halaman = max(1, (int) $request->query('page', 1));
            $muatan = $api->get('kesantrian/data-pelanggaran', [
                'halaman' => $halaman,
                'jumlah' => 30,
                'thn_aka' => $selectedYear,
                'kelas' => $selectedClass,
                'q' => $search,
                'grup' => $groupKey ?? '',
            ]);
        } catch (KlatenApiException) {
            return $this->databaseUnavailable();
        }

        $baris = collect(is_array($muatan['data'] ?? null) ? $muatan['data'] : [])
            ->map(fn (mixed $baris): object => (object) (is_array($baris) ? $baris : []));
        $records = new LengthAwarePaginator(
            $baris,
            (int) ($muatan['total'] ?? 0),
            30,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('kesantrian.data-pelanggaran', [
            'account' => auth()->user(),
            'groups' => KesantrianMenu::groups(),
            'current' => KesantrianMenu::find('data-pelanggaran'),
            'years' => $years,
            'classes' => $classes,
            'selectedYear' => $selectedYear,
            'selectedClass' => $selectedClass,
            'search' => $search,
            'records' => $records,
            'groupKey' => $groupKey,
            'groupLabel' => ColumnGroup::label($groupKey, $columnGroups),
        ]);
    }

    private function detailDariApi(KlatenApi $api, string $nis, string $nama, string $thnAka): JsonResponse
    {
        try {
            $muatan = $api->get('kesantrian/data-pelanggaran/detail', [
                'nis' => $nis,
                'nama' => $nama,
                'thn_aka' => $thnAka,
            ]);
        } catch (KlatenApiException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        $catatan = collect(is_array($muatan['catatan'] ?? null) ? $muatan['catatan'] : []);

        return response()->json([
            'nis' => $nis,
            'nama' => (string) ($muatan['nama'] ?? '-'),
            'kelas' => (string) ($muatan['kelas'] ?? ''),
            'thn_aka' => $thnAka,
            'total_pelanggaran' => (int) ($muatan['total_pelanggaran'] ?? 0),
            'total_remisi' => (int) ($muatan['total_remisi'] ?? 0),
            'total_skor' => (int) ($muatan['total_skor'] ?? 0),
            'items' => $catatan->map(fn (mixed $item): array => [
                'urut' => is_array($item) ? $item['urut'] : null,
                'tanggal' => is_array($item) && ! empty($item['tgl_kejadian']) ? Carbon::parse($item['tgl_kejadian'])->format('d/m/Y') : '-',
                'jenis' => is_array($item) && ($item['id_pelanggaran'] ?? null) !== null ? 'Pelanggaran' : 'Remisi',
                'pelanggaran' => is_array($item) && ($item['id_pelanggaran'] ?? null) !== null
                    ? (string) ($item['jenis_pelangaran'] ?? 'Pelanggaran')
                    : 'Remisi',
                'skor_kredit' => is_array($item) && ($item['id_pelanggaran'] ?? null) !== null ? (string) $item['skor_kredit'] : '',
                'skor_debet' => is_array($item) && ($item['id_pelanggaran'] ?? null) === null ? (string) ($item['skor_debet'] ?? '') : '',
                'keterangan' => is_array($item) ? ($item['keterangan'] ?? '-') : '-',
                'thn_aka' => is_array($item) ? ($item['thn_aka'] ?? '') : '',
            ]),
        ]);
    }

    private function databaseUnavailable(): RedirectResponse
    {
        return redirect()
            ->route('kesantrian.home')
            ->withErrors([
                'database' => 'Tidak dapat terhubung ke database. Periksa koneksi, lalu coba lagi.',
            ]);
    }
}
