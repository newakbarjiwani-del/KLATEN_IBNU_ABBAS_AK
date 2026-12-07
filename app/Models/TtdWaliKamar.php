<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TtdWaliKamar extends Model
{
    use SoftDeletes;

    protected $table = 'ttd_wali_kamar';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'berkas',
    ];

    public static function kunci(string $nama): string
    {
        $nama = mb_strtolower(trim($nama));

        return preg_replace('/[^a-z0-9]+/u', '', $nama) ?? '';
    }
}
