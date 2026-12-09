<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinanceSpkSource extends Model
{
    protected $table = 'finance_spk_sources';

    public $timestamps = false;

    protected $fillable = [
        'spk_id',
        'payment_id',
        'draft_id',
        'finance_pengajuan_id',
        'finance_detail_id',
    ];

    protected $casts = [
        'spk_id' => 'integer',
        'payment_id' => 'string',
        'draft_id' => 'integer',
        'finance_pengajuan_id' => 'integer',
        'finance_detail_id' => 'integer',
    ];

    public function spk()
    {
        return $this->belongsTo(
            Spk::class,
            'spk_id'
        );
    }

    public function draft()
    {
        return $this->belongsTo(
            PaymentRequestSaved::class,
            'draft_id'
        );
    }

    public function pengajuan()
    {
        return $this->belongsTo(
            Pengajuan::class,
            'finance_pengajuan_id'
        );
    }

    public function financeDetail()
    {
        return $this->belongsTo(
            PengajuanDetail::class,
            'finance_detail_id'
        );
    }
}
