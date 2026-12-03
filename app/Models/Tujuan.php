<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tujuan extends Model
{
    use HasFactory;

    protected $table = 'tbl_tujuan';

    protected $fillable = [
        'nama_tujuan',
        'keterangan',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function tarifTransportasi(): HasMany
    {
        return $this->hasMany(TransportasiTarif::class, 'tujuan_id');
    }
}
