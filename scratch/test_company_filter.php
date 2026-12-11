<?php

use App\Http\Controllers\EmployeeController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::find(2);
Auth::login($user);
setPermissionsTeamId((int) $user->company_id);

$request = Request::create('/employees', 'GET', ['company_id' => '2']);
$controller = $app->make(EmployeeController::class);
$response = $controller->index($request);

$viewData = $response->getData();
echo 'Total employees filtered to Company 2: '.$viewData['employees']->total().PHP_EOL;
foreach ($viewData['employees'] as $emp) {
    echo "- [{$emp->employee_code}] {$emp->full_name} | Company: ".($emp->company?->name ?? 'None')."\n";
}
