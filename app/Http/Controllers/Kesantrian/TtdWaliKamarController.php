<?php

namespace App\Http\Controllers\Kesantrian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kesantrian\StoreTtdWaliKamarRequest;
use App\Models\TtdWaliKamar;
use App\Services\RaportFileStorage;
use App\Services\RaportKesantrianCetakBuilder;
use App\Services\RaportStorageException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TtdWaliKamarController extends Controller
{
    public function __construct(private RaportFileStorage $files) {}

    public function store(StoreTtdWaliKamarRequest $request): RedirectResponse
    {
        $nama = trim($request->string('nama')->toString());
        $berkas = $request->file('berkas');

        if (! $berkas instanceof UploadedFile) {
            return back()->with('error', 'Tanda tangan wajib dipilih.')->withInput();
        }

        try {
            $path = $this->files->storeNamed(
                RaportFileStorage::TTD,
                $berkas,
                $this->namaBerkas($berkas, $nama),
            );
        } catch (RaportStorageException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        $ada = TtdWaliKamar::query()->get()->first(
            fn (TtdWaliKamar $ttd): bool => TtdWaliKamar::kunci($ttd->nama) === TtdWaliKamar::kunci($nama)
        );

        if ($ada === null) {
            TtdWaliKamar::query()->create([
                'nama' => $nama,
                'berkas' => $path,
            ]);
            RaportKesantrianCetakBuilder::buangCacheTtd($path);

            return back()->with('status', 'Tanda tangan wali kamar disimpan.');
        }

        $lama = (string) $ada->berkas;
        $ada->nama = $nama;
        $ada->berkas = $path;
        $ada->save();
        RaportKesantrianCetakBuilder::buangCacheTtd($lama);
        RaportKesantrianCetakBuilder::buangCacheTtd($path);

        if ($lama !== $path && $this->berkasLokal($lama)) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('status', 'Tanda tangan wali kamar diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $ttd = TtdWaliKamar::query()->findOrFail($id);
        $path = (string) $ttd->berkas;
        $ttd->delete();
        RaportKesantrianCetakBuilder::buangCacheTtd($path);

        if ($this->berkasLokal($path)) {
            Storage::disk('local')->delete($path);
        }

        return back()->with('status', 'Tanda tangan wali kamar dihapus.');
    }

    public function berkas(int $id): Response|StreamedResponse
    {
        $ttd = TtdWaliKamar::query()->findOrFail($id);
        $path = (string) $ttd->berkas;

        if ($this->berkasLokal($path)) {
            if (! Storage::disk('local')->exists($path)) {
                abort(404);
            }

            return Storage::disk('local')->response($path);
        }

        $isi = $this->files->contents(RaportFileStorage::TTD, $path);

        if ($isi === null) {
            abort(404);
        }

        return response($isi, 200, [
            'Content-Type' => $this->files->mime($path),
            'Content-Disposition' => 'inline; filename="'.$path.'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function namaBerkas(UploadedFile $berkas, string $nama): string
    {
        $ext = strtolower($berkas->getClientOriginalExtension() ?: 'png');
        $slug = Str::slug(Str::limit($nama, 40, ''));

        if ($slug === '') {
            $slug = 'wali';
        }

        return $this->files->namedFilename('ttd-'.$slug.'-'.Str::lower(Str::random(4)).'.'.$ext, 'ttd');
    }

    private function berkasLokal(string $path): bool
    {
        return str_starts_with($path, 'ttd-wali/') && ! str_contains($path, '..');
    }
}
