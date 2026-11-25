<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassOpeningRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'min_students',
        'max_students',
        'require_previous_period_completed',
        'require_previous_exam_completed',
        'rule_no_experience_placement',
        'rule_with_experience_placement',
        'is_active',
        'updated_by',
    ];

    protected $casts = [
        'min_students' => 'integer',
        'max_students' => 'integer',
        'require_previous_period_completed' => 'boolean',
        'require_previous_exam_completed' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

