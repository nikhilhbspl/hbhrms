<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyStatusReportHistory extends Model
{
    use BelongsToCompany, HasFactory;

    protected $table = 'daily_status_report_history';

    protected $fillable = [
        'company_id',
        'tenant_id',
        'daily_status_report_id',
        'user_id',
        'action',
        'changes',
        'ip_address',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(DailyStatusReport::class, 'daily_status_report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
