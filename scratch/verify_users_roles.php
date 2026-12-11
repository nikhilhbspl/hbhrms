<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

foreach (User::with(['company', 'roles'])->get() as $u) {
    setPermissionsTeamId($u->company_id ?: 0);
    echo "User [ID: {$u->id}] '{$u->name}' ({$u->email}) | Company: ".($u->company?->name ?? 'None')." | Legacy Role: {$u->role} | Spatie Roles: ".$u->roles->pluck('name')->implode(', ')." | Can 'users.view': ".($u->can('users.view') ? 'YES' : 'NO').PHP_EOL;
}
