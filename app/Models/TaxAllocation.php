<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxAllocation extends Model
{
    use HasFactory;

    public const STATUS_ALOKASI = 'ALOKASI';
    public const STATUS_SUDAH_BAYAR = 'SUDAH_BAYAR';
    public const STATUS_SUDAH_LAPOR = 'SUDAH_LAPOR';

    public const TYPE_PPH_TAHUNAN = 'PPH_TAHUNAN';
    public const TYPE_PPH_25 = 'PPH_25';
    public const TYPE_PPH_21 = 'PPH_21';
    public const TYPE_PPH_22 = 'PPH_22';
    public const TYPE_PPN = 'PPN';
    public const TYPE_PBB_P2 = 'PBB_P2';
    public const TYPE_PKB = 'PKB';

    public const TYPES = [
        self::TYPE_PPH_TAHUNAN => [
            'label' => 'PPh Tahunan',
            'tarif' => 'OP 5%-35% / Badan 22%',
            'jadwal' => 'SPT 31 Mar (OP) / 30 Apr (Badan)',
        ],
        self::TYPE_PPH_25 => [
            'label' => 'PPh Pasal 25 (Angsuran Bulanan)',
            'tarif' => 'Angsuran bulanan',
            'jadwal' => 'Batas setor tgl 15 bulan berikutnya',
        ],
        self::TYPE_PPH_21 => [
            'label' => 'PPh Pasal 21 (Karyawan & Supir)',
            'tarif' => 'Sesuai tarif karyawan/supir',
            'jadwal' => 'SPT Masa tgl 20 bulan berikutnya',
        ],
        self::TYPE_PPH_22 => [
            'label' => 'PPh Pasal 22 (Proyek Instansi/BUMN)',
            'tarif' => '1,5%',
            'jadwal' => 'Simpan Bukti Potong',
        ],
        self::TYPE_PPN => [
            'label' => 'PPN',
            'tarif' => '11% (jika PKP)',
            'jadwal' => 'SPT Masa tgl 20',
        ],
        self::TYPE_PBB_P2 => [
            'label' => 'PBB-P2 (Pajak Bumi & Bangunan)',
            'tarif' => 'Tahunan',
            'jadwal' => 'Tahunan (sesuai SPPT daerah)',
        ],
        self::TYPE_PKB => [
            'label' => 'PKB (Pajak Kendaraan Bermotor Armada)',
            'tarif' => 'Tahunan / 5 tahunan',
            'jadwal' => 'Tahunan / 5 tahunan',
        ],
    ];

    protected $table = 'tbl_alokasi_pajak';

    protected $fillable = [
        'periode',
        'jenis_pajak',
        'dasar_pengenaan',
        'nominal_alokasi',
        'nominal_terbayar',
        'batas_lapor_bayar',
        'status',
        'no_bukti_potong',
        'catatan',
        'cash_flow_id',
    ];

    protected $casts = [
        'dasar_pengenaan' => 'float',
        'nominal_alokasi' => 'float',
        'nominal_terbayar' => 'float',
        'batas_lapor_bayar' => 'date',
    ];

    public function cashFlow(): BelongsTo
    {
        return $this->belongsTo(CashFlow::class, 'cash_flow_id');
    }

    public static function typeOptions(): array
    {
        $options = [];
        foreach (self::TYPES as $key => $meta) {
            $options[$key] = $meta['label'];
        }
        return $options;
    }
}
