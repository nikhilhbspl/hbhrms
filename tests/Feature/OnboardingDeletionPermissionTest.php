<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Company;
use App\Models\Department;
use App\Models\Designation;
use App\Models\OnboardingRecord;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class OnboardingDeletionPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Company $companyA;

    private Company $companyB;

    private User $companyAdminA;

    private User $companyAdminB;

    private User $hrUserWithPermission;

    private User $restrictedUser;

    private Role $customRole;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Setup Companies
        $this->companyA = Company::firstOrCreate(
            ['slug' => 'saparito-hospitality-services'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'subdomain' => 'saparito',
                'official_email' => 'admin@saparito.com',
                'is_active' => true,
            ]
        );

        $this->companyB = Company::firstOrCreate(
            ['slug' => 'aripl'],
            [
                'name' => 'aRIPL',
                'subdomain' => 'aripl',
                'official_email' => 'admin@aripl.com',
                'is_active' => true,
            ]
        );

        // 2. Setup Roles and Catalog
        $service = app(RolePermissionService::class);
        $service->syncPermissionsCatalog();
        $service->provisionCompanyRoles($this->companyA);
        $service->provisionCompanyRoles($this->companyB);

        // 3. Setup Users
        // Company Admin A (Tenant Admin)
        $this->companyAdminA = User::factory()->create([
            'name' => 'Company Admin A',
            'email' => 'adminA@saparito.com',
            'role' => 'company_admin',
            'company_id' => $this->companyA->id,
            'is_active' => true,
        ]);
        $service->syncLegacyRole($this->companyAdminA);

        // Company Admin B
        $this->companyAdminB = User::factory()->create([
            'name' => 'Company Admin B',
            'email' => 'adminB@aripl.com',
            'role' => 'company_admin',
            'company_id' => $this->companyB->id,
            'is_active' => true,
        ]);
        $service->syncLegacyRole($this->companyAdminB);

        // Custom role for testing granting/revoking Delete Onboarding permission
        $this->customRole = Role::firstOrCreate([
            'name' => 'Assistant HR',
            'guard_name' => 'web',
            'company_id' => null,
            'is_system' => false,
        ]);
        $this->customRole->syncPermissions(['onboarding.view', 'onboarding.create']);

        // User with custom role (initially without delete permission)
        $this->restrictedUser = User::factory()->create([
            'name' => 'Restricted HR Staff',
            'email' => 'restricted@saparito.com',
            'role' => 'employee',
            'company_id' => $this->companyA->id,
            'is_active' => true,
        ]);
        $service->assignTenantRole($this->restrictedUser, $this->customRole);

        // HR User with delete permission
        $this->hrUserWithPermission = User::factory()->create([
            'name' => 'Authorized HR Lead',
            'email' => 'authorized.hr@saparito.com',
            'role' => 'hr_manager',
            'company_id' => $this->companyA->id,
            'is_active' => true,
        ]);
        $service->syncLegacyRole($this->hrUserWithPermission);
    }

    private function createCandidate(Company $company, string $status = 'pending'): Candidate
    {
        $uniqueSuffix = uniqid();

        $dept = Department::firstOrCreate(
            ['company_id' => $company->id, 'name' => 'Operations'],
            ['code' => 'OPS', 'is_active' => true]
        );

        $desig = Designation::firstOrCreate(
            ['company_id' => $company->id, 'title' => 'Shift Supervisor'],
            ['code' => 'SS', 'department_id' => $dept->id, 'is_active' => true]
        );

        $candidate = Candidate::create([
            'company_id' => $company->id,
            'first_name' => 'Rohan_'.$uniqueSuffix,
            'last_name' => 'Deshmukh',
            'email' => 'rohan.'.$uniqueSuffix.'@example.com',
            'mobile' => '98'.rand(10000000, 99999999),
            'department_id' => $dept->id,
            'designation_id' => $desig->id,
            'designation' => $desig->title,
            'onboarding_status' => $status,
            'current_stage' => $status === 'approved' ? 'ready_to_join' : 'pending_submission',
        ]);

        OnboardingRecord::create([
            'company_id' => $company->id,
            'candidate_id' => $candidate->id,
            'completion_percentage' => $status === 'approved' ? 100 : 40,
        ]);

        return $candidate;
    }

    public function test_company_admin_has_delete_onboarding_permission_by_default(): void
    {
        $this->assertTrue(
            $this->companyAdminA->can('onboarding.delete') || $this->companyAdminA->can('Delete Onboarding'),
            'Company Admin must have Delete Onboarding permission by default.'
        );
    }

    public function test_user_with_delete_permission_can_delete_non_approved_onboarding_record(): void
    {
        $candidate = $this->createCandidate($this->companyA, 'submitted');

        $response = $this->actingAs($this->companyAdminA)
            ->delete(route('onboarding.destroy', $candidate));

        $response->assertRedirect(route('onboarding.index'));
        $response->assertSessionHas('success');

        // Candidate must be soft-deleted and deleted_by populated
        $this->assertSoftDeleted('candidates', ['id' => $candidate->id]);
        $candidateInDb = Candidate::withTrashed()->find($candidate->id);
        $this->assertEquals($this->companyAdminA->id, $candidateInDb->deleted_by);

        // Associated OnboardingRecord must also be soft-deleted with deleted_by
        $this->assertSoftDeleted('onboarding_records', ['candidate_id' => $candidate->id]);
        $recordInDb = OnboardingRecord::withTrashed()->where('candidate_id', $candidate->id)->first();
        $this->assertEquals($this->companyAdminA->id, $recordInDb->deleted_by);
    }

    public function test_approved_onboarding_record_cannot_be_deleted_even_by_company_admin(): void
    {
        $approvedCandidate = $this->createCandidate($this->companyA, 'approved');

        $response = $this->actingAs($this->companyAdminA)
            ->delete(route('onboarding.destroy', $approvedCandidate));

        // Must reject deletion and not soft-delete
        $response->assertSessionHas('error', 'Approved onboarding records cannot be deleted.');
        $this->assertDatabaseHas('candidates', [
            'id' => $approvedCandidate->id,
            'deleted_at' => null,
            'deleted_by' => null,
        ]);
    }

    public function test_approved_onboarding_record_returns_422_via_json_api(): void
    {
        $approvedCandidate = $this->createCandidate($this->companyA, 'approved');

        $response = $this->actingAs($this->companyAdminA)
            ->deleteJson(route('onboarding.destroy', $approvedCandidate));

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Approved onboarding records cannot be deleted.',
        ]);
        $this->assertDatabaseHas('candidates', [
            'id' => $approvedCandidate->id,
            'deleted_at' => null,
        ]);
    }

    public function test_user_without_delete_permission_cannot_delete_record_and_gets_403(): void
    {
        $candidate = $this->createCandidate($this->companyA, 'pending');

        $response = $this->actingAs($this->restrictedUser)
            ->delete(route('onboarding.destroy', $candidate));

        $response->assertStatus(403);
        $this->assertDatabaseHas('candidates', [
            'id' => $candidate->id,
            'deleted_at' => null,
        ]);
    }

    public function test_delete_button_is_visible_only_for_authorized_users_and_non_approved_candidates(): void
    {
        $pendingCand = $this->createCandidate($this->companyA, 'pending');
        $approvedCand = $this->createCandidate($this->companyA, 'approved');

        // Authorized user viewing listing
        $viewAsAdmin = $this->actingAs($this->companyAdminA)->get(route('onboarding.index'));
        $viewAsAdmin->assertStatus(200);
        $viewAsAdmin->assertSee('action="'.route('onboarding.destroy', $pendingCand).'"', false);
        $viewAsAdmin->assertDontSee('action="'.route('onboarding.destroy', $approvedCand).'"', false);

        // Restricted user viewing listing (must NOT see delete button for ANY candidate)
        $viewAsRestricted = $this->actingAs($this->restrictedUser)->get(route('onboarding.index'));
        $viewAsRestricted->assertStatus(200);
        $viewAsRestricted->assertDontSee('action="'.route('onboarding.destroy', $pendingCand).'"', false);
        $viewAsRestricted->assertDontSee('action="'.route('onboarding.destroy', $approvedCand).'"', false);
    }

    public function test_user_cannot_delete_candidate_from_another_company(): void
    {
        $candidateCompanyB = $this->createCandidate($this->companyB, 'pending');

        // Admin of Company A attempts to delete Candidate of Company B
        $response = $this->actingAs($this->companyAdminA)
            ->delete(route('onboarding.destroy', $candidateCompanyB));

        $response->assertNotFound();
        $this->assertDatabaseHas('candidates', [
            'id' => $candidateCompanyB->id,
            'deleted_at' => null,
        ]);
    }

    public function test_company_admin_can_grant_and_revoke_delete_onboarding_permission_via_role_management(): void
    {
        $candidate = $this->createCandidate($this->companyA, 'pending');

        // 1. Initially restrictedUser cannot delete (403)
        $this->actingAs($this->restrictedUser)
            ->delete(route('onboarding.destroy', $candidate))
            ->assertStatus(403);

        // 2. Company Admin grants 'onboarding.delete' to custom role
        $this->actingAs($this->companyAdminA)
            ->put(route('roles.update', $this->customRole), [
                'name' => 'Assistant HR',
                'description' => 'Updated with delete capability',
                'permissions' => ['onboarding.view', 'onboarding.create', 'onboarding.delete'],
            ])
            ->assertRedirect(route('roles.index'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 3. Now restrictedUser has the permission and can delete
        $this->actingAs($this->restrictedUser)
            ->delete(route('onboarding.destroy', $candidate))
            ->assertRedirect(route('onboarding.index'));

        $this->assertSoftDeleted('candidates', ['id' => $candidate->id]);

        // 4. Company Admin revokes 'onboarding.delete'
        $this->actingAs($this->companyAdminA)
            ->put(route('roles.update', $this->customRole), [
                'name' => 'Assistant HR',
                'description' => 'Revoked delete capability',
                'permissions' => ['onboarding.view', 'onboarding.create'],
            ])
            ->assertRedirect(route('roles.index'));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 5. Another candidate: restrictedUser is blocked again (403)
        $cand2 = $this->createCandidate($this->companyA, 'pending');
        $this->actingAs($this->restrictedUser)
            ->delete(route('onboarding.destroy', $cand2))
            ->assertStatus(403);
    }

    public function test_deleted_candidate_does_not_appear_in_onboarding_list_or_counts_or_exports(): void
    {
        $candidate = $this->createCandidate($this->companyA, 'submitted');
        $uniqueName = $candidate->first_name.' '.$candidate->last_name;

        // Verify visible before deletion
        $resBefore = $this->actingAs($this->companyAdminA)->get(route('onboarding.index'));
        $resBefore->assertSee($uniqueName);

        // Delete candidate
        $delResponse = $this->actingAs($this->companyAdminA)->delete(route('onboarding.destroy', $candidate));
        $delResponse->assertRedirect(route('onboarding.index'));
        $delResponse->assertSessionHas('success');

        // Verify soft-deleted in DB
        $this->assertSoftDeleted('candidates', ['id' => $candidate->id]);

        // Verify NOT visible in listing table after deletion (candidate row, show link, and ID tag gone)
        $candTag = '#CAND-'.str_pad((string) $candidate->id, 4, '0', STR_PAD_LEFT);
        $resAfter = $this->actingAs($this->companyAdminA)->get(route('onboarding.index'));
        $resAfter->assertDontSee($candTag);
        $resAfter->assertDontSee(route('onboarding.show', $candidate));

        // After flash message expires on fresh visit, name is completely absent
        $resSubsequent = $this->actingAs($this->companyAdminA)->flushSession()->get(route('onboarding.index'));
        $resSubsequent->assertDontSee($uniqueName);

        // Verify NOT exported
        $exportRes = $this->actingAs($this->companyAdminA)->get(route('onboarding.export', ['format' => 'csv']));
        $this->assertStringNotContainsString($candidate->email, $exportRes->streamedContent());
    }

    public function test_deleted_by_field_is_hidden_from_serialization(): void
    {
        $candidate = $this->createCandidate($this->companyA, 'pending');
        $candidate->deleted_by = $this->companyAdminA->id;
        $candidate->save();

        $serialized = $candidate->toArray();
        $this->assertArrayNotHasKey('deleted_by', $serialized, 'deleted_by must be hidden from serialized output.');

        $json = $candidate->toJson();
        $this->assertStringNotContainsString('"deleted_by"', $json, 'deleted_by must not appear in JSON output.');
    }
}
