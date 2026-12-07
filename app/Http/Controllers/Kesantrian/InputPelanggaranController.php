<?php

namespace App\Http\Controllers\Kesantrian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kesantrian\StoreInputPelanggaranRequest;
use App\Kesantrian\KesantrianMenu;
use App\Models\CatatanPelanggaran;
use App\Models\ReferensiPelanggaran;
use App\Models\Santri;
use App\Models\TahunAkademik;
use App\Services\KlatenApi;
use App\Services\KlatenApiException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InputPelanggaranController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $api = $this->apiKlaten();

        if ($api !== null) {
            return $this->indexDariApi($request, $api);
        }

        try {
            $years = TahunAkademik::query()->orderByDesc('urut')->get();
            $unit = ReferensiPelanggaran::canonicalUnit((string) auth()->user()?->unit);
            $references = ReferensiPelanggaran::query()->orderBy('urut');

            if ($unit !== null) {
                $references->where('unit', $unit);
            }

            $references = $references->get();

            $selectedNis = trim((string) $request->query('nis', ''));
            $selectedSantri = null;
            $records = collect();
            $totals = ['pelanggaran' => 0, 'remisi' => 0, 'sisa' => 0];

            if ($selectedNis !== '') {
                $selectedSantri = Santri::query()->where('NOCUST', $selectedNis)->first();

                $records = DB::table('akademik_pelanggaran as p')
                    ->leftJoin('akademik_ref_langgar as r', function ($join): void {
                        $join->on('r.urut', '=', 'p.id_pelanggaran')
                            ->orOn('r.urut', '=', 'p.id_remisi');
                    })
                    ->leftJoin('scctcust as c', 'c.NOCUST', '=', 'p.NOCUST')
                    ->where('p.NOCUST', $selectedNis)
                    ->orderByDesc('p.urut')
                    ->get([
                        'p.urut',
                        'p.NOCUST',
                        'p.tgl_kejadian',
                        'p.skor_debet',
                        'p.skor_kredit',
                        'p.id_pelanggaran',
                        'p.id_remisi',
                        'p.keterangan',
                        'p.thn_aka',
                        'r.jenis_pelangaran',
                        'c.NMCUST',
                    ]);

                $totalPelanggaran = (int) $records->sum('skor_kredit');
                $totalRemisi = (int) $records->sum('skor_debet');
                $totals = [
                    'pelanggaran' => $totalPelanggaran,
                    'remisi' => $totalRemisi,
                    'sisa' => $totalPelanggaran - $totalRemisi,
                ];
            }
        } catch (QueryException) {
            return $this->databaseUnavailable();
        }

        return view('kesantrian.input-pelanggaran', [
            'account' => auth()->user(),
            'groups' => KesantrianMenu::groups(),
            'current' => KesantrianMenu::find('input-pelanggaran'),
            'years' => $years,
            'references' => $references,
            'records' => $records,
            'selectedNis' => $selectedNis,
            'selectedSantri' => $selectedSantri,
            'totals' => $totals,
        ]);
    }

    public function store(StoreInputPelanggaranRequest $request): RedirectResponse
    {
        $api = $this->apiKlaten();
        $violation = $request->string('jenis')->toString() === 'pelanggaran';

        if ($api !== null) {
            try {
                $muatan = [
                    'nocust' => $request->string('nocust')->toString(),
                    'tgl_kejadian' => $request->date('tgl_kejadian')->toDateString(),
                    'jenis' => $request->string('jenis')->toString(),
                    'skor' => $request->integer('skor'),
                    'keterangan' => $request->note(),
                    'thn_aka' => $request->string('thn_aka')->toString(),
                ];

                if ($violation) {
                    $muatan['id_langgar'] = $request->integer('id_langgar');
                }

                $api->post('kesantrian/input-pelanggaran', $muatan);
            } catch (KlatenApiException $exception) {
                return back()->with('error', $exception->getMessage())->withInput();
            }

            return redirect()
                ->route('kesantrian.menu', 'input-pelanggaran')
                ->with('status', $violation ? 'Pelanggaran disimpan.' : 'Remisi disimpan.');
        }

        $reference = $violation
            ? ReferensiPelanggaran::query()->findOrFail($request->integer('id_langgar'))
            : null;
        $score = $violation ? (int) $reference->skor : $request->integer('skor');
        $nocust = $request->string('nocust')->toString();

        try {
            CatatanPelanggaran::query()->create([
                'NOCUST' => $nocust,
                'tgl_kejadian' => $request->date('tgl_kejadian')->toDateString(),
                'skor_debet' => $violation ? null : $score,
                'skor_kredit' => $violation ? $score : null,
                'id_pelanggaran' => $violation ? $reference->urut : null,
                'id_remisi' => null,
                'keterangan' => $request->note(),
                'thn_aka' => $request->string('thn_aka')->toString(),
            ]);
        } catch (QueryException) {
            return $this->databaseUnavailable();
        }

        return redirect()
            ->route('kesantrian.menu', 'input-pelanggaran')
            ->with('status', $violation ? 'Pelanggaran disimpan.' : 'Remisi disimpan.');
    }

    public function santri(Request $request): JsonResponse
    {
        $nis = trim((string) $request->query('nis', ''));

        if ($nis === '' || strlen($nis) > 10) {
            return response()->json(['message' => 'NIS tidak ditemukan.'], 422);
        }

        $api = $this->apiKlaten();

        if ($api !== null) {
            return $this->santriDariApi($api, $nis);
        }

        try {
            $santri = Santri::query()->where('NOCUST', $nis)->first();
        } catch (QueryException) {
            return response()->json(['message' => 'Tidak dapat terhubung ke database. Periksa koneksi, lalu coba lagi.'], 503);
        }

        if ($santri === null) {
            return response()->json(['message' => 'NIS tidak ditemukan.'], 404);
        }

        $records = DB::table('akademik_pelanggaran as p')
            ->leftJoin('akademik_ref_langgar as r', function ($join): void {
                $join->on('r.urut', '=', 'p.id_pelanggaran')
                    ->orOn('r.urut', '=', 'p.id_remisi');
            })
            ->where('p.NOCUST', $nis)
            ->orderByDesc('p.urut')
            ->get([
                'p.urut',
                'p.tgl_kejadian',
                'p.skor_debet',
                'p.skor_kredit',
                'p.id_pelanggaran',
                'p.id_remisi',
                'p.keterangan',
                'p.thn_aka',
                'r.jenis_pelangaran',
            ]);

        return response()->json([
            'nama' => $santri->nama(),
            'nis' => trim((string) $santri->NOCUST),
            'records' => $records->map(fn ($r) => [
                'urut' => $r->urut,
                'nocust' => $nis,
                'nmcust' => $santri->nama(),
                'tanggal' => $r->tgl_kejadian ? Carbon::parse($r->tgl_kejadian)->format('d/m/Y') : '',
                'thn_aka' => $r->thn_aka ?? '',
                'jenis_pelangaran' => $r->id_pelanggaran !== null
                    ? (string) ($r->jenis_pelangaran ?? 'Pelanggaran')
                    : 'Remisi',
                'skor_kredit' => $r->id_pelanggaran !== null ? (string) $r->skor_kredit : '',
                'skor_debet' => $r->id_pelanggaran === null ? (string) $r->skor_debet : '',
                'keterangan' => $r->keterangan ?? '',
            ]),
            'totals' => [
                'pelanggaran' => (int) $records->sum('skor_kredit'),
                'remisi' => (int) $records->sum('skor_debet'),
                'sisa' => (int) ($records->sum('skor_kredit') - $records->sum('skor_debet')),
            ],
        ]);
    }

    private function indexDariApi(Request $request, KlatenApi $api): View|RedirectResponse
    {
        try {
            $tahun = $api->get('kesantrian/tahun-akademik')['data'] ?? [];
            $master = $api->get('kesantrian/pelanggaran')['data'] ?? [];
            $years = collect(is_array($tahun) ? $tahun : [])
                ->map(fn (mixed $nilai): object => (object) [
                    'thn_aka' => is_array($nilai) ? (string) ($nilai['thn_aka'] ?? '') : (string) $nilai,
                ]);
            $references = collect(is_array($master) ? $master : [])
                ->map(fn (mixed $baris): object => (object) (is_array($baris) ? $baris : []))
                ->sortBy('urut')
                ->values();
        } catch (KlatenApiException) {
            return $this->databaseUnavailable();
        }

        $selectedNis = trim((string) $request->query('nis', ''));
        $selectedSantri = null;
        $records = collect();
        $totals = ['pelanggaran' => 0, 'remisi' => 0, 'sisa' => 0];

        if ($selectedNis !== '') {
            try {
                $detail = $api->get('kesantrian/data-pelanggaran/detail', ['nis' => $selectedNis]);
            } catch (KlatenApiException) {
                return $this->databaseUnavailable();
            }

            $nama = (string) ($detail['nama'] ?? '');

            if ($nama !== '' && $nama !== '-') {
                $selectedSantri = new Santri;
                $selectedSantri->forceFill(['NOCUST' => $selectedNis, 'NMCUST' => $nama]);
            }

            $records = collect(is_array($detail['catatan'] ?? null) ? $detail['catatan'] : [])
                ->map(function (mixed $baris) use ($selectedNis, $nama): object {
                    $baris = is_array($baris) ? $baris : [];

                    return (object) [
                        'NOCUST' => $selectedNis,
                        'NMCUST' => $nama,
                        'tgl_kejadian' => $baris['tgl_kejadian'] ?? null,
                        'thn_aka' => $baris['thn_aka'] ?? '',
                        'jenis_pelangaran' => $baris['jenis_pelangaran'] ?? '',
                        'id_pelanggaran' => $baris['id_pelanggaran'] ?? null,
                        'id_remisi' => $baris['id_remisi'] ?? null,
                        'skor_kredit' => $baris['skor_kredit'] ?? null,
                        'skor_debet' => $baris['skor_debet'] ?? null,
                        'keterangan' => $baris['keterangan'] ?? '',
                    ];
                });
            $totals = [
                'pelanggaran' => (int) ($detail['total_pelanggaran'] ?? 0),
                'remisi' => (int) ($detail['total_remisi'] ?? 0),
                'sisa' => (int) ($detail['total_skor'] ?? 0),
            ];
        }

        return view('kesantrian.input-pelanggaran', [
            'account' => auth()->user(),
            'groups' => KesantrianMenu::groups(),
            'current' => KesantrianMenu::find('input-pelanggaran'),
            'years' => $years,
            'references' => $references,
            'records' => $records,
            'selectedNis' => $selectedNis,
            'selectedSantri' => $selectedSantri,
            'totals' => $totals,
        ]);
    }

    private function santriDariApi(KlatenApi $api, string $nis): JsonResponse
    {
        try {
            $detail = $api->get('kesantrian/data-pelanggaran/detail', ['nis' => $nis]);
        } catch (KlatenApiException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        $nama = (string) ($detail['nama'] ?? '');

        if ($nama === '' || $nama === '-') {
            return response()->json(['message' => 'NIS tidak ditemukan.'], 404);
        }

        $records = collect(is_array($detail['catatan'] ?? null) ? $detail['catatan'] : []);

        return response()->json([
            'nama' => $nama,
            'nis' => $nis,
            'records' => $records->map(fn (mixed $baris): array => [
                'urut' => is_array($baris) ? ($baris['urut'] ?? null) : null,
                'nocust' => $nis,
                'nmcust' => $nama,
                'tanggal' => is_array($baris) && ! empty($baris['tgl_kejadian']) ? Carbon::parse($baris['tgl_kejadian'])->format('d/m/Y') : '',
                'thn_aka' => is_array($baris) ? ($baris['thn_aka'] ?? '') : '',
                'jenis_pelangaran' => is_array($baris) && ($baris['id_pelanggaran'] ?? null) !== null
                    ? (string) ($baris['jenis_pelangaran'] ?? 'Pelanggaran')
                    : 'Remisi',
                'skor_kredit' => is_array($baris) && ($baris['id_pelanggaran'] ?? null) !== null ? (string) $baris['skor_kredit'] : '',
                'skor_debet' => is_array($baris) && ($baris['id_pelanggaran'] ?? null) === null ? (string) ($baris['skor_debet'] ?? '') : '',
                'keterangan' => is_array($baris) ? ($baris['keterangan'] ?? '') : '',
            ]),
            'totals' => [
                'pelanggaran' => (int) ($detail['total_pelanggaran'] ?? 0),
                'remisi' => (int) ($detail['total_remisi'] ?? 0),
                'sisa' => (int) ($detail['total_skor'] ?? 0),
            ],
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
