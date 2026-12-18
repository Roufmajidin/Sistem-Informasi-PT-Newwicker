<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpiQuestionnaireAnswer extends Model
{
    protected $table = 'kpi_questionnaire_answers';

    protected $fillable = [
        'user_id', 'target_user_id', 'periode', 'tanggal_isi',
        'questionnaire_id', 'point', 'nilai', 'category_snapshot', 'question_snapshot',
    ];

    protected $casts = [
        'user_id' => 'integer', 'target_user_id' => 'integer',
        'questionnaire_id' => 'integer', 'point' => 'integer', 'nilai' => 'integer',
        'periode' => 'date', 'tanggal_isi' => 'datetime',
    ];

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function target()
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function questionnaire()
    {
        return $this->belongsTo(KpiQuestionnaire::class, 'questionnaire_id');
    }

    public function question()
    {
        return $this->belongsTo(KpiQuestionnaireQuestion::class, 'point');
    }
}
