<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanVendor extends Model
{
    protected $table = 'pengajuan_vendor';

    protected $fillable = [
        'pengajuan_id', 'user_id', 'payment_date', 'amount',
        'payment_type', 'payment_method', 'reference_no', 'proof_file',
        'note', 'status', 'void_by', 'void_at', 'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'void_at' => 'datetime',
    ];

    public function pengajuan()
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function voidBy()
    {
        return $this->belongsTo(User::class, 'void_by');
    }

    public function scopePosted($query)
    {
        return $query->where('status', 'posted');
    }
}
