<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStatusReportTask extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_BLOCKED = 'blocked';

    protected $fillable = [
        'company_id',
        'tenant_id',
        'daily_status_report_id',
        'task_title',
        'task_description',
        'project_name',
        'work_status',
        'start_time',
        'end_time',
        'hours_spent',
        'blocker_description',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hours_spent' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(DailyStatusReport::class, 'daily_status_report_id');
    }
}
