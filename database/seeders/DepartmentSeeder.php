<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Standard list of mostly used departments in organizations.
     *
     * @var array<int, array{name: string, code: string, description: string}>
     */
    public const DEPARTMENTS = [
        [
            'name' => 'Human Resources (HR)',
            'code' => 'HR',
            'description' => 'Talent acquisition, employee relations, onboarding, benefits, and payroll management',
        ],
        [
            'name' => 'Finance & Accounts',
            'code' => 'FIN',
            'description' => 'Financial planning, accounting, bookkeeping, taxation, auditing, and financial reporting',
        ],
        [
            'name' => 'Engineering & IT',
            'code' => 'ENG',
            'description' => 'Software engineering, architecture, cloud infrastructure, DevOps, and systems development',
        ],
        [
            'name' => 'Information Technology (IT)',
            'code' => 'IT',
            'description' => 'Internal technical support, network security, hardware management, and IT helpdesk',
        ],
        [
            'name' => 'Software Development',
            'code' => 'DEV',
            'description' => 'Full-stack application development, frontend, backend services, and API engineering',
        ],
        [
            'name' => 'Sales & Business Development',
            'code' => 'SALES',
            'description' => 'Client acquisition, corporate sales, lead management, and revenue growth partnerships',
        ],
        [
            'name' => 'Marketing & Communications',
            'code' => 'MKT',
            'description' => 'Brand strategy, digital marketing, public relations, social media, and campaign management',
        ],
        [
            'name' => 'Operations',
            'code' => 'OPS',
            'description' => 'Core business operations, process execution, service delivery, and workflow coordination',
        ],
        [
            'name' => 'Customer Support & Success',
            'code' => 'CS',
            'description' => 'Client assistance, customer success management, ticket resolution, and support operations',
        ],
        [
            'name' => 'Administration & Facilities',
            'code' => 'ADMIN',
            'description' => 'Office administration, workplace facilities, vendor contracts, and asset management',
        ],
        [
            'name' => 'Legal & Compliance',
            'code' => 'LEGAL',
            'description' => 'Statutory compliance, legal advisory, governance, and contractual documentation',
        ],
        [
            'name' => 'Procurement & Supply Chain',
            'code' => 'SCM',
            'description' => 'Vendor sourcing, purchasing, contract negotiations, and supply chain operations',
        ],
        [
            'name' => 'Logistics & Warehousing',
            'code' => 'LOG',
            'description' => 'Inventory storage, dispatch, supply distribution, and warehouse management',
        ],
        [
            'name' => 'Quality Assurance & Testing (QA)',
            'code' => 'QA',
            'description' => 'Quality control benchmarks, software test automation, and process audits',
        ],
        [
            'name' => 'Product Management',
            'code' => 'PM',
            'description' => 'Product lifecycle planning, roadmap definition, and customer experience strategy',
        ],
        [
            'name' => 'Product & Design',
            'code' => 'PD',
            'description' => 'UI/UX interface design, graphic design, user research, and interactive prototyping',
        ],
        [
            'name' => 'Data Science & Analytics',
            'code' => 'DATA',
            'description' => 'Business intelligence, data modeling, reporting dashboards, and predictive analytics',
        ],
        [
            'name' => 'Hospitality & Guest Services',
            'code' => 'HOSP',
            'description' => 'Guest hospitality management, front desk, concierge, and customer experience',
        ],
        [
            'name' => 'Food & Beverage (F&B)',
            'code' => 'FB',
            'description' => 'Culinary operations, kitchen supervision, banquet services, and food quality control',
        ],
        [
            'name' => 'Housekeeping & Maintenance',
            'code' => 'HK',
            'description' => 'Premises upkeep, sanitation protocols, physical maintenance, and facility cleanliness',
        ],
        [
            'name' => 'Retail Operations & Store Management',
            'code' => 'RETAIL',
            'description' => 'Retail outlet operations, inventory merchandising, store sales, and POS management',
        ],
        [
            'name' => 'Billing & Collections',
            'code' => 'BILL',
            'description' => 'Customer invoicing, payment reconciliation, receivables collection, and dispute resolution',
        ],
        [
            'name' => 'Security & Loss Prevention',
            'code' => 'SEC',
            'description' => 'Premises security, surveillance monitoring, access control, and safety compliance',
        ],
        [
            'name' => 'Training & Talent Development',
            'code' => 'LND',
            'description' => 'Employee training programs, talent onboarding, skill enhancement, and leadership development',
        ],
        [
            'name' => 'Research & Development (R&D)',
            'code' => 'RND',
            'description' => 'Innovation research, technical prototyping, experimentation, and exploratory technology',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $companies = Company::all();

        foreach ($companies as $company) {
            foreach (self::DEPARTMENTS as $deptData) {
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
}
