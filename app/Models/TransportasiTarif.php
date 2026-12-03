<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransportasiTarif extends Model
{
    use HasFactory;

    protected $table = 'tbl_transportasi_tarif';

    protected $fillable = [
        'transportasi_id',
        'tujuan_id',
        'uang_solar',
        'uang_jalan',
        'catatan',
    ];

    protected $casts = [
        'uang_solar' => 'float',
        'uang_jalan' => 'float',
    ];

    public function transportasi(): BelongsTo
    {
        return $this->belongsTo(Transportasi::class, 'transportasi_id');
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Tujuan::class, 'tujuan_id');
    }
}
