<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPlacement extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_student_id',
        'class_group_id',
        'saw_score_id',
        'placed_by',
        'placement_date',
        'confirmation_status',
        'confirmed_at',
        'notes',
    ];

    protected $casts = [
        'placement_date' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function candidateStudent(): BelongsTo
    {
        return $this->belongsTo(CandidateStudent::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function sawScore(): BelongsTo
    {
        return $this->belongsTo(SawScore::class);
    }

    public function placedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'placed_by');
    }
}
