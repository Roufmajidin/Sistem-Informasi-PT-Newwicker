<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KpiQuestionnaire extends Model
{
    protected $table = 'kpi_questionnaires';

    public const TARGET_ROLES = ['director' => 'Director'];
    public const EVALUATOR_ROLES = [
        'head_of_production' => 'Head of Production',
        'sample_designer' => 'Sample Designer',
    ];

    protected $fillable = [
        'target_role', 'evaluator_role', 'point_name', 'required_evidence',
        'kpi_item_id', 'is_active', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'kpi_item_id' => 'integer',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(KpiQuestionnaireQuestion::class, 'questionnaire_id')
            ->orderBy('sort_order');
    }

    public function kpiItem(): BelongsTo
    {
        return $this->belongsTo(KpiItem::class, 'kpi_item_id');
    }
}
