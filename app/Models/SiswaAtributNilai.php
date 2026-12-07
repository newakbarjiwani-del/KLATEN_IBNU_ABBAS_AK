<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiswaAtributNilai extends Model
{
    use SoftDeletes;

    protected $table = 'siswa_atribut_nilai';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'CUSTID',
        'atribut_id',
        'nilai',
    ];

    /**
     * @return BelongsTo<SiswaAtribut, $this>
     */
    public function atribut(): BelongsTo
    {
        return $this->belongsTo(SiswaAtribut::class, 'atribut_id');
    }
}
