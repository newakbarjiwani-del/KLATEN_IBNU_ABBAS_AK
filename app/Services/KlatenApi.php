<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class KlatenApi
{
    public static function aktif(): bool
    {
        $token = session('portal_api_token');

        return (string) config('services.klaten_api.url') !== ''
            && is_string($token)
            && $token !== '';
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function masuk(string $users, string $password): array
    {
        return $this->kirim('post', 'masuk', [
            'users' => $users,
            'password' => $password,
        ], false);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function get(string $rute, array $query = [], int $timeout = 45): array
    {
        return $this->kirim('get', $rute, $query, true, $timeout);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    public function post(string $rute, array $body = [], int $timeout = 45): array
    {
        return $this->kirim('post', $rute, $body, true, $timeout);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function kirim(string $metode, string $rute, array $data, bool $pakaiToken, int $timeout = 45): array
    {
        $permintaan = Http::connectTimeout(5)
            ->timeout(max(1, $timeout))
            ->acceptJson();

        if ($pakaiToken) {
            $token = (string) session('portal_api_token');
            $permintaan = $permintaan->withToken($token)->withHeaders([
                'X-Token' => $token,
            ]);
        }

        if ($metode === 'get') {
            $permintaan = $permintaan->retry(2, 200, function (mixed $exception): bool {
                return $exception instanceof ConnectionException;
            }, false);
        }

        try {
            $respons = $metode === 'get'
                ? $permintaan->get($this->url($rute, $data))
                : $permintaan->post($this->url($rute), $data);
        } catch (ConnectionException) {
            throw new KlatenApiException('Tidak dapat terhubung ke API.');
        } catch (RequestException $exception) {
            $respons = $exception->response;
        }

        if ($pakaiToken && $respons->status() === 401) {
            $json = $respons->json();
            $pesan = is_array($json) ? (string) ($json['pesan'] ?? '') : '';

            throw new KlatenApiAuthException($pesan !== '' ? $pesan : 'Sesi API habis. Masuk lagi.');
        }

        return $this->muatan($respons);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function url(string $rute, array $query = []): string
    {
        $dasar = rtrim((string) config('services.klaten_api.url'), '/');

        return $dasar.'/index.php?'.http_build_query(['r' => $rute] + $query);
    }

    /**
     * @return array<string, mixed>
     */
    private function muatan(Response $respons): array
    {
        $json = $respons->json();

        if (! is_array($json) || ($json['sukses'] ?? false) !== true) {
            $pesan = is_array($json) ? (string) ($json['pesan'] ?? '') : '';

            throw new KlatenApiException($pesan !== '' ? $pesan : 'API menolak permintaan.');
        }

        return $json;
    }
}
