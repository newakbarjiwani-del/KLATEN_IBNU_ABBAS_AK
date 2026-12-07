<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.klaten_api.url', 'http://api.test');
    }

    public function test_login_and_academic_year_page_use_the_api(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'r=masuk')) {
                return Http::response([
                    'sukses' => true,
                    'token' => 'token-uji',
                    'users' => 'admkes',
                    'nama' => 'Admin Kesantrian',
                    'unit' => 'SMP',
                    'akses' => [
                        ['id' => 1, 'kel' => 'admkes', 'nama' => 'Kesantrian'],
                    ],
                ]);
            }

            if (str_contains($request->url(), 'tahun-akademik')) {
                return Http::response([
                    'sukses' => true,
                    'data' => ['2025/2026 - GANJIL'],
                ]);
            }

            return Http::response(['sukses' => false, 'pesan' => 'Rute tidak dikenal.'], 404);
        });

        $this->post('/login', [
            'users' => 'admkes',
            'password' => 'rahasia',
        ])->assertRedirect(route('kesantrian.home'));

        $this->get('/kesantrian/tahun-akademik')
            ->assertOk()
            ->assertSee('2025/2026 - GANJIL');

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), 'r=masuk')
                && $request['users'] === 'admkes';
        });

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), 'tahun-akademik')
                && $request->hasHeader('Authorization', 'Bearer token-uji')
                && $request->hasHeader('X-Token', 'token-uji');
        });
    }

    public function test_missing_api_token_returns_the_user_to_login(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'r=masuk')) {
                return Http::response([
                    'sukses' => true,
                    'token' => 'token-uji',
                    'users' => 'admkes',
                    'nama' => 'Admin Kesantrian',
                    'unit' => 'SMP',
                    'akses' => [
                        ['id' => 1, 'kel' => 'admkes', 'nama' => 'Kesantrian'],
                    ],
                ]);
            }

            return Http::response([
                'sukses' => false,
                'pesan' => 'Token tidak ada. Masuk dulu lewat r=masuk.',
            ], 401);
        });

        $this->post('/login', [
            'users' => 'admkes',
            'password' => 'rahasia',
        ])->assertRedirect(route('kesantrian.home'));

        $this->get('/kesantrian/tahun-akademik')
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors([
                'users' => 'Token tidak ada. Masuk dulu lewat r=masuk.',
            ]);
    }

    public function test_rejected_api_login_shows_the_api_message(): void
    {
        Http::fake([
            'http://api.test/*' => Http::response([
                'sukses' => false,
                'pesan' => 'Username atau password salah.',
            ], 401),
        ]);

        $this->from('/login')
            ->post('/login', [
                'users' => 'admkes',
                'password' => 'salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('users');
    }
}
