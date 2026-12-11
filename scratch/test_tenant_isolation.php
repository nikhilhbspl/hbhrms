<?php

use App\Http\Controllers\EmployeeController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user4 = User::find(4);
Auth::login($user4);
setPermissionsTeamId((int) $user4->company_id);

$request = Request::create('/employees', 'GET');
$controller = $app->make(EmployeeController::class);
$response = $controller->index($request);

$viewData = $response->getData();
echo 'Total employees for User 4 (Company 4): '.$viewData['employees']->total().PHP_EOL;
echo 'Companies collection count for User 4: '.$viewData['companies']->count().PHP_EOL;
