<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CashFlow extends Model
{
    use HasFactory;

    public const TYPE_TOKO = 'toko';

    public const TYPE_MOBIL = 'mobil';

    public const TYPE_BIAYA = 'biaya_lainnya';

    public const TYPE_PAJAK = 'pajak';

    protected $table = 'tbl_cash_flow';

    protected $fillable = [
        'tanggal',
        'tipe',
        'keterangan',
        'nominal',
        'sumber',
        'detail',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'float',
        'detail' => 'array',
    ];

    public function scopeToko($query)
    {
        return $query->where('tipe', self::TYPE_TOKO);
    }

    public function scopeMobil($query)
    {
        return $query->where('tipe', self::TYPE_MOBIL);
    }

    public function scopeBiaya($query)
    {
        return $query->where('tipe', self::TYPE_BIAYA);
    }

    public function scopePajak($query)
    {
        return $query->where('tipe', self::TYPE_PAJAK);
    }
}
