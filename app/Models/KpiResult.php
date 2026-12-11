<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiResult extends Model
{
    protected $table = 'kpi_results';

    protected $fillable = [
        'kpi_item_id',
        'user_id',
        'period_start',
        'period_end',
        'target',
        'total_qty',
        'actual_qty',
        'percentage',
        'kpi_weight',
        'item_weight',
        'measurement_type',
        'evidence',
        'source_snapshot',
        'item_snapshot',
        'remarks',
        'major_issue',
        'rating_override',
        'status',
        'evaluated_by',
        'approved_by',
        'approved_at',
        'last_synced_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'target' => 'decimal:2',
        'total_qty' => 'decimal:2',
        'actual_qty' => 'decimal:2',
        'percentage' => 'decimal:2',
        'kpi_weight' => 'decimal:2',
        'item_weight' => 'decimal:2',
        'evidence' => 'array',
        'source_snapshot' => 'array',
        'item_snapshot' => 'array',
        'major_issue' => 'array',
        'approved_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function item()
    {
        return $this->belongsTo(
            KpiItem::class,
            'kpi_item_id'
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function evaluator()
    {
        return $this->belongsTo(
            User::class,
            'evaluated_by'
        );
    }

    public function approver()
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }
}