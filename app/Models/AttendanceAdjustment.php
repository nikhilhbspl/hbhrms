<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAdjustment extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'attendance_record_id',
        'employee_id',
        'requested_by',
        'approved_by',
        'previous_check_in_at',
        'new_check_in_at',
        'previous_check_out_at',
        'new_check_out_at',
        'previous_status',
        'new_status',
        'reason',
        'remarks',
        'status',
        'actioned_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'previous_check_in_at' => 'datetime',
            'new_check_in_at' => 'datetime',
            'previous_check_out_at' => 'datetime',
            'new_check_out_at' => 'datetime',
            'actioned_at' => 'datetime',
        ];
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
