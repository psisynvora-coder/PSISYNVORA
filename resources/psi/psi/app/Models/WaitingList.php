<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaitingList extends Model
{
    use HasFactory;

    protected $fillable = [
        'candidate_student_id',
        'level_id',
        'schedule_slot_id',
        'queue_number',
        'status',
        'notes',
    ];

    protected $casts = [
        'queue_number' => 'integer',
    ];

    public function candidateStudent(): BelongsTo
    {
        return $this->belongsTo(CandidateStudent::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function scheduleSlot(): BelongsTo
    {
        return $this->belongsTo(ScheduleSlot::class);
    }

    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', 'menunggu');
    }

    /**
     * Get real-time rank/position in queue for the same level & schedule.
     */
    public function getPositionInQueueAttribute(): int
    {
        return self::query()
            ->where('level_id', $this->level_id)
            ->where('status', 'menunggu')
            ->where('id', '<=', $this->id)
            ->count();
    }

    /**
     * Get total waiting candidates in the same queue.
     */
    public function getTotalInQueueAttribute(): int
    {
        return self::query()
            ->where('level_id', $this->level_id)
            ->where('status', 'menunggu')
            ->count();
    }
}
