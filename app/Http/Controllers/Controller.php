<?php

namespace App\Http\Controllers;

use App\Services\KlatenApi;

abstract class Controller
{
    protected function apiKlaten(): ?KlatenApi
    {
        if (! KlatenApi::aktif()) {
            return null;
        }

        return app(KlatenApi::class);
    }
}
