<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $highbrowTenantId = Schema::hasTable('tenants')
            ? DB::table('tenants')->where('slug', 'highbrow-technologies')->value('id')
            : null;

        $query = DB::table('users')
            ->where('email', 'admin@highbrowhr.com');

        if ($highbrowTenantId) {
            $query->where('tenant_id', $highbrowTenantId);
        }

        $query->update([
            'name' => 'Anand K',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Forward-only data update; do not revert tenant admin name automatically.
    }
};
