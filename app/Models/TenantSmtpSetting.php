<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantSmtpSetting extends Model
{
    use HasFactory;

    public const ENCRYPTION_TLS = 'tls';

    public const ENCRYPTION_SSL = 'ssl';

    public const ENCRYPTION_NONE = 'none';

    protected $fillable = [
        'tenant_id',
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'encryption',
        'from_address',
        'from_name',
        'is_active',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
        'created_by',
        'updated_by',
    ];

    protected $hidden = [
        'mail_password',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mail_port' => 'integer',
            'mail_password' => 'encrypted',
            'is_active' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function hasPassword(): bool
    {
        return is_string($this->getRawOriginal('mail_password')) && $this->getRawOriginal('mail_password') !== '';
    }

    /**
     * @return array<string, string>
     */
    public static function encryptionOptions(): array
    {
        return [
            self::ENCRYPTION_TLS => 'TLS (Recommended — Port 587)',
            self::ENCRYPTION_SSL => 'SSL (Implicit TLS — Port 465)',
            self::ENCRYPTION_NONE => 'None (Unencrypted — Port 25)',
        ];
    }
}
