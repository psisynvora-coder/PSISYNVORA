<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SawCalculation extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_code',
        'class_group_id',
        'processed_by',
        'total_candidates',
        'status',
        'notes',
    ];

    protected $casts = [
        'total_candidates' => 'integer',
    ];

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(SawScore::class)->orderBy('rank');
    }
}

