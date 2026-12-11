<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiItem extends Model
{
    protected $table = 'kpi_items';

    protected $fillable = [
        'kpi_id',
        'name',
        'description',
        'required_evidence',
        'measurement_type',
        'data_source',
        'calculation_config',
        'target',
        'weight',
        'is_evidence_required',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'calculation_config' => 'array',
        'target' => 'decimal:2',
        'weight' => 'decimal:2',
        'is_evidence_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function kpi()
    {
        return $this->belongsTo(Kpi::class);
    }

    public function results()
    {
        return $this->hasMany(KpiResult::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeAutomatic($query)
    {
        return $query->where(
            'measurement_type',
            'automatic'
        );
    }

    public function scopeManual($query)
    {
        return $query->where(
            'measurement_type',
            'manual'
        );
    }
}