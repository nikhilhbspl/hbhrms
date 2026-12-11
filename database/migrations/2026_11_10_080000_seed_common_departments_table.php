<?php

use App\Models\Company;
use App\Models\Department;
use Database\Seeders\DepartmentSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $companies = Company::all();

        foreach ($companies as $company) {
            foreach (DepartmentSeeder::DEPARTMENTS as $deptData) {
                Department::withoutGlobalScopes()->updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'name' => $deptData['name'],
                    ],
                    [
                        'code' => $deptData['code'],
                        'description' => $deptData['description'],
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $names = array_column(DepartmentSeeder::DEPARTMENTS, 'name');
        Department::withoutGlobalScopes()->whereIn('name', $names)->delete();
    }
};
