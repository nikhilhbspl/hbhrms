<?php

use App\Models\Candidate;
use App\Models\Company;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$companies = Company::all()->toArray();
echo "Companies:\n".json_encode($companies, JSON_PRETTY_PRINT).PHP_EOL;

$candidateDetails = Candidate::withoutGlobalScopes()->get()->map(function ($c) {
    return [
        'id' => $c->id,
        'first_name' => $c->first_name,
        'last_name' => $c->last_name,
        'status' => $c->status,
        'company_id' => $c->company_id,
        'department_id' => $c->department_id,
        'designation_id' => $c->designation_id,
        'department' => $c->department,
        'designation' => $c->designation,
    ];
})->toArray();
echo "Candidate Details:\n".json_encode($candidateDetails, JSON_PRETTY_PRINT).PHP_EOL;

// Check sessions to see who is currently logged in!
$sessions = DB::table('sessions')->get()->map(function ($s) {
    return [
        'id' => $s->id,
        'user_id' => $s->user_id,
        'ip_address' => $s->ip_address,
        'last_activity' => date('Y-m-d H:i:s', $s->last_activity),
    ];
})->toArray();
echo "Sessions:\n".json_encode($sessions, JSON_PRETTY_PRINT).PHP_EOL;
