<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackingEntry extends Model
{
    protected $table = 'packing_entries';

    protected $fillable = [
        'batch_id',
        'po_id',
        'detail_po_id',
        'po_code',
        'article_code',
        'item_name',
        'worker_id',
        'worker_name',
        'sub_id',
        'sub_name',
        'qty',
        'notes',
        'added_by',
    ];

    protected $casts = [
        'po_id' => 'integer',
        'detail_po_id' => 'integer',
        'worker_id' => 'integer',
        'sub_id' => 'integer',
        'qty' => 'integer',
        'added_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELATIONSHIPS
    |--------------------------------------------------------------------------
    */

    public function po()
    {
        return $this->belongsTo(Po::class, 'po_id');
    }

    public function detailPo()
    {
        return $this->belongsTo(
            DetailPo::class,
            'detail_po_id'
        );
    }

    public function worker()
    {
        return $this->belongsTo(
            PekerjaActive::class,
            'worker_id'
        );
    }

    public function sub()
    {
        return $this->belongsTo(
            SubUpahActive::class,
            'sub_id'
        );
    }

    public function addedBy()
    {
        return $this->belongsTo(
            User::class,
            'added_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | QUERY SCOPES
    |--------------------------------------------------------------------------
    */

    public function scopeByPo($query, $poId)
    {
        return $query->where('po_id', $poId);
    }

    public function scopeByItem($query, $detailPoId)
    {
        return $query->where(
            'detail_po_id',
            $detailPoId
        );
    }

    public function scopeByWorker($query, $workerId)
    {
        return $query->where('worker_id', $workerId);
    }

    public function scopeBySub($query, $subId)
    {
        return $query->where('sub_id', $subId);
    }

    public function scopeByBatch($query, $batchId)
    {
        return $query->where('batch_id', $batchId);
    }

    public function scopeToday($query)
    {
        return $query
            ->where('created_at', '>=', now()->startOfDay())
            ->where('created_at', '<', now()->addDay()->startOfDay());
    }

    public function scopePeriod($query, $start, $end)
    {
        return $query
            ->where(
                'created_at',
                '>=',
                \Carbon\Carbon::parse($start)->startOfDay()
            )
            ->where(
                'created_at',
                '<',
                \Carbon\Carbon::parse($end)->addDay()->startOfDay()
            );
    }
}
