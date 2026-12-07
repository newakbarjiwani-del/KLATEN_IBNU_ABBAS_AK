<?php

namespace App\Http\Controllers\Kesantrian;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kesantrian\StoreTtdWaliKamarRequest;
use App\Models\TtdWaliKamar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TtdWaliKamarController extends Controller
{
    public function store(StoreTtdWaliKamarRequest $request): RedirectResponse
    {
        $nama = trim($request->string('nama')->toString());
        $berkas = $request->file('berkas');

        if (! $berkas instanceof UploadedFile) {
            return back()->with('error', 'Tanda tangan wajib dipilih.')->withInput();
        }

        $path = $berkas->store('ttd-wali', 'local');

        if (! is_string($path)) {
            return back()->with('error', 'Tanda tangan gagal disimpan.')->withInput();
        }

        $ada = TtdWaliKamar::query()->get()->first(
            fn (TtdWaliKamar $ttd): bool => TtdWaliKamar::kunci($ttd->nama) === TtdWaliKamar::kunci($nama)
        );

        if ($ada === null) {
            TtdWaliKamar::query()->create([
                'nama' => $nama,
                'berkas' => $path,
            ]);

            return back()->with('status', 'Tanda tangan wali kamar disimpan.');
        }

        $lama = (string) $ada->berkas;
        $ada->nama = $nama;
        $ada->berkas = $path;
        $ada->save();

        if ($lama !== $path && $this->berkasAman($lama)) {
            Storage::disk('local')->delete($lama);
        }

        return back()->with('status', 'Tanda tangan wali kamar diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $ttd = TtdWaliKamar::query()->findOrFail($id);
        $path = (string) $ttd->berkas;
        $ttd->delete();

        if ($this->berkasAman($path)) {
            Storage::disk('local')->delete($path);
        }

        return back()->with('status', 'Tanda tangan wali kamar dihapus.');
    }

    public function berkas(int $id): StreamedResponse
    {
        $ttd = TtdWaliKamar::query()->findOrFail($id);
        $path = (string) $ttd->berkas;

        if (! $this->berkasAman($path) || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path);
    }

    private function berkasAman(string $path): bool
    {
        return str_starts_with($path, 'ttd-wali/') && ! str_contains($path, '..');
    }
}
