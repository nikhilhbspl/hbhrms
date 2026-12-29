<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\TenantSmtpSetting;
use App\Models\User;

class TenantSmtpSettingPolicy
{
    public function view(User $user, TenantSmtpSetting $setting): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('settings.smtp.view')
            && (int) $user->tenant_id === (int) $setting->tenant_id;
    }

    public function manage(User $user, TenantSmtpSetting $setting): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('settings.smtp.manage')
            && (int) $user->tenant_id === (int) $setting->tenant_id;
    }

    public function viewTenant(User $user, Tenant $tenant): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('settings.smtp.view')
            && (int) $user->tenant_id === (int) $tenant->id;
    }

    public function manageTenant(User $user, Tenant $tenant): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('settings.smtp.manage')
            && (int) $user->tenant_id === (int) $tenant->id;
    }
}
