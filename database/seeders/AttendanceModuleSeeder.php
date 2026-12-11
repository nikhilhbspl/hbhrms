<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\Location;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AttendanceModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Sync permissions across all companies
        $permService = app(RolePermissionService::class);
        $permService->syncPermissionsCatalog();

        $highbrow = Company::where('slug', 'highbrow-technologies')->orWhere('id', 1)->first();
        $saparito = Company::where('slug', 'saparito-hospitality-services')->orWhere('id', 2)->first();
        $aripl = Company::where('slug', 'aripl')->orWhere('id', 3)->first();

        if ($highbrow) {
            $permService->provisionCompanyRoles($highbrow);
        }
        if ($saparito) {
            $permService->provisionCompanyRoles($saparito);
        }
        if ($aripl) {
            $permService->provisionCompanyRoles($aripl);
        }

        // 2. Physical Head Office (Shared between Highbrow Technologies & aRIPL)
        $headOffice = Location::where('code', 'HO-PUN-01')
            ->orWhere('code', 'HO-MUM-01')
            ->first();

        if ($headOffice) {
            $headOffice->update([
                'name' => 'Corporate Head Office (Viman Nagar, Pune)',
                'code' => 'HO-PUN-01',
                'address' => 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'postal_code' => '411014',
                'country' => 'India',
                'latitude' => 18.5671710,
                'longitude' => 73.9182630,
                'geofence_radius_meters' => 200,
                'is_active' => true,
            ]);
        } else {
            $headOffice = Location::create([
                'name' => 'Corporate Head Office (Viman Nagar, Pune)',
                'code' => 'HO-PUN-01',
                'address' => 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'postal_code' => '411014',
                'country' => 'India',
                'latitude' => 18.5671710,
                'longitude' => 73.9182630,
                'geofence_radius_meters' => 200,
                'is_active' => true,
            ]);
        }

        if ($highbrow) {
            CompanyLocation::firstOrCreate(
                ['company_id' => $highbrow->id, 'location_id' => $headOffice->id],
                ['is_primary' => true, 'is_active' => true]
            );

            EmployeeShift::firstOrCreate(
                ['company_id' => $highbrow->id, 'code' => 'HT-GEN-01'],
                [
                    'location_id' => $headOffice->id,
                    'name' => 'General Day Shift (HO)',
                    'start_time' => '09:30:00',
                    'end_time' => '18:30:00',
                    'grace_period_minutes' => 15,
                    'break_duration_minutes' => 60,
                    'half_day_hours' => 4.50,
                    'full_day_hours' => 8.00,
                    'is_overnight' => false,
                    'weekly_offs' => ['Saturday', 'Sunday'],
                    'is_active' => true,
                ]
            );
        }

        if ($aripl) {
            CompanyLocation::firstOrCreate(
                ['company_id' => $aripl->id, 'location_id' => $headOffice->id],
                ['is_primary' => true, 'is_active' => true]
            );

            EmployeeShift::firstOrCreate(
                ['company_id' => $aripl->id, 'code' => 'ARIPL-GEN-01'],
                [
                    'location_id' => $headOffice->id,
                    'name' => 'General Operations Shift',
                    'start_time' => '09:30:00',
                    'end_time' => '18:30:00',
                    'grace_period_minutes' => 15,
                    'break_duration_minutes' => 60,
                    'half_day_hours' => 4.50,
                    'full_day_hours' => 8.00,
                    'is_overnight' => false,
                    'weekly_offs' => ['Sunday'],
                    'is_active' => true,
                ]
            );
        }

        // 3. SAPARITO Multiple Shop Locations
        $saparitoShops = [
            [
                'name' => 'Saparito Bandra Shop',
                'code' => 'SHS-SHP-01',
                'address' => 'Shop 4, Hill Road, Bandra West, Mumbai',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400050',
                'latitude' => 19.0544000,
                'longitude' => 72.8322000,
                'geofence_radius_meters' => 100,
            ],
            [
                'name' => 'Saparito Andheri Shop',
                'code' => 'SHS-SHP-02',
                'address' => 'Shop 12, Infinity Mall Lane, Andheri West, Mumbai',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400053',
                'latitude' => 19.1412000,
                'longitude' => 72.8315000,
                'geofence_radius_meters' => 100,
            ],
            [
                'name' => 'Saparito Juhu Shop',
                'code' => 'SHS-SHP-03',
                'address' => 'Ground Floor, Juhu Tara Road, Juhu, Mumbai',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postal_code' => '400049',
                'latitude' => 19.0988000,
                'longitude' => 72.8267000,
                'geofence_radius_meters' => 100,
            ],
        ];

        if ($saparito) {
            foreach ($saparitoShops as $index => $shopData) {
                $shop = Location::firstOrCreate(
                    ['code' => $shopData['code']],
                    array_merge($shopData, ['country' => 'India', 'is_active' => true])
                );

                CompanyLocation::firstOrCreate(
                    ['company_id' => $saparito->id, 'location_id' => $shop->id],
                    ['is_primary' => ($index === 0), 'is_active' => true]
                );
            }

            // Standard Retail Shifts for Saparito
            EmployeeShift::firstOrCreate(
                ['company_id' => $saparito->id, 'code' => 'SHS-MORN-01'],
                [
                    'name' => 'Morning Hospitality Shift',
                    'start_time' => '08:00:00',
                    'end_time' => '16:30:00',
                    'grace_period_minutes' => 10,
                    'break_duration_minutes' => 45,
                    'half_day_hours' => 4.00,
                    'full_day_hours' => 8.00,
                    'is_overnight' => false,
                    'weekly_offs' => ['Tuesday'],
                    'is_active' => true,
                ]
            );

            EmployeeShift::firstOrCreate(
                ['company_id' => $saparito->id, 'code' => 'SHS-EVE-01'],
                [
                    'name' => 'Evening Hospitality Shift',
                    'start_time' => '14:00:00',
                    'end_time' => '22:30:00',
                    'grace_period_minutes' => 10,
                    'break_duration_minutes' => 45,
                    'half_day_hours' => 4.00,
                    'full_day_hours' => 8.00,
                    'is_overnight' => false,
                    'weekly_offs' => ['Wednesday'],
                    'is_active' => true,
                ]
            );

            EmployeeShift::firstOrCreate(
                ['company_id' => $saparito->id, 'code' => 'SHS-NIGHT-01'],
                [
                    'name' => 'Night Kitchen & Prep Shift',
                    'start_time' => '22:00:00',
                    'end_time' => '06:30:00',
                    'grace_period_minutes' => 10,
                    'break_duration_minutes' => 45,
                    'half_day_hours' => 4.00,
                    'full_day_hours' => 8.00,
                    'is_overnight' => true,
                    'weekly_offs' => ['Monday'],
                    'is_active' => true,
                ]
            );
        }

        // 4. Ensure existing active employees have location_id and User kiosk account
        $defaultPass = Hash::make('Password@123');

        $employees = Employee::whereNull('location_id')->orWhereNull('user_id')->get();
        foreach ($employees as $emp) {
            // Assign default location if null
            if (! $emp->location_id) {
                if ($emp->company_id === $saparito?->id) {
                    $shop = Location::where('code', 'SHS-SHP-01')->first();
                    $emp->location_id = $shop?->id;
                } else {
                    $emp->location_id = $headOffice->id;
                }
                $emp->save();
            }

            // Create or link User account for kiosk login
            if (! $emp->user_id) {
                $user = User::where('email', $emp->official_email)
                    ->orWhere('employee_code', $emp->employee_code)
                    ->first();

                if (! $user) {
                    $user = User::create([
                        'name' => $emp->full_name,
                        'email' => $emp->official_email ?: "{$emp->employee_code}@highbrowhr.com",
                        'employee_code' => $emp->employee_code,
                        'password' => $defaultPass,
                        'must_change_password' => true,
                        'company_id' => $emp->company_id,
                        'department_id' => $emp->department_id,
                        'role' => 'employee',
                        'is_active' => true,
                    ]);
                    $permService->syncLegacyRole($user);
                } else {
                    $user->update([
                        'employee_code' => $emp->employee_code,
                    ]);
                }

                $emp->update(['user_id' => $user->id]);
            }
        }
    }
}
