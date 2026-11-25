<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassOpeningEvaluation extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_group_id',
        'evaluated_by',
        'waiting_count',
        'min_quota',
        'max_quota',
        'is_quota_eligible',
        'is_period_completed',
        'is_exam_completed',
        'result',
        'status',
        'notes',
        'evaluated_at',
    ];

    protected $casts = [
        'waiting_count' => 'integer',
        'min_quota' => 'integer',
        'max_quota' => 'integer',
        'is_quota_eligible' => 'boolean',
        'is_period_completed' => 'boolean',
        'is_exam_completed' => 'boolean',
        'evaluated_at' => 'datetime',
    ];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function evaluatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }
}

