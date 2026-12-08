<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RaportFileStorage
{
    public const AKADEMIK = 'akademik';

    public const TAHFIDZ = 'tahfidz';

    public const TTD = 'ttd';

    public const FILE_TAMBAHAN = 'file_tambahan';

    public function store(string $kind, UploadedFile $file, string $filename, string $nis, string $year, string $exam): string
    {
        $filename = $this->availableName($kind, $filename);
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RaportStorageException('Berkas tidak dapat dibaca.');
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(60)
                ->attach('file', $contents, $filename)
                ->post($this->endpoint($kind), [
                    'nis' => $nis,
                    'tahun_aka' => $year,
                    'ujian' => $exam,
                    'submit' => 'Rapot',
                ]);
        } catch (ConnectionException) {
            throw new RaportStorageException('Server raport tidak dapat dihubungi. Coba lagi.');
        }

        if ($response->status() === 413) {
            throw new RaportStorageException('Berkas terlalu besar. Server raport hanya menerima berkas di bawah 1 MB.');
        }

        if (! $response->successful() || ! str_contains($response->body(), 'has been uploaded')) {
            throw new RaportStorageException('Berkas tidak tersimpan di server raport. Coba lagi.');
        }

        return $filename;
    }

    public function storeNamed(string $kind, UploadedFile $file, string $filename): string
    {
        $filename = $this->availableNamed($kind, $filename);
        $contents = file_get_contents($file->getRealPath());

        if ($contents === false) {
            throw new RaportStorageException('Berkas tidak dapat dibaca.');
        }

        try {
            $response = Http::connectTimeout(5)
                ->timeout(60)
                ->attach('file', $contents, $filename)
                ->post($this->endpoint($kind), [
                    'submit' => 'Upload',
                ]);
        } catch (ConnectionException) {
            throw new RaportStorageException('Server penyimpanan berkas tidak dapat dihubungi. Coba lagi.');
        }

        if ($response->status() === 413) {
            throw new RaportStorageException('Berkas terlalu besar untuk server penyimpanan.');
        }

        if (! $response->successful() || ! str_contains($response->body(), 'has been uploaded')) {
            throw new RaportStorageException($this->pesanGagalSimpan($response->body()));
        }

        return $filename;
    }

    public function url(string $kind, ?string $name): ?string
    {
        $name = $this->safeName((string) $name);

        if ($name === '') {
            return null;
        }

        return $this->base($kind).'/uploads/'.rawurlencode($name);
    }

    public function contents(string $kind, string $name): ?string
    {
        $url = $this->url($kind, $name);

        if ($url === null) {
            return null;
        }

        try {
            $response = Http::connectTimeout(3)->timeout(15)->get($url);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $body = $response->body();

        return $body === '' ? null : $body;
    }

    public function mime(string $name): string
    {
        return match (strtolower(pathinfo($this->safeName($name), PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
            default => 'application/octet-stream',
        };
    }

    public function filename(string $original): string
    {
        $name = $this->safeName($original);

        if ($name === '' || ! str_ends_with(strtolower($name), '.pdf')) {
            $name = ($name === '' ? 'raport' : $name).'.pdf';
        }

        if (strlen($name) > 250) {
            $name = substr($name, 0, 246).'.pdf';
        }

        return $name;
    }

    public function namedFilename(string $original, string $prefix = 'file'): string
    {
        $original = $this->safeName($original);
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        $base = pathinfo($original, PATHINFO_FILENAME);
        $base = $this->safeName($base === '' ? $prefix : $base);

        if ($ext === '') {
            $ext = 'bin';
        }

        $name = $base.'.'.$ext;

        if (strlen($name) > 90) {
            $name = substr($base, 0, max(1, 90 - strlen($ext) - 1)).'.'.$ext;
        }

        return $name;
    }

    private function availableName(string $kind, string $filename): string
    {
        $candidate = $filename;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (! $this->exists($kind, $candidate)) {
                return $candidate;
            }

            $candidate = Str::beforeLast($filename, '.').'-'.Str::lower(Str::random(4)).'.pdf';
        }

        return $candidate;
    }

    private function availableNamed(string $kind, string $filename): string
    {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $stem = pathinfo($filename, PATHINFO_FILENAME);
        $candidate = $filename;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (! $this->exists($kind, $candidate)) {
                return $candidate;
            }

            $candidate = $stem.'-'.Str::lower(Str::random(4)).($ext === '' ? '' : '.'.$ext);
        }

        return $candidate;
    }

    private function exists(string $kind, string $filename): bool
    {
        $url = $this->url($kind, $filename);

        if ($url === null) {
            return false;
        }

        try {
            return Http::connectTimeout(3)->timeout(5)->head($url)->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    private function endpoint(string $kind): string
    {
        return $this->base($kind).'/index.php';
    }

    private function base(string $kind): string
    {
        $root = rtrim((string) config('services.raport.host'), '/');
        $path = match ($kind) {
            self::TAHFIDZ => (string) config('services.raport.tahfidz_path'),
            self::TTD => (string) config('services.raport.ttd_path'),
            self::FILE_TAMBAHAN => (string) config('services.raport.file_tambahan_path'),
            default => (string) config('services.raport.akademik_path'),
        };

        return $root.'/'.trim($path, '/');
    }

    private function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[^\p{L}\p{N}.\- _()]+/u', '_', $name) ?? '';

        return trim($name, '._');
    }

    private function pesanGagalSimpan(string $body): string
    {
        $body = trim(preg_replace('/\s+/', ' ', strip_tags($body)) ?? '');

        if (str_contains($body, 'not writable') || str_contains($body, 'write permission')) {
            return 'Folder uploads di server belum bisa ditulis. Beri akses write pada folder uploads.';
        }

        if (str_contains($body, 'Upload folder missing')) {
            return 'Folder uploads di server belum ada atau tidak bisa dibuat.';
        }

        if (str_contains($body, 'too large')) {
            return 'Berkas terlalu besar untuk server penyimpanan.';
        }

        if (str_contains($body, 'Only jpg') || str_contains($body, 'not allowed')) {
            return 'Tipe berkas tidak diizinkan oleh server penyimpanan.';
        }

        return 'Berkas tidak tersimpan di server. Coba lagi.';
    }
}
