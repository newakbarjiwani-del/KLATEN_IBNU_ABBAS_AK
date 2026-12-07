<?php

namespace App\Http\Controllers;

use App\Http\Controllers\TataUsaha\MasterSiswaController;
use App\TataUsaha\TataUsahaMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TataUsahaDashboardController extends Controller
{
    public function index(): View
    {
        return view('tata-usaha.home', [
            'account' => auth()->user(),
            'groups' => TataUsahaMenu::groups(),
            'current' => null,
        ]);
    }

    public function show(string $menu): View|RedirectResponse
    {
        $item = TataUsahaMenu::find($menu);
        abort_if($item === null, 404);

        if ($item['slug'] === 'master-siswa') {
            return app(MasterSiswaController::class)->index(request());
        }

        return view('tata-usaha.home', [
            'account' => auth()->user(),
            'groups' => TataUsahaMenu::groups(),
            'current' => $item,
        ]);
    }
}
