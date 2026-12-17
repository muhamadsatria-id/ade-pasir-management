<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class OperasionalMobil extends Model
{
    use HasFactory;

    protected $table = 'tbl_operasional_mobil';

    protected $fillable = [
        'kode_trip',
        'tanggal',
        'transportasi_id',
        'supir_id',
        'tujuan_id',
        'uang_solar',
        'uang_jalan',
        'biaya_tambahan',
        'total_biaya',
        'no_referensi',
        'catatan',
        'cash_flow_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'uang_solar' => 'float',
        'uang_jalan' => 'float',
        'biaya_tambahan' => 'float',
        'total_biaya' => 'float',
    ];

    public function transportasi(): BelongsTo
    {
        return $this->belongsTo(Transportasi::class, 'transportasi_id');
    }

    public function supir(): BelongsTo
    {
        return $this->belongsTo(Supir::class, 'supir_id');
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Tujuan::class, 'tujuan_id');
    }

    public function cashFlow(): BelongsTo
    {
        return $this->belongsTo(CashFlow::class, 'cash_flow_id');
    }

    public function suratJalans(): BelongsToMany
    {
        return $this->belongsToMany(DeliveryOrder::class, 'tbl_operasional_mobil_surat_jalan', 'operasional_mobil_id', 'surat_jalan_id')
            ->withTimestamps();
    }
}
