<?php

use App\Models\Company;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Company::firstOrCreate(
            ['slug' => 'saparito-hospitality-services'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'subdomain' => 'saparito',
                'official_email' => 'hr@saparitohospitality.com',
                'phone' => '+91 98765 00001',
                'website' => 'https://saparitohospitality.com',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'country' => 'India',
                'tax_identifier' => '29AABCS1234F1Z1',
                'is_active' => true,
            ]
        );

        Company::firstOrCreate(
            ['slug' => 'aripl'],
            [
                'name' => 'aRIPL',
                'subdomain' => 'aripl',
                'official_email' => 'hr@aripl.com',
                'phone' => '+91 98765 00002',
                'website' => 'https://aripl.com',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'country' => 'India',
                'tax_identifier' => '27AABCA5678F1Z2',
                'is_active' => true,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Company::whereIn('slug', ['saparito-hospitality-services', 'aripl'])->delete();
    }
};
