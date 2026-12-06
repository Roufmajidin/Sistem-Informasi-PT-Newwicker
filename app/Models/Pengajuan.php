<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengajuan extends Model
{
    protected $fillable = [
        'type_pengajuan',
        'estimate_payment_date',
        'actual_payment_date',
        'file',
        'user_id',
        'status',
        'keterangan',
        'approved_date',
        'remark',
        'divisi_id',
        'no_spk',
        'urgent',
        'is_draft',
        'need_date',
        'vendor_name',
        'bank_account',
        'account_name',
        'request_date',

    ];
    public function divisi()
    {
        return $this->belongsTo(Divisi::class);
    }
    public function meta()
    {
        return $this->hasOne(PengajuanMeta::class);
    }

    public function details()
    {
        return $this->hasMany(PengajuanDetail::class);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approvals()
    {
        return $this->hasMany(PengajuanApprovalStep::class);
    }
    public function approvalSteps()
    {
        return $this->hasMany(PengajuanApprovalStep::class)
            ->orderBy('step_order');
    }
    public function files()
    {
        return $this->hasMany(PengajuanFile::class, 'pengajuan_id');
    }
    public function divisiItems()
    {
        return $this->hasMany(
            PengajuanDivisi::class,
            'pengajuan_id'
        );
    }
    public function vendorPayments()
    {
        return $this->hasMany(PengajuanVendor::class, 'pengajuan_id');
    }

    public function postedVendorPayments()
    {
        return $this->vendorPayments()->where('status', 'posted');
    }
    public function kreditors()
{
    return $this->hasMany(
        Kreditor::class,
        'pengajuan_id'
    );
}

public function kreditorMutasi()
{
    return $this->hasMany(
        KreditorMutasi::class,
        'pengajuan_id'
    );
}
}
