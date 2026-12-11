<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyStatusReport extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    protected $fillable = [
        'company_id',
        'employee_id',
        'reporting_manager_id',
        'report_date',
        'overall_summary',
        'blockers',
        'next_day_plan',
        'total_hours',
        'status',
        'submitted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'report_date' => 'date',
            'submitted_at' => 'datetime',
            'total_hours' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(DailyStatusReportTask::class, 'daily_status_report_id')->orderBy('sort_order')->orderBy('id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(DailyStatusReportHistory::class, 'daily_status_report_id')->latest();
    }

    /**
     * Check if the report is still in Draft state.
     */
    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * Check if the report is Submitted and permanently read-only.
     */
    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    /**
     * Recalculate total hours from associated tasks.
     */
    public function recalculateTotalHours(): float
    {
        $total = (float) $this->tasks()->sum('hours_spent');
        $this->update(['total_hours' => round($total, 2)]);

        return $total;
    }

    /**
     * Total task counts breakdown.
     */
    public function getCompletedTasksCountAttribute(): int
    {
        return $this->tasks->where('work_status', 'completed')->count();
    }

    public function getInProgressTasksCountAttribute(): int
    {
        return $this->tasks->where('work_status', 'in_progress')->count();
    }

    public function getBlockedTasksCountAttribute(): int
    {
        return $this->tasks->where('work_status', 'blocked')->count();
    }

    public function getTotalTasksCountAttribute(): int
    {
        return $this->tasks->count();
    }

    /**
     * Resolve blockers from report-level field or historical task-level blocker notes.
     */
    public function getResolvedBlockersAttribute(): ?string
    {
        if (! empty($this->blockers)) {
            return $this->blockers;
        }

        $taskBlockers = $this->tasks
            ->pluck('blocker_description')
            ->filter(fn ($text) => ! empty(trim((string) $text)))
            ->values();

        return $taskBlockers->isNotEmpty() ? $taskBlockers->implode("\n") : null;
    }
}
