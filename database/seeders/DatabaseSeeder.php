<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\OfferLetter;
use App\Models\OnboardingDocument;
use App\Models\OnboardingRecord;
use App\Models\OnboardingToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with demo multi-tenant HR data.
     */
    public function run(): void
    {
        // 1. Create Demo Company
        $company = Company::create([
            'name' => 'Highbrow Technologies',
            'slug' => 'highbrow-technologies',
            'subdomain' => 'highbrow',
            'official_email' => 'contact@highbrowhr.com',
            'phone' => '+91 98765 43210',
            'website' => 'https://highbrowhr.com',
            'address' => 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'country' => 'India',
            'tax_identifier' => '29ABCDE1234F1Z5',
            'is_active' => true,
        ]);

        // 2. Create Super Admin, Company Admin, and HR Users
        $superAdmin = User::create([
            'company_id' => $company->id,
            'name' => 'Keshav Anand',
            'email' => 'superadmin@highbrowhr.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
            'phone' => '+91 99999 88888',
            'is_active' => true,
        ]);

        $admin = User::create([
            'company_id' => $company->id,
            'name' => 'Saurabh Verma',
            'email' => 'admin@highbrowhr.com',
            'password' => Hash::make('password'),
            'role' => 'company_admin',
            'phone' => '+91 99887 76655',
            'is_active' => true,
        ]);

        $hr = User::create([
            'company_id' => $company->id,
            'name' => 'Jaya Jaiswal',
            'email' => 'hr@highbrowhr.com',
            'password' => Hash::make('password'),
            'role' => 'hr_manager',
            'phone' => '+91 98765 11223',
            'is_active' => true,
        ]);

        // 3. Departments
        $engineering = Department::create([
            'company_id' => $company->id,
            'name' => 'Engineering',
            'code' => 'ENG',
            'description' => 'Software engineering and platform infrastructure',
        ]);

        $product = Department::create([
            'company_id' => $company->id,
            'name' => 'Product & Design',
            'code' => 'PD',
            'description' => 'Product management and UI/UX design',
        ]);

        $dataDept = Department::create([
            'company_id' => $company->id,
            'name' => 'Data Science & Analytics',
            'code' => 'DATA',
            'description' => 'Data science, machine learning, and BI',
        ]);

        // 4. Designations
        $beDev = Designation::create([
            'company_id' => $company->id,
            'department_id' => $engineering->id,
            'title' => 'Backend Developer',
            'code' => 'BE-DEV',
        ]);

        $feDev = Designation::create([
            'company_id' => $company->id,
            'department_id' => $engineering->id,
            'title' => 'Frontend Developer',
            'code' => 'FE-DEV',
        ]);

        $pm = Designation::create([
            'company_id' => $company->id,
            'department_id' => $product->id,
            'title' => 'Product Manager',
            'code' => 'PM',
        ]);

        $ux = Designation::create([
            'company_id' => $company->id,
            'department_id' => $product->id,
            'title' => 'UX Designer',
            'code' => 'UX-DES',
        ]);

        $ds = Designation::create([
            'company_id' => $company->id,
            'department_id' => $dataDept->id,
            'title' => 'Data Scientist',
            'code' => 'DATA-SCI',
        ]);

        // 5. Seed Candidates matching reference dashboard mockups
        $candidatesData = [
            [
                'first_name' => 'Archana',
                'last_name' => 'Sharma',
                'email' => 'archana.sharma@example.com',
                'mobile' => '+91 98111 22334',
                'department_id' => $engineering->id,
                'designation_id' => $beDev->id,
                'expected_ctc' => 1800000,
                'offered_ctc' => 2000000,
                'current_stage' => 'offer_sent',
                'ai_match_score' => 85,
                'rating' => 4,
                'work_location' => 'San Francisco, CA',
                'tentative_joining_date' => Carbon::now()->addDays(14),
            ],
            [
                'first_name' => 'Jamal',
                'last_name' => 'Khan',
                'email' => 'jamal.khan@example.com',
                'mobile' => '+91 98222 33445',
                'department_id' => $engineering->id,
                'designation_id' => $feDev->id,
                'expected_ctc' => 1600000,
                'offered_ctc' => 1750000,
                'current_stage' => 'offer_accepted',
                'ai_match_score' => 90,
                'rating' => 5,
                'work_location' => 'New York, NY',
                'tentative_joining_date' => Carbon::now()->addDays(7),
            ],
            [
                'first_name' => 'Sofia',
                'last_name' => 'Verghese',
                'email' => 'sofia.v@example.com',
                'mobile' => '+91 98333 44556',
                'department_id' => $product->id,
                'designation_id' => $pm->id,
                'expected_ctc' => 2400000,
                'offered_ctc' => 2600000,
                'current_stage' => 'documents_under_verification',
                'ai_match_score' => 88,
                'rating' => 4,
                'work_location' => 'Austin, TX',
                'tentative_joining_date' => Carbon::now()->addDays(10),
            ],
            [
                'first_name' => 'Leo',
                'last_name' => 'Das',
                'email' => 'leo.das@example.com',
                'mobile' => '+91 98444 55667',
                'department_id' => $product->id,
                'designation_id' => $ux->id,
                'expected_ctc' => 1500000,
                'offered_ctc' => 1650000,
                'current_stage' => 'ready_to_join',
                'ai_match_score' => 92,
                'rating' => 5,
                'work_location' => 'Chicago, IL',
                'tentative_joining_date' => Carbon::now()->addDays(3),
            ],
            [
                'first_name' => 'Amira',
                'last_name' => 'Patel',
                'email' => 'amira.patel@example.com',
                'mobile' => '+91 98555 66778',
                'department_id' => $dataDept->id,
                'designation_id' => $ds->id,
                'expected_ctc' => 2200000,
                'offered_ctc' => 2400000,
                'current_stage' => 'selected',
                'ai_match_score' => 84,
                'rating' => 4,
                'work_location' => 'Seattle, WA',
                'tentative_joining_date' => Carbon::now()->addDays(21),
            ],
        ];

        foreach ($candidatesData as $data) {
            $candidate = Candidate::create(array_merge($data, [
                'company_id' => $company->id,
                'recruiter_id' => $hr->id,
                'reporting_manager_id' => $admin->id,
            ]));

            // Onboarding Tracking record
            OnboardingRecord::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'portal_invitation_sent_at' => Carbon::now()->subDays(2),
                'completion_percentage' => match ($candidate->current_stage) {
                    'ready_to_join' => 100,
                    'documents_under_verification' => 75,
                    'offer_accepted' => 45,
                    'offer_sent' => 25,
                    default => 10,
                },
            ]);

            // Status history
            CandidateStatusHistory::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'from_stage' => 'selected',
                'to_stage' => $candidate->current_stage,
                'changed_by' => $hr->id,
                'remarks' => 'Initial stage progression during onboarding setup.',
            ]);

            // Token for candidate self-service portal
            $plainToken = Str::random(40);
            OnboardingToken::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => Carbon::now()->addDays(14),
            ]);

            // Standard Onboarding Documents
            $docs = [
                ['type' => 'pan_card', 'title' => 'PAN Card Copy', 'status' => $candidate->current_stage === 'ready_to_join' ? 'verified' : 'uploaded'],
                ['type' => 'aadhaar_card', 'title' => 'Aadhaar / National ID Proof', 'status' => $candidate->current_stage === 'ready_to_join' ? 'verified' : 'under_review'],
                ['type' => 'education_certificate', 'title' => 'Degree / Educational Certificates', 'status' => 'pending'],
                ['type' => 'bank_cheque', 'title' => 'Cancelled Cheque / Bank Details', 'status' => 'pending'],
            ];

            foreach ($docs as $doc) {
                OnboardingDocument::create([
                    'company_id' => $company->id,
                    'candidate_id' => $candidate->id,
                    'document_type' => $doc['type'],
                    'title' => $doc['title'],
                    'is_mandatory' => true,
                    'status' => $doc['status'],
                    'document_number' => $doc['type'] === 'pan_card' ? 'ABCDE1234F' : '987654321012',
                    'verified_by' => $doc['status'] === 'verified' ? $hr->id : null,
                    'verified_at' => $doc['status'] === 'verified' ? Carbon::now()->subDay() : null,
                ]);
            }

            // Offer letter
            OfferLetter::create([
                'company_id' => $company->id,
                'candidate_id' => $candidate->id,
                'offer_code' => 'OFF-2026-000'.$candidate->id,
                'designation' => $candidate->designation->title ?? 'Software Engineer',
                'annual_ctc' => $candidate->offered_ctc ?? 1800000,
                'ctc_breakdown' => [
                    'basic' => ($candidate->offered_ctc ?? 1800000) * 0.5,
                    'hra' => ($candidate->offered_ctc ?? 1800000) * 0.25,
                    'special_allowance' => ($candidate->offered_ctc ?? 1800000) * 0.25,
                ],
                'joining_date' => $candidate->tentative_joining_date ?? Carbon::now()->addDays(14),
                'valid_until' => Carbon::now()->addDays(7),
                'status' => in_array($candidate->current_stage, ['offer_accepted', 'ready_to_join'], true) ? 'accepted' : 'sent',
                'sent_at' => Carbon::now()->subDays(3),
            ]);
        }

        $this->call([
            DepartmentSeeder::class,
            OnboardingMultiCompanySeeder::class,
            RolePermissionSeeder::class,
        ]);
    }
}
