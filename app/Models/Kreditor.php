<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kreditor extends Model
{
    protected $table = 'kreditor';

    protected $fillable = [
        'pengajuan_id',
        'pengajuan_divisi_id',
        'kategori',
        'tgl_invoice',
        'no_invoice_spk',
        'no_po',
        'tgl_jt',
        'supplier',
        'description',
        'pembelian',
    ];

    protected $casts = [
        'tgl_invoice' => 'date',
        'tgl_jt' => 'date',
        'pembelian' => 'decimal:2',
    ];

    public function pengajuan()
    {
        return $this->belongsTo(
            Pengajuan::class,
            'pengajuan_id'
        );
    }

    public function pengajuanDivisi()
    {
        return $this->belongsTo(
            PengajuanDivisi::class,
            'pengajuan_divisi_id'
        );
    }

    public function mutasi()
    {
        return $this->hasMany(
            KreditorMutasi::class,
            'kreditor_id'
        );
    }

    public function postedMutasi()
    {
        return $this->mutasi()
            ->where('status', 'posted');
    }

    public function getPembayaranAttribute()
    {
        return $this->postedMutasi()->sum('nominal');
    }

    public function getSaldoAttribute()
    {
        return bcsub(
            (string) $this->pembelian,
            (string) $this->pembayaran,
            2
        );
    }

    public function getStatusAttribute()
    {
        if (bccomp((string) $this->saldo, '0', 2) === 0) {
            return 'Lunas';
        }

        if ($this->saldo < 0) {
            return 'Overpaid';
        }

        if ($this->pembayaran > 0) {
            return 'Partial';
        }

        return 'Unpaid';
    }
}