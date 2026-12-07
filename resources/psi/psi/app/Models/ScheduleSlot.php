<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScheduleSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'days_code',
        'days',
        'time_start',
        'time_end',
        'label',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function candidateStudents(): HasMany
    {
        return $this->hasMany(CandidateStudent::class, 'preferred_schedule_id');
    }

    public function waitingLists(): HasMany
    {
        return $this->hasMany(WaitingList::class);
    }
}
