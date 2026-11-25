<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'level_id',
        'schedule_slot_id',
        'name',
        'code',
        'min_capacity',
        'max_capacity',
        'period_status',
        'exam_status',
        'status',
        'start_date',
        'room',
        'instructor_name',
        'is_active',
    ];

    protected $casts = [
        'min_capacity' => 'integer',
        'max_capacity' => 'integer',
        'is_active' => 'boolean',
        'start_date' => 'date',
    ];

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function scheduleSlot(): BelongsTo
    {
        return $this->belongsTo(ScheduleSlot::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(StudentPlacement::class);
    }

    public function sawCalculations(): HasMany
    {
        return $this->hasMany(SawCalculation::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(ClassOpeningEvaluation::class);
    }

    /**
     * Get current confirmed / enrolled students count.
     */
    public function getEnrolledCountAttribute(): int
    {
        return $this->placements()
            ->whereIn('confirmation_status', ['bersedia', 'menunggu'])
            ->count();
    }

    /**
     * Get remaining slots available.
     */
    public function getRemainingSlotsAttribute(): int
    {
        $left = $this->max_capacity - $this->enrolled_count;
        return max(0, $left);
    }

    /**
     * Get waiting list count targeting this class's level and schedule.
     */
    public function getWaitingListCountAttribute(): int
    {
        return WaitingList::query()
            ->where('level_id', $this->level_id)
            ->where('status', 'menunggu')
            ->when($this->schedule_slot_id, function ($query) {
                $query->where('schedule_slot_id', $this->schedule_slot_id);
            })
            ->whereDoesntHave('candidateStudent.placement')
            ->whereHas('candidateStudent', function ($q) {
                $q->where('status', '!=', 'ditempatkan');
            })
            ->count();
    }

    /**
     * Tentukan apakah kelompok kelas ini memiliki jadwal Malam
     */
    public function getIsMalamAttribute(): bool
    {
        if (str_contains(strtolower($this->name), 'malam')) {
            return true;
        }
        if ($this->scheduleSlot && (float) str_replace(['.', ':'], '.', $this->scheduleSlot->time_start) >= 18.0) {
            return true;
        }
        return in_array($this->schedule_slot_id, [3, 6]);
    }

    /**
     * Tentukan apakah kelompok kelas ini memiliki jadwal Sore
     */
    public function getIsSoreAttribute(): bool
    {
        return !$this->is_malam;
    }

    /**
     * Label nama resmi untuk dropdown Proses SAW:
     * - Children Level 1 (Sore)
     * - Children Level 1 (Malam)
     * - Elementary Level 1 (Sore)
     * - Elementary Level 1 (Malam)
     */
    public function getSawDisplayNameAttribute(): string
    {
        $levelName = $this->level?->name ?? 'Level';
        $shift = $this->is_malam ? 'Malam' : 'Sore';
        return "{$levelName} ({$shift})";
    }

    /**
     * Sesuai SRS:
     * - Admin menetapkan tanggal mulai kelas ketika kelas dibuka.
     * - Jika kelas sudah berjalan selama 2 bulan, status kelas menjadi Ditutup.
     * - Kelas yang sudah Ditutup tidak boleh menerima penempatan siswa baru meskipun masih memiliki slot.
     */
    public function getIsOpenAttribute(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Jika tanggal mulai ada dan telah berjalan selama 2 bulan atau lebih
        if ($this->start_date && Carbon::parse($this->start_date)->addMonths(2)->isPast()) {
            return false;
        }

        // Jika status secara eksplisit ditutup atau selesai
        if (in_array(strtolower((string) $this->status), ['ditutup', 'selesai'])) {
            return false;
        }

        return true;
    }

    /**
     * Label status kelas: Dibuka atau Ditutup
     */
    public function getClassStatusLabelAttribute(): string
    {
        return $this->is_open ? 'Dibuka' : 'Ditutup';
    }

    /**
     * Alasan jika kelompok kelas berstatus Ditutup atau tidak dapat menerima penempatan siswa baru
     */
    public function getClosedReasonAttribute(): ?string
    {
        if (!$this->is_active) {
            return 'Kelompok kelas berstatus nonaktif.';
        }

        if ($this->start_date && Carbon::parse($this->start_date)->addMonths(2)->isPast()) {
            $startDateFormatted = Carbon::parse($this->start_date)->format('d/m/Y');
            return "Kelas telah berjalan selama 2 bulan (mulai {$startDateFormatted}). Sesuai aturan SRS, kelas yang sudah berjalan 2 bulan berstatus Ditutup dan tidak boleh menerima penempatan siswa baru.";
        }

        if (in_array(strtolower((string) $this->status), ['ditutup', 'selesai'])) {
            return 'Kelompok kelas berstatus Ditutup.';
        }

        if ($this->remaining_slots <= 0) {
            return 'Kapasitas kelompok kelas sudah penuh (13 siswa).';
        }

        return null;
    }

    /**
     * Evaluate rule-based opening criteria.
     * Criteria:
     * 1. Waiting count is between 5 and 13
     * 2. Previous period is completed ('selesai')
     * 3. Previous exam is conducted ('terlaksana')
     */
    public function evaluateOpeningRule(int $min = 5, int $max = 13): array
    {
        $waitingCount = $this->waiting_list_count;
        $isQuotaEligible = ($waitingCount >= $min && $waitingCount <= $max);
        $isPeriodEligible = ($this->period_status === 'selesai');
        $isExamEligible = ($this->exam_status === 'terlaksana');

        $isEligible = ($isQuotaEligible && $isPeriodEligible && $isExamEligible);

        return [
            'waiting_count' => $waitingCount,
            'min_quota' => $min,
            'max_quota' => $max,
            'is_quota_eligible' => $isQuotaEligible,
            'is_period_eligible' => $isPeriodEligible,
            'is_exam_eligible' => $isExamEligible,
            'is_eligible' => $isEligible,
            'result' => $isEligible ? 'layak' : 'belum_layak',
        ];
    }
}

