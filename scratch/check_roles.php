<?php

use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$roles = DB::table('roles')->get();
echo 'Roles count: '.$roles->count().PHP_EOL;
foreach ($roles as $r) {
    echo "Role ID: {$r->id}, Name: {$r->name}, company_id: {$r->company_id}\n";
}

$modelHasRoles = DB::table('model_has_roles')->get();
echo 'Model Has Roles count: '.$modelHasRoles->count().PHP_EOL;
foreach ($modelHasRoles as $mhr) {
    echo json_encode($mhr).PHP_EOL;
}
