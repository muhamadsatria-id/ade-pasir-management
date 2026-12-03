<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transportasi extends Model
{
    use HasFactory;

    protected $table = 'tbl_transportasi';

    protected $fillable = [
        'merek',
        'nopol',
        'uang_solar',
        'uang_jalan',
    ];

    protected $casts = [
        'uang_solar' => 'float',
        'uang_jalan' => 'float',
    ];

    public function tarifTujuan(): HasMany
    {
        return $this->hasMany(TransportasiTarif::class, 'transportasi_id');
    }

    public function operasional(): HasMany
    {
        return $this->hasMany(OperasionalMobil::class, 'transportasi_id');
    }
}
