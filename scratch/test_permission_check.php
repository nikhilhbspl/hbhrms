<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Test User 2 (Saurabh Verma, company_id 1, Tenant Admin)
$user2 = User::find(2);
setPermissionsTeamId($user2->company_id);
echo "User 2: {$user2->name}\n";
echo 'Roles: '.$user2->roles()->pluck('name')->implode(', ')."\n";
echo "Can 'users.view': ".($user2->can('users.view') ? 'YES' : 'NO')."\n";
echo "Can 'roles.view': ".($user2->can('roles.view') ? 'YES' : 'NO')."\n";
echo "Can 'departments.view': ".($user2->can('departments.view') ? 'YES' : 'NO')."\n";

// Test User 3 (Jaya Jaiswal, company_id 1, HR Manager)
$user3 = User::find(3);
setPermissionsTeamId($user3->company_id);
echo "\nUser 3: {$user3->name}\n";
echo 'Roles: '.$user3->roles()->pluck('name')->implode(', ')."\n";
echo "Can 'onboarding.view': ".($user3->can('onboarding.view') ? 'YES' : 'NO')."\n";
echo "Can 'users.view': ".($user3->can('users.view') ? 'YES' : 'NO')."\n";

// Test User 1 (Keshav Anand, Super Admin)
$user1 = User::find(1);
setPermissionsTeamId(0);
echo "\nUser 1: {$user1->name}\n";
echo 'Roles: '.$user1->roles()->pluck('name')->implode(', ')."\n";
echo "Can 'users.view': ".($user1->can('users.view') ? 'YES' : 'NO')."\n";
