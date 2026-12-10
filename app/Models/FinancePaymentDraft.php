<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancePaymentDraft extends Model
{
    protected $table = 'finance_payment_drafts';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_BUDGETING = 'budgeting';
    public const STATUS_READY = 'ready';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_CANCELLED = 'cancelled';

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
        'version' => 1,
        'total_original' => 0,
        'total_budget' => 0,
    ];

    protected $fillable = [
        'request_date', 'need_date', 'keterangan', 'data',
    ];

    protected $casts = [
        'data' => 'array',
        'history' => 'array',
        'request_date' => 'date',
        'need_date' => 'date',
        'submitted_at' => 'datetime',
        'total_original' => 'decimal:2',
        'total_budget' => 'decimal:2',
        'version' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_BUDGETING, self::STATUS_READY], true);
    }
}
