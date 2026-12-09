<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KreditorMutasi extends Model
{
    protected $table = 'kreditor_mutasi';

    protected $fillable = [
        'kreditor_id',
        'pengajuan_id',
        'pengajuan_vendor_id',
        'finance_pengajuan_id',
        'finance_detail_id',
        'tanggal',
        'nominal',
        'keterangan',
        'status',
        'user_id',
        'void_by',
        'void_at',
        'void_reason',
        'source',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'nominal' => 'decimal:2',
        'void_at' => 'datetime',
    ];

    public function kreditor()
    {
        return $this->belongsTo(
            Kreditor::class,
            'kreditor_id'
        );
    }

    public function pengajuan()
    {
        return $this->belongsTo(
            Pengajuan::class,
            'pengajuan_id'
        );
    }

    public function vendorPayment()
    {
        return $this->belongsTo(
            PengajuanVendor::class,
            'pengajuan_vendor_id'
        );
    }

    public function financePengajuan()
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

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function voidBy()
    {
        return $this->belongsTo(
            User::class,
            'void_by'
        );
    }

    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeVoid($query)
    {
        return $query->where('status', 'void');
    }
}