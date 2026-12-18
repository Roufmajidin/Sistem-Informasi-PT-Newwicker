<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KpiQuestionnaireQuestion extends Model
{
    protected $table = 'kpi_questionnaire_questions';

    protected $fillable = ['sort_order', 'question', 'weight'];

    protected $casts = ['sort_order' => 'integer', 'weight' => 'integer'];

    public function questionnaire(): BelongsTo
    {
        return $this->belongsTo(KpiQuestionnaire::class, 'questionnaire_id');
    }
}
