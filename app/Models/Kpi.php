<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kpi extends Model
{
    protected $table = 'kpis';

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'weight',
        'period_type',
        'start_date',
        'end_date',
        'sort_order',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function items()
    {
        return $this->hasMany(KpiItem::class)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function activeItems()
    {
        return $this->items()
            ->where('is_active', true);
    }

    public function results()
    {
        return $this->hasManyThrough(
            KpiResult::class,
            KpiItem::class,
            'kpi_id',
            'kpi_item_id',
            'id',
            'id'
        );
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}