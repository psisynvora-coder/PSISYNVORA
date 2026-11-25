<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SawScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'saw_calculation_id',
        'candidate_student_id',
        'c1_raw',
        'c2_raw',
        'c3_raw',
        'c1_normalized',
        'c2_normalized',
        'c3_normalized',
        'final_score',
        'rank',
    ];

    protected $casts = [
        'c1_raw' => 'decimal:2',
        'c2_raw' => 'decimal:2',
        'c3_raw' => 'decimal:2',
        'c1_normalized' => 'decimal:4',
        'c2_normalized' => 'decimal:4',
        'c3_normalized' => 'decimal:4',
        'final_score' => 'decimal:4',
        'rank' => 'integer',
    ];

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(SawCalculation::class, 'saw_calculation_id');
    }

    public function candidateStudent(): BelongsTo
    {
        return $this->belongsTo(CandidateStudent::class);
    }

    public function placement(): HasOne
    {
        return $this->hasOne(StudentPlacement::class);
    }
}
