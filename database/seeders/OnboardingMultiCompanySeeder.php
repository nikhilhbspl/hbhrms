<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\CandidateStatusHistory;
use App\Models\Company;
use App\Models\OnboardingDocument;
use App\Models\OnboardingRecord;
use App\Models\OnboardingToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OnboardingMultiCompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $saparito = Company::firstOrCreate(
            ['slug' => 'saparito-hospitality-services'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'subdomain' => 'saparito',
                'official_email' => 'onboarding@saparitohospitality.com',
                'phone' => '+91 98765 00001',
                'website' => 'https://saparitohospitality.com',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'country' => 'India',
                'tax_identifier' => '29AABCS1234F1Z1',
                'is_active' => true,
            ]
        );

        $aripl = Company::firstOrCreate(
            ['slug' => 'aripl'],
            [
                'name' => 'aRIPL',
                'subdomain' => 'aripl',
                'official_email' => 'onboarding@aripl.com',
                'phone' => '+91 98765 00002',
                'website' => 'https://aripl.com',
                'address' => 'Ganpati Chowk, C14, Gera Enclave, behind joshi wadewale, Viman Nagar',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'country' => 'India',
                'tax_identifier' => '27AABCA5678F1Z2',
                'is_active' => true,
            ]
        );

        $hr = User::where('role', 'hr_manager')->first() ?? User::first();

        // 1. Seed Candidates for SAPARITO HOSPITALITY SERVICES
        $saparitoCandidates = [
            [
                'first_name' => 'Rohan',
                'last_name' => 'Deshmukh',
                'email' => 'rohan.deshmukh@example.com',
                'mobile' => '+91 98123 45671',
                'designation' => 'Executive Head Chef',
                'date_of_birth' => '1992-06-15',
                'gender' => 'Male',
                'highest_education' => "Bachelor's in Hotel Management (BHM)",
                'current_address' => '42, Indiranagar 100ft Road, Bengaluru, Karnataka 560038',
                'aadhaar_number' => '987654321098',
                'pan_number' => 'ABCDE1234F',
                'has_work_experience' => true,
                'onboarding_status' => 'approved',
                'current_stage' => 'ready_to_join',
                'form_locked' => true,
                'invitation_sent_at' => Carbon::now()->subDays(6),
                'submitted_at' => Carbon::now()->subDays(4),
                'terms_accepted_at' => Carbon::now()->subDays(4),
            ],
            [
                'first_name' => 'Priya',
                'last_name' => 'Nair',
                'email' => 'priya.nair@example.com',
                'mobile' => '+91 98234 56782',
                'designation' => 'Hospitality Operations Manager',
                'date_of_birth' => '1995-11-20',
                'gender' => 'Female',
                'highest_education' => 'Master of Business Administration (MBA)',
                'current_address' => '78, Koramangala 4th Block, Bengaluru, Karnataka 560034',
                'aadhaar_number' => '876543210987',
                'pan_number' => 'BNMKP5432G',
                'has_work_experience' => true,
                'onboarding_status' => 'under_review',
                'current_stage' => 'documents_under_verification',
                'form_locked' => true,
                'invitation_sent_at' => Carbon::now()->subDays(4),
                'submitted_at' => Carbon::now()->subDays(2),
                'terms_accepted_at' => Carbon::now()->subDays(2),
            ],
            [
                'first_name' => 'Amit',
                'last_name' => 'Joshi',
                'email' => 'amit.joshi@example.com',
                'mobile' => '+91 98345 67893',
                'designation' => 'Front Office Supervisor',
                'date_of_birth' => '1998-03-10',
                'gender' => 'Male',
                'highest_education' => 'Diploma in Hospitality Operations',
                'current_address' => '15, Whitefield Main Road, Bengaluru, Karnataka 560066',
                'aadhaar_number' => '765432109876',
                'pan_number' => 'CPKLS9876H',
                'has_work_experience' => true,
                'onboarding_status' => 'submitted',
                'current_stage' => 'documents_under_verification',
                'form_locked' => true,
                'invitation_sent_at' => Carbon::now()->subDays(2),
                'submitted_at' => Carbon::now()->subHours(6),
                'terms_accepted_at' => Carbon::now()->subHours(6),
            ],
            [
                'first_name' => 'Kavita',
                'last_name' => 'Patel',
                'email' => 'kavita.patel@example.com',
                'mobile' => '+91 98456 78904',
                'designation' => 'Guest Relations Executive',
                'date_of_birth' => null,
                'gender' => null,
                'highest_education' => null,
                'current_address' => null,
                'aadhaar_number' => null,
                'pan_number' => null,
                'has_work_experience' => false,
                'onboarding_status' => 'link_sent',
                'current_stage' => 'offer_sent',
                'form_locked' => false,
                'invitation_sent_at' => Carbon::now()->subDays(1),
                'submitted_at' => null,
                'terms_accepted_at' => null,
            ],
            [
                'first_name' => 'Deepa',
                'last_name' => 'Verma',
                'email' => 'deepa.verma@example.com',
                'mobile' => '+91 98567 89015',
                'designation' => 'Food & Beverage Captain',
                'date_of_birth' => null,
                'gender' => null,
                'highest_education' => null,
                'current_address' => null,
                'aadhaar_number' => null,
                'pan_number' => null,
                'has_work_experience' => false,
                'onboarding_status' => 'link_generated',
                'current_stage' => 'selected',
                'form_locked' => false,
                'invitation_sent_at' => Carbon::now()->subHours(3),
                'submitted_at' => null,
                'terms_accepted_at' => null,
            ],
        ];

        foreach ($saparitoCandidates as $data) {
            $this->createCandidateRecord($saparito, $data, $hr);
        }

        // 2. Seed Candidates for aRIPL
        $ariplCandidates = [
            [
                'first_name' => 'Vikramaditya',
                'last_name' => 'Rao',
                'email' => 'vikram.rao@example.com',
                'mobile' => '+91 98678 90126',
                'designation' => 'Senior Project Engineer',
                'date_of_birth' => '1991-08-25',
                'gender' => 'Male',
                'highest_education' => 'B.Tech in Mechanical Engineering',
                'current_address' => 'Plot 55, MIDC Industrial Area, Andheri East, Mumbai 400093',
                'aadhaar_number' => '654321098765',
                'pan_number' => 'DFGHK4567J',
                'has_work_experience' => true,
                'onboarding_status' => 'approved',
                'current_stage' => 'ready_to_join',
                'form_locked' => true,
                'invitation_sent_at' => Carbon::now()->subDays(7),
                'submitted_at' => Carbon::now()->subDays(5),
                'terms_accepted_at' => Carbon::now()->subDays(5),
            ],
            [
                'first_name' => 'Ananya',
                'last_name' => 'Sen',
                'email' => 'ananya.sen@example.com',
                'mobile' => '+91 98789 01237',
                'designation' => 'Quality Assurance Lead',
                'date_of_birth' => '1994-02-14',
                'gender' => 'Female',
                'highest_education' => 'M.Sc in Industrial Chemistry',
                'current_address' => 'Tower 3, Powai Plaza, Hiranandani, Mumbai 400076',
                'aadhaar_number' => '543210987654',
                'pan_number' => 'GHJKL7890K',
                'has_work_experience' => true,
                'onboarding_status' => 'under_review',
                'current_stage' => 'documents_under_verification',
                'form_locked' => true,
                'invitation_sent_at' => Carbon::now()->subDays(3),
                'submitted_at' => Carbon::now()->subDay(),
                'terms_accepted_at' => Carbon::now()->subDay(),
            ],
            [
                'first_name' => 'Rahul',
                'last_name' => 'Mehta',
                'email' => 'rahul.mehta@example.com',
                'mobile' => '+91 98890 12348',
                'designation' => 'Enterprise Systems Analyst',
                'date_of_birth' => '1996-09-18',
                'gender' => 'Male',
                'highest_education' => 'Bachelor of Computer Applications (BCA)',
                'current_address' => 'Flat 12B, Bandra West, Mumbai 400050',
                'aadhaar_number' => '432109876543',
                'pan_number' => 'JKLMN1234L',
                'has_work_experience' => true,
                'onboarding_status' => 'submitted',
                'current_stage' => 'documents_under_verification',
                'form_locked' => true,
                'invitation_sent_at' => Carbon::now()->subDays(2),
                'submitted_at' => Carbon::now()->subHours(4),
                'terms_accepted_at' => Carbon::now()->subHours(4),
            ],
            [
                'first_name' => 'Neha',
                'last_name' => 'Kulkarni',
                'email' => 'neha.kulkarni@example.com',
                'mobile' => '+91 98901 23459',
                'designation' => 'Technical Recruiter',
                'date_of_birth' => null,
                'gender' => null,
                'highest_education' => null,
                'current_address' => null,
                'aadhaar_number' => null,
                'pan_number' => null,
                'has_work_experience' => false,
                'onboarding_status' => 'pending',
                'current_stage' => 'offer_sent',
                'form_locked' => false,
                'invitation_sent_at' => Carbon::now()->subDays(1),
                'submitted_at' => null,
                'terms_accepted_at' => null,
            ],
            [
                'first_name' => 'Sanjay',
                'last_name' => 'Gupta',
                'email' => 'sanjay.gupta@example.com',
                'mobile' => '+91 98012 34560',
                'designation' => 'Infrastructure & DevOps Engineer',
                'date_of_birth' => null,
                'gender' => null,
                'highest_education' => null,
                'current_address' => null,
                'aadhaar_number' => null,
                'pan_number' => null,
                'has_work_experience' => false,
                'onboarding_status' => 'link_generated',
                'current_stage' => 'selected',
                'form_locked' => false,
                'invitation_sent_at' => Carbon::now()->subHours(2),
                'submitted_at' => null,
                'terms_accepted_at' => null,
            ],
        ];

        foreach ($ariplCandidates as $data) {
            $this->createCandidateRecord($aripl, $data, $hr);
        }
    }

    private function createCandidateRecord(Company $company, array $data, ?User $hr): void
    {
        // Avoid duplicate by email
        $existing = Candidate::withoutGlobalScopes()->where('email', $data['email'])->first();
        if ($existing) {
            return;
        }

        $candidate = Candidate::create(array_merge($data, [
            'company_id' => $company->id,
            'recruiter_id' => $hr?->id,
            'work_location' => $company->city ?? 'Bengaluru',
            'rating' => 5,
        ]));

        // Generate Onboarding Token
        $plainToken = Str::random(40);
        OnboardingToken::create([
            'company_id' => $company->id,
            'candidate_id' => $candidate->id,
            'token' => $plainToken,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => Carbon::now()->addDays(30),
            'last_accessed_at' => in_array($candidate->onboarding_status, ['pending', 'submitted', 'under_review', 'approved'], true) ? Carbon::now()->subHours(12) : null,
        ]);

        // Status history
        CandidateStatusHistory::create([
            'company_id' => $company->id,
            'candidate_id' => $candidate->id,
            'from_stage' => null,
            'to_stage' => $candidate->onboarding_status,
            'changed_by' => $hr?->id,
            'remarks' => 'Initial onboarding invitation created for '.$company->name,
        ]);

        // Tracking record
        OnboardingRecord::create([
            'company_id' => $company->id,
            'candidate_id' => $candidate->id,
            'portal_invitation_sent_at' => $candidate->invitation_sent_at,
            'form_completed_at' => $candidate->submitted_at,
            'documents_submitted_at' => $candidate->submitted_at,
            'completion_percentage' => match ($candidate->onboarding_status) {
                'approved' => 100,
                'under_review' => 85,
                'submitted' => 65,
                'pending' => 30,
                default => 10,
            },
        ]);

        // Sample documents for submitted / under review / approved candidates
        if (in_array($candidate->onboarding_status, ['submitted', 'under_review', 'approved'], true)) {
            $docs = [
                [
                    'document_type' => 'aadhaar_card',
                    'title' => 'Aadhaar Card Copy',
                    'is_mandatory' => true,
                    'file_name' => 'aadhaar_'.$candidate->id.'.pdf',
                    'file_path' => 'onboarding_documents/samples/aadhaar_sample.pdf',
                    'file_size_bytes' => 450200,
                    'file_mime_type' => 'application/pdf',
                    'status' => $candidate->onboarding_status === 'approved' ? 'verified' : 'under_review',
                ],
                [
                    'document_type' => 'pan_card',
                    'title' => 'PAN Card Copy',
                    'is_mandatory' => false,
                    'file_name' => 'pan_'.$candidate->id.'.jpg',
                    'file_path' => 'onboarding_documents/samples/pan_sample.jpg',
                    'file_size_bytes' => 320100,
                    'file_mime_type' => 'image/jpeg',
                    'status' => $candidate->onboarding_status === 'approved' ? 'verified' : 'under_review',
                ],
                [
                    'document_type' => 'bank_passbook',
                    'title' => 'Bank Passbook / Cheque',
                    'is_mandatory' => false,
                    'file_name' => 'bank_proof_'.$candidate->id.'.pdf',
                    'file_path' => 'onboarding_documents/samples/bank_sample.pdf',
                    'file_size_bytes' => 610000,
                    'file_mime_type' => 'application/pdf',
                    'status' => $candidate->onboarding_status === 'approved' ? 'verified' : 'under_review',
                ],
                [
                    'document_type' => 'salary_slips',
                    'title' => 'Last 3 Months Salary Slips',
                    'is_mandatory' => false,
                    'file_name' => 'salary_slips_'.$candidate->id.'.pdf',
                    'file_path' => 'onboarding_documents/samples/salary_slips_sample.pdf',
                    'file_size_bytes' => 950000,
                    'file_mime_type' => 'application/pdf',
                    'status' => $candidate->onboarding_status === 'approved' ? 'verified' : 'under_review',
                ],
            ];

            foreach ($docs as $doc) {
                OnboardingDocument::create(array_merge($doc, [
                    'company_id' => $company->id,
                    'candidate_id' => $candidate->id,
                    'uploaded_at' => $candidate->submitted_at,
                    'verified_by' => $candidate->onboarding_status === 'approved' ? $hr?->id : null,
                    'verified_at' => $candidate->onboarding_status === 'approved' ? Carbon::now()->subDay() : null,
                ]));
            }
        }
    }
}
