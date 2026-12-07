<?php

namespace App\Services;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class KlatenApiAuthException extends RuntimeException implements ShouldntReport
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $pesan = $this->getMessage() !== '' ? $this->getMessage() : 'Sesi API habis. Masuk lagi.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $pesan], 401);
        }

        return redirect()->route('login')->withErrors([
            'users' => $pesan,
        ]);
    }
}
