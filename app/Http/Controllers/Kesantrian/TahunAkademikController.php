<?php

namespace App\Http\Controllers\Kesantrian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kesantrian\StoreTahunAkademikRequest;
use App\Kesantrian\KesantrianMenu;
use App\Models\TahunAkademik;
use App\Services\KlatenApiException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TahunAkademikController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $api = $this->apiKlaten();

        if ($api !== null) {
            try {
                $daftar = $api->get('kesantrian/tahun-akademik')['data'] ?? [];
                $years = collect(is_array($daftar) ? $daftar : [])
                    ->map(fn (mixed $tahun): object => (object) [
                        'urut' => is_array($tahun) ? ($tahun['urut'] ?? '') : '',
                        'thn_aka' => is_array($tahun) ? (string) ($tahun['thn_aka'] ?? '') : (string) $tahun,
                    ]);
            } catch (KlatenApiException) {
                return $this->databaseUnavailable();
            }

            return view('kesantrian.tahun-akademik', [
                'account' => auth()->user(),
                'groups' => KesantrianMenu::groups(),
                'current' => KesantrianMenu::find('tahun-akademik'),
                'years' => $years,
            ]);
        }

        try {
            $years = TahunAkademik::query()->orderByDesc('thn_aka')->get();
        } catch (QueryException) {
            return $this->databaseUnavailable();
        }

        return view('kesantrian.tahun-akademik', [
            'account' => auth()->user(),
            'groups' => KesantrianMenu::groups(),
            'current' => KesantrianMenu::find('tahun-akademik'),
            'years' => $years,
        ]);
    }

    public function store(StoreTahunAkademikRequest $request): RedirectResponse
    {
        $label = $request->label();
        $api = $this->apiKlaten();

        if ($api !== null) {
            try {
                $api->post('kesantrian/tahun-akademik', [
                    'tahun' => $request->validated('tahun'),
                    'semester' => $request->validated('semester'),
                ]);
            } catch (KlatenApiException $exception) {
                return back()->with('error', $exception->getMessage())->withInput();
            }

            return redirect()
                ->route('kesantrian.menu', 'tahun-akademik')
                ->with('status', 'Tahun akademik '.$label.' ditambahkan.');
        }

        try {
            TahunAkademik::query()->create([
                'thn_aka' => $label,
            ]);
        } catch (QueryException) {
            return $this->databaseUnavailable();
        }

        return redirect()
            ->route('kesantrian.menu', 'tahun-akademik')
            ->with('status', 'Tahun akademik '.$label.' ditambahkan.');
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
