<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CandidateStudent extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'registration_number',
        'name',
        'whatsapp',
        'education_level',
        'has_course_experience',
        'preferred_schedule_id',
        'target_level_id',
        'placement_test_status',
        'placement_test_date',
        'placement_test_info',
        'placement_test_score',
        'placement_test_notes',
        'assessed_by',
        'assessed_at',
        'confirmation_status',
        'confirmed_at',
        'registered_at',
        'status',
        'notes',
    ];

    protected $casts = [
        'has_course_experience' => 'boolean',
        'placement_test_score' => 'decimal:2',
        'placement_test_date' => 'datetime',
        'registered_at' => 'datetime',
        'assessed_at' => 'datetime',
        'confirmed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assessedByOwner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function preferredSchedule(): BelongsTo
    {
        return $this->belongsTo(ScheduleSlot::class, 'preferred_schedule_id');
    }

    public function targetLevel(): BelongsTo
    {
        return $this->belongsTo(Level::class, 'target_level_id');
    }

    public function waitingList(): HasOne
    {
        return $this->hasOne(WaitingList::class);
    }

    public function placement(): HasOne
    {
        return $this->hasOne(StudentPlacement::class);
    }

    public function sawScores(): HasMany
    {
        return $this->hasMany(SawScore::class);
    }

    /**
     * Calculate waiting days since registered_at.
     */
    public function getWaitingDaysAttribute(): int
    {
        if (!$this->registered_at) {
            return 0;
        }
        return (int) $this->registered_at->diffInDays(now());
    }

    public function getIsMalamAttribute(): bool
    {
        if ($this->preferred_schedule_id && in_array((int) $this->preferred_schedule_id, [3, 6], true)) {
            return true;
        }
        $label = strtolower($this->preferredSchedule?->label ?? '');
        return str_contains($label, 'malam') || str_contains($label, '19.');
    }

    public function getIsSoreAttribute(): bool
    {
        return !$this->is_malam;
    }
}

