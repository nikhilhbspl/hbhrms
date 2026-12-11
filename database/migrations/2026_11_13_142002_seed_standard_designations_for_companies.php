<?php

use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $companies = Company::all();

        $standardDesignations = [
            ['title' => 'Human Resources Manager', 'code' => 'HR-MGR', 'dept_hint' => 'Human Resources'],
            ['title' => 'HR Executive', 'code' => 'HR-EXEC', 'dept_hint' => 'Human Resources'],
            ['title' => 'Talent Acquisition Specialist', 'code' => 'TA-SPEC', 'dept_hint' => 'Human Resources'],
            ['title' => 'Operations Manager', 'code' => 'OPS-MGR', 'dept_hint' => 'Operations'],
            ['title' => 'Operations Supervisor', 'code' => 'OPS-SUP', 'dept_hint' => 'Operations'],
            ['title' => 'Executive Head Chef', 'code' => 'HEAD-CHEF', 'dept_hint' => 'Operations'],
            ['title' => 'Front Desk Executive', 'code' => 'FD-EXEC', 'dept_hint' => 'Operations'],
            ['title' => 'Guest Relations Executive', 'code' => 'GR-EXEC', 'dept_hint' => 'Operations'],
            ['title' => 'Store Manager', 'code' => 'STR-MGR', 'dept_hint' => 'Operations'],
            ['title' => 'Finance Manager', 'code' => 'FIN-MGR', 'dept_hint' => 'Finance & Accounts'],
            ['title' => 'Accountant', 'code' => 'ACC', 'dept_hint' => 'Finance & Accounts'],
            ['title' => 'Software Engineer', 'code' => 'SE', 'dept_hint' => 'Information Technology'],
            ['title' => 'System Administrator', 'code' => 'SYS-ADM', 'dept_hint' => 'Information Technology'],
            ['title' => 'Administration Officer', 'code' => 'ADM-OFF', 'dept_hint' => 'Administration'],
            ['title' => 'Sales Executive', 'code' => 'SALES-EXEC', 'dept_hint' => 'Sales & Marketing'],
        ];

        foreach ($companies as $company) {
            foreach ($standardDesignations as $item) {
                // Find matching department if possible
                $dept = Department::where('company_id', $company->id)
                    ->where('name', 'like', "%{$item['dept_hint']}%")
                    ->first();

                Designation::firstOrCreate(
                    [
                        'company_id' => $company->id,
                        'title' => $item['title'],
                    ],
                    [
                        'department_id' => $dept?->id,
                        'code' => $item['code'],
                        'is_active' => true,
                        'description' => "Standard organizational designation: {$item['title']}",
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
        // Keep designations intact
    }
};
