<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class PortalUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        $tersimpan = session('portal_account');

        if (is_array($tersimpan) && (string) ($tersimpan['users'] ?? '') === (string) $identifier) {
            $akun = $this->createModel()->newInstance([], true);
            $akun->forceFill([
                'users' => $tersimpan['users'],
                'ket' => $tersimpan['ket'] ?? '',
                'kel' => $tersimpan['kel'] ?? '',
                'unit' => $tersimpan['unit'] ?? '',
                'akses' => $tersimpan['akses'] ?? '',
            ]);

            return $akun;
        }

        return parent::retrieveById($identifier);
    }
}
