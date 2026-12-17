<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceMobil extends Model
{
    use HasFactory;

    protected $table = 'tbl_maintenance_mobil';

    protected $fillable = [
        'tanggal',
        'transportasi_id',
        'jenis_maintenance',
        'nominal',
        'keterangan',
        'cash_flow_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'float',
    ];

    public function transportasi(): BelongsTo
    {
        return $this->belongsTo(Transportasi::class, 'transportasi_id');
    }

    public function cashFlow(): BelongsTo
    {
        return $this->belongsTo(CashFlow::class, 'cash_flow_id');
    }
}
