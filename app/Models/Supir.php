<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supir extends Model
{
    use HasFactory;

    protected $table = 'tbl_supir';

    protected $fillable = [
        'nama',
        'alamat',
        'nomor_handphone',
    ];

    public function operasional(): HasMany
    {
        return $this->hasMany(OperasionalMobil::class, 'supir_id');
    }
}
