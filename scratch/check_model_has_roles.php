<?php

use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$rows = DB::table('model_has_roles')->get();
echo 'model_has_roles count: '.$rows->count().PHP_EOL;
foreach ($rows as $row) {
    echo json_encode($row).PHP_EOL;
}
