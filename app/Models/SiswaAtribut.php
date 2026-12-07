<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiswaAtribut extends Model
{
    use SoftDeletes;

    protected $table = 'siswa_atribut';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'jenis',
        'urut',
    ];

    public function berupaBerkas(): bool
    {
        return in_array($this->jenis, ['file', 'foto'], true);
    }

    public static function berkasGambar(string $path): bool
    {
        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    /**
     * @return HasMany<SiswaAtributNilai, $this>
     */
    public function nilai(): HasMany
    {
        return $this->hasMany(SiswaAtributNilai::class, 'atribut_id');
    }
}
