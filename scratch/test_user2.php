<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user2 = User::find(2);
echo 'User 2: '.$user2->name.' | '.$user2->email.' | role: '.$user2->role.' | company_id: '.$user2->company_id.PHP_EOL;
echo 'User 2 isSuperAdmin: '.($user2->isSuperAdmin() ? 'true' : 'false').PHP_EOL;
echo 'User 2 isCompanyAdmin: '.($user2->isCompanyAdmin() ? 'true' : 'false').PHP_EOL;
echo 'User 2 roles: '.$user2->roles->pluck('name')->implode(', ').PHP_EOL;
echo 'User 2 can employees.view: '.($user2->can('employees.view') ? 'true' : 'false').PHP_EOL;

$company1 = Company::find(1);
echo 'Company 1: '.$company1->name.' | slug: '.$company1->slug.PHP_EOL;

$company2 = Company::find(2);
echo 'Company 2: '.$company2->name.' | slug: '.$company2->slug.PHP_EOL;

$company3 = Company::find(3);
echo 'Company 3: '.$company3->name.' | slug: '.$company3->slug.PHP_EOL;
