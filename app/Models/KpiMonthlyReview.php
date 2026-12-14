<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiMonthlyReview extends Model
{
    protected $table = 'kpi_monthly_reviews';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = [
        'user_id',
        'period_start',
        'period_end',
        'data',
        'updated_at',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'period_start' => 'date:Y-m-d',
        'period_end' => 'date:Y-m-d',
        'data' => 'array',
        'updated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeForPeriod(
        $query,
        $userId,
        $startDate,
        $endDate
    ) {
        return $query
            ->where('user_id', $userId)
            ->where('period_start', $startDate)
            ->where('period_end', $endDate);
    }
}