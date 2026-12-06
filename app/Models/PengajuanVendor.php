<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanVendor extends Model
{
    protected $table = 'pengajuan_vendor';

    protected $fillable = [
        'pengajuan_id',
        'user_id',
        'payment_date',
        'amount',
        'payment_type',
        'payment_method',
        'reference_no',
        'proof_file',
        'note',
        'status',
        'void_by',
        'void_at',
        'void_reason',

        // Relasi Finance
        'finance_pengajuan_id',
        'finance_detail_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'void_at' => 'datetime',
        'finance_pengajuan_id' => 'integer',
        'finance_detail_id' => 'integer',
    ];

    public function pengajuan()
    {
        return $this->belongsTo(
            Pengajuan::class,
            'pengajuan_id'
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

    /*
    |--------------------------------------------------------------------------
    | FINANCE RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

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

    public function scopeAvailableForFinance($query)
    {
        return $query
            ->where('status', 'posted')
            ->whereNull('finance_pengajuan_id')
            ->whereNull('finance_detail_id');
    }

    public function scopeLinkedToFinance($query)
    {
        return $query->whereNotNull(
            'finance_pengajuan_id'
        );
    }

    public function scopeHold($query)
    {
        return $query->where('status', 'hold');
    }

    public function isLinkedToFinance(): bool
    {
        return $this->finance_pengajuan_id !== null
            || $this->finance_detail_id !== null;
    }
    public function kreditorMutasi()
{
    return $this->hasMany(
        KreditorMutasi::class,
        'pengajuan_vendor_id'
    );
}
}