<?php

use App\Http\Controllers\EmployeeController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$user = User::find(2); // Saurabh Verma, admin@highbrowhr.com
Auth::login($user);
setPermissionsTeamId((int) $user->company_id);

$request = Request::create('/employees', 'GET');
$controller = $app->make(EmployeeController::class);
$response = $controller->index($request);

$viewData = $response->getData();
echo 'Total employees in view: '.$viewData['employees']->total().PHP_EOL;
foreach ($viewData['employees'] as $emp) {
    echo "- [{$emp->employee_code}] {$emp->full_name} | Company: ".($emp->company?->name ?? 'None')." | Status: {$emp->employment_status}\n";
}
echo 'Stats total: '.$viewData['stats']['total'].PHP_EOL;
echo 'Companies count: '.$viewData['companies']->count().PHP_EOL;
