<?php

use App\Models\Role;
use Illuminate\Contracts\Console\Kernel;
use Spatie\Permission\Models\Permission;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

echo 'Permissions count: '.Permission::count().PHP_EOL;
echo 'Roles count: '.Role::count().PHP_EOL;
foreach (Role::with('company')->get() as $role) {
    echo " - Role [ID: {$role->id}] '{$role->name}' | Company: ".($role->company?->name ?? 'Global/SuperAdmin').' | Perms: '.$role->permissions()->count().PHP_EOL;
}
