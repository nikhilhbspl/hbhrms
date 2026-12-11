<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

setPermissionsTeamId(1);
$user2 = User::find(2);
echo 'User 2 can employees.view with team 1: '.($user2->can('employees.view') ? 'YES' : 'NO').PHP_EOL;
echo 'User 2 roles: '.$user2->roles->pluck('name')->implode(', ').PHP_EOL;
