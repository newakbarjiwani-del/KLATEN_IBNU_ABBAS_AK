<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAkademik extends Model
{
    protected $table = 'mst_thn_aka';

    protected $primaryKey = 'urut';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'thn_aka',
    ];

    public static function dikenal(string $nilai): string
    {
        $nilai = trim($nilai);

        if ($nilai === '' || mb_strlen($nilai) > 30) {
            return '';
        }

        return static::query()->where('thn_aka', $nilai)->exists() ? $nilai : '';
    }
}
