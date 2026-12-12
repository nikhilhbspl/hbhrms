<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CompanyTenantMastersPermissionTest extends TestCase
{
    use RefreshDatabase;

    private Company $saparito;

    private Company $aripl;

    private User $superAdmin;

    private User $saparitoAdmin;

    private User $ariplAdmin;

    private User $saparitoHr;

    private Department $saparitoHrDept;

    private Department $ariplOpsDept;

    protected function setUp(): void
    {
        parent::setUp();

        // Flush Spatie permission memory cache
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Get or Create Saparito Company
        $this->saparito = Company::firstOrCreate(
            ['slug' => 'saparito-hospitality-services'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'subdomain' => 'saparito',
                'official_email' => 'admin@saparito.com',
                'is_active' => true,
            ]
        );

        // 2. Get or Create aRIPL Company
        $this->aripl = Company::firstOrCreate(
            ['slug' => 'aripl'],
            [
                'name' => 'aRIPL',
                'subdomain' => 'aripl',
                'official_email' => 'admin@aripl.com',
                'is_active' => true,
            ]
        );

        // Ensure roles & permissions are provisioned
        $rolePermissionService = app(RolePermissionService::class);
        $rolePermissionService->provisionCompanyRoles($this->saparito);
        $rolePermissionService->provisionCompanyRoles($this->aripl);

        // 3. Create Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Global Super Admin',
            'email' => 'superadmin@highbrowhr.internal',
            'role' => 'super_admin',
            'company_id' => null,
            'is_active' => true,
        ]);

        // 4. Create Saparito Departments
        $this->saparitoHrDept = Department::firstOrCreate(
            ['company_id' => $this->saparito->id, 'name' => 'Human Resources'],
            [
                'code' => 'HR',
                'description' => 'Saparito HR Division',
                'is_active' => true,
            ]
        );

        // 5. Create aRIPL Department
        $this->ariplOpsDept = Department::firstOrCreate(
            ['company_id' => $this->aripl->id, 'name' => 'Operations'],
            [
                'code' => 'OPS',
                'description' => 'aRIPL Operations Division',
                'is_active' => true,
            ]
        );

        // 6. Create Saparito Tenant Admin
        $this->saparitoAdmin = User::factory()->create([
            'name' => 'Saparito Admin',
            'email' => 'admin@saparito.com',
            'role' => 'admin',
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoHrDept->id,
            'is_active' => true,
        ]);

        // 7. Create aRIPL Tenant Admin
        $this->ariplAdmin = User::factory()->create([
            'name' => 'aRIPL Admin',
            'email' => 'admin@aripl.com',
            'role' => 'admin',
            'company_id' => $this->aripl->id,
            'department_id' => $this->ariplOpsDept->id,
            'is_active' => true,
        ]);

        // 8. Create Saparito HR Manager
        $this->saparitoHr = User::factory()->create([
            'name' => 'Saparito HR User',
            'email' => 'hr@saparito.com',
            'role' => 'hr_manager',
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoHrDept->id,
            'is_active' => true,
        ]);

        // Ensure roles & permissions are registered with proper team IDs
        $rolePermissionService->syncLegacyRole($this->saparitoAdmin);
        $rolePermissionService->syncLegacyRole($this->ariplAdmin);
        $rolePermissionService->syncLegacyRole($this->saparitoHr);
    }

    /**
     * Test 1: Saparito Tenant Admin sees only Saparito users, roles, departments.
     */
    public function test_tenant_admin_isolation_in_listings(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // User Master Listing
        $userResponse = $this->get(route('users.index'));
        $userResponse->assertOk();
        $userResponse->assertSee('Saparito Admin');
        $userResponse->assertSee('Saparito HR User');
        $userResponse->assertDontSee('aRIPL Admin');

        // Department Master Listing
        $deptResponse = $this->get(route('departments.index'));
        $deptResponse->assertOk();
        $deptResponse->assertSee('Human Resources');
        $deptResponse->assertDontSee('aRIPL Operations Division');

        // Role Master Listing
        $roleResponse = $this->get(route('roles.index'));
        $roleResponse->assertOk();
        $roleResponse->assertSee('Tenant Admin');
        $roleResponse->assertSee('HR Manager');
    }

    /**
     * Test 2: Saparito Tenant Admin cannot view or edit an aRIPL User (Strict cross-tenant 403).
     */
    public function test_cross_tenant_user_access_is_forbidden(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // Cannot view aRIPL user
        $this->get(route('users.show', $this->ariplAdmin))
            ->assertForbidden();

        // Cannot edit aRIPL user
        $this->get(route('users.edit', $this->ariplAdmin))
            ->assertForbidden();

        // Cannot update aRIPL user
        $this->put(route('users.update', $this->ariplAdmin), [
            'name' => 'Hacked Name',
            'email' => 'hacked@aripl.com',
        ])->assertForbidden();

        // Cannot toggle status of aRIPL user
        $this->patch(route('users.status.toggle', $this->ariplAdmin))
            ->assertForbidden();

        // Cannot reset password of aRIPL user
        $this->post(route('users.password.reset', $this->ariplAdmin), [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertForbidden();

        // Cannot delete aRIPL user
        $this->delete(route('users.destroy', $this->ariplAdmin))
            ->assertForbidden();
    }

    /**
     * Test 3: Saparito Tenant Admin cannot access or modify an aRIPL Department.
     */
    public function test_cross_tenant_department_access_is_forbidden(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // Cannot view aRIPL department
        $this->get(route('departments.show', $this->ariplOpsDept))
            ->assertNotFound();

        // Cannot edit aRIPL department
        $this->get(route('departments.edit', $this->ariplOpsDept))
            ->assertNotFound();

        // Cannot update aRIPL department
        $this->put(route('departments.update', $this->ariplOpsDept), [
            'name' => 'Renamed Dept',
        ])->assertNotFound();

        // Cannot toggle status of aRIPL department
        $this->patch(route('departments.status.toggle', $this->ariplOpsDept))
            ->assertNotFound();

        // Cannot delete aRIPL department
        $this->delete(route('departments.destroy', $this->ariplOpsDept))
            ->assertNotFound();
    }

    /**
     * Test 4: Saparito Tenant Admin cannot access or modify an aRIPL Role.
     */
    public function test_roles_are_globally_accessible_across_tenants(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $role = Role::global()->where('name', 'HR Manager')->firstOrFail();

        // Can view global role
        $this->get(route('roles.show', $role))
            ->assertOk();

        // Can edit global role
        $this->get(route('roles.edit', $role))
            ->assertOk();

        // aRIPL admin can also access the same centralized role
        $this->actingAs($this->ariplAdmin);
        $this->get(route('roles.show', $role))
            ->assertOk();
    }

    /**
     * Test 5: Tenant Admin can create a new user with role and department within their company.
     */
    public function test_tenant_admin_can_create_user(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $hrRole = Role::forCompany($this->saparito->id)->where('name', 'HR Manager')->firstOrFail();

        $response = $this->post(route('users.store'), [
            'name' => 'Anand Kumar',
            'email' => 'anand@saparito.com',
            'phone' => '9876543210',
            'password' => 'secret123',
            'role_id' => $hrRole->id,
            'department_id' => $this->saparitoHrDept->id,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Anand Kumar',
            'email' => 'anand@saparito.com',
            'company_id' => $this->saparito->id,
            'department_id' => $this->saparitoHrDept->id,
            'is_active' => 1,
        ]);

        $createdUser = User::where('email', 'anand@saparito.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $createdUser->password));
    }

    /**
     * Test 6: User email must be unique across the application.
     */
    public function test_user_email_must_be_unique(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $response = $this->post(route('users.store'), [
            'name' => 'Duplicate User',
            'email' => 'admin@saparito.com', // Already taken
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    /**
     * Test 7: Tenant Admin cannot deactivate or delete their own account (Self-lockout safeguard).
     */
    public function test_tenant_admin_cannot_deactivate_or_delete_self(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // Attempt to toggle status on self - forbidden at policy level
        $toggleResponse = $this->patch(route('users.status.toggle', $this->saparitoAdmin));
        $toggleResponse->assertForbidden();
        $this->saparitoAdmin->refresh();
        $this->assertTrue($this->saparitoAdmin->is_active);

        // Attempt to delete self - forbidden at policy level
        $deleteResponse = $this->delete(route('users.destroy', $this->saparitoAdmin));
        $deleteResponse->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $this->saparitoAdmin->id]);
    }

    /**
     * Test 8: Tenant Admin can reset another user's password.
     */
    public function test_tenant_admin_can_reset_another_user_password(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $response = $this->post(route('users.password.reset', $this->saparitoHr), [
            'new_password' => 'newSecretPass!2026',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->saparitoHr->refresh();
        $this->assertTrue(Hash::check('newSecretPass!2026', $this->saparitoHr->password));
    }

    /**
     * Test 9: Tenant Admin can create a new role, assign permissions, and assign to user.
     */
    public function test_tenant_admin_can_create_role_with_permissions(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $response = $this->post(route('roles.store'), [
            'name' => 'Recruitment Officer',
            'description' => 'Handles onboarding and applicant verification',
            'permissions' => [
                'dashboard.view',
                'onboarding.view',
                'onboarding.create',
            ],
        ]);

        $response->assertRedirect(route('roles.index'));
        $response->assertSessionHas('success');

        $role = Role::global()->where('name', 'Recruitment Officer')->firstOrFail();
        $this->assertEquals('Recruitment Officer', $role->name);
        $this->assertNull($role->company_id);
        $this->assertFalse((bool) $role->is_system);

        // Check permissions attached
        setPermissionsTeamId($this->saparito->id);
        $this->assertTrue($role->hasPermissionTo('dashboard.view'));
        $this->assertTrue($role->hasPermissionTo('onboarding.create'));
        $this->assertFalse($role->hasPermissionTo('users.view'));
    }

    /**
     * Test 10: Tenant Admin cannot delete a system role or a role with assigned users.
     */
    public function test_role_deletion_constraints(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // 1. Attempt to delete system role (Tenant Admin) - forbidden at policy level
        $systemRole = Role::forCompany($this->saparito->id)->where('is_system', true)->firstOrFail();
        $this->delete(route('roles.destroy', $systemRole))
            ->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);

        // 2. Create custom role and assign a user to it
        setPermissionsTeamId($this->saparito->id);
        $customRole = Role::create([
            'name' => 'Auditor',
            'guard_name' => 'web',
            'company_id' => $this->saparito->id,
            'is_system' => false,
        ]);

        $auditorUser = User::factory()->create([
            'name' => 'Auditor User',
            'email' => 'auditor@saparito.com',
            'company_id' => $this->saparito->id,
            'role' => 'auditor',
        ]);
        $auditorUser->assignRole($customRole);

        // Attempt to delete custom role that has an assigned user - forbidden at policy level
        $this->delete(route('roles.destroy', $customRole))
            ->assertForbidden();
        $this->assertDatabaseHas('roles', ['id' => $customRole->id]);

        // Remove assigned user, then deletion should succeed
        $auditorUser->removeRole($customRole);
        $this->delete(route('roles.destroy', $customRole))
            ->assertRedirect(route('roles.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    /**
     * Test 11: Tenant Admin cannot modify Super Admin role or its permissions.
     */
    public function test_tenant_admin_cannot_modify_super_admin_role(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $superAdminRole = Role::firstOrCreate(
            ['name' => 'Super Admin', 'guard_name' => 'web'],
            ['company_id' => null, 'is_system' => true, 'description' => 'Global Platform Super Administrator']
        );

        $this->get(route('roles.edit', $superAdminRole))->assertForbidden();

        $this->put(route('roles.update', $superAdminRole), [
            'name' => 'Renamed Super Admin',
        ])->assertForbidden();

        $this->put(route('permissions.update', $superAdminRole), [
            'permissions' => ['dashboard.view'],
        ])->assertForbidden();

        $this->delete(route('roles.destroy', $superAdminRole))->assertForbidden();
    }

    /**
     * Test 12: Tenant Admin can update permissions of a role via Permission Management module.
     */
    public function test_tenant_admin_can_update_role_permissions(): void
    {
        $this->actingAs($this->saparitoAdmin);

        $hrRole = Role::forCompany($this->saparito->id)->where('name', 'HR Manager')->firstOrFail();

        $response = $this->put(route('permissions.update', $hrRole), [
            'permissions' => [
                'dashboard.view',
                'onboarding.view',
                'onboarding.create',
                'onboarding.edit',
            ],
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        setPermissionsTeamId($this->saparito->id);
        $hrRole->refresh();
        $this->assertTrue($hrRole->hasPermissionTo('onboarding.edit'));
        $this->assertFalse($hrRole->hasPermissionTo('users.view'));
    }

    /**
     * Test 13: Tenant Admin can create, edit, and toggle active status on Department.
     */
    public function test_department_crud_and_status_toggle(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // Create Department
        $createResponse = $this->post(route('departments.store'), [
            'name' => 'Quality & Auditing',
            'code' => 'QA',
            'description' => 'Quality assurance and hygiene protocols',
            'is_active' => '1',
        ]);
        $createResponse->assertRedirect(route('departments.index'));
        $createResponse->assertSessionHas('success');

        $dept = Department::where('name', 'Quality & Auditing')->where('company_id', $this->saparito->id)->firstOrFail();
        $this->assertEquals('QA', $dept->code);
        $this->assertTrue($dept->is_active);

        // Edit Department
        $updateResponse = $this->put(route('departments.update', $dept), [
            'name' => 'Quality Assurance & Safety',
            'code' => 'QAS',
            'description' => 'Updated QA scope description',
            'is_active' => '1',
        ]);
        $updateResponse->assertRedirect(route('departments.index'));
        $dept->refresh();
        $this->assertEquals('Quality Assurance & Safety', $dept->name);
        $this->assertEquals('QAS', $dept->code);

        // Toggle Status
        $toggleResponse = $this->patch(route('departments.status.toggle', $dept));
        $toggleResponse->assertRedirect();
        $dept->refresh();
        $this->assertFalse($dept->is_active);

        $toggleResponse2 = $this->patch(route('departments.status.toggle', $dept));
        $toggleResponse2->assertRedirect();
        $dept->refresh();
        $this->assertTrue($dept->is_active);
    }

    /**
     * Test 14: Department cannot be deleted if assigned to users, employees, or candidates.
     */
    public function test_department_deletion_safeguards(): void
    {
        $this->actingAs($this->saparitoAdmin);

        // 1. Department has assigned user ($saparitoAdmin & $saparitoHr belong to $saparitoHrDept) - forbidden at policy level
        $responseWithUser = $this->delete(route('departments.destroy', $this->saparitoHrDept));
        $responseWithUser->assertForbidden();
        $this->assertDatabaseHas('departments', ['id' => $this->saparitoHrDept->id]);

        // 2. Create clean department
        $cleanDept = Department::create([
            'company_id' => $this->saparito->id,
            'name' => 'Temporary Fleet',
            'code' => 'FLEET',
            'is_active' => true,
        ]);

        // Assign an employee
        $employee = Employee::create([
            'company_id' => $this->saparito->id,
            'department_id' => $cleanDept->id,
            'first_name' => 'Staff',
            'last_name' => 'Member',
            'official_email' => 'staff@saparito.com',
            'mobile' => '9999999999',
            'employee_code' => 'EMP-0099',
            'date_of_joining' => now()->toDateString(),
            'ctc' => 500000,
        ]);

        // Attempt to delete department with assigned employee - forbidden at policy level
        $responseWithEmployee = $this->delete(route('departments.destroy', $cleanDept));
        $responseWithEmployee->assertForbidden();
        $this->assertDatabaseHas('departments', ['id' => $cleanDept->id]);

        // Remove employee association
        $employee->delete();

        // Now deletion should succeed
        $deleteClean = $this->delete(route('departments.destroy', $cleanDept));
        $deleteClean->assertRedirect(route('departments.index'));
        $deleteClean->assertSessionHas('success');
        $this->assertDatabaseMissing('departments', ['id' => $cleanDept->id]);
    }

    /**
     * Test 15: HR Manager without permissions cannot access Masters and sidebar hides them.
     */
    public function test_hr_manager_without_permission_is_forbidden_and_sidebar_hidden(): void
    {
        $this->actingAs($this->saparitoHr);

        // HTTP access must return 403 Forbidden
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('roles.index'))->assertForbidden();
        $this->get(route('departments.index'))->assertForbidden();
        $this->get(route('permissions.index'))->assertForbidden();

        // Sidebar on dashboard must not contain Master links
        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertDontSee('User Master');
        $dashboardResponse->assertDontSee('Role Master');
        $dashboardResponse->assertDontSee('Permission Management');
        $dashboardResponse->assertDontSee('Department Master');
    }

    /**
     * Test 16: Super Admin has global authority to view and manage all companies.
     */
    public function test_super_admin_has_global_access(): void
    {
        $this->actingAs($this->superAdmin);

        // Can access User Master and sees users across all companies
        $userResponse = $this->get(route('users.index'));
        $userResponse->assertOk();
        $userResponse->assertSee('Saparito Admin');
        $userResponse->assertSee('aRIPL Admin');

        // Can access Department Master and search across all departments
        $deptResponseSaparito = $this->get(route('departments.index', ['search' => 'Human Resources']));
        $deptResponseSaparito->assertOk();
        $deptResponseSaparito->assertSee('Human Resources');

        $deptResponseAripl = $this->get(route('departments.index', ['search' => 'Operations']));
        $deptResponseAripl->assertOk();
        $deptResponseAripl->assertSee('Operations');

        // Can access Role Master
        $roleResponse = $this->get(route('roles.index'));
        $roleResponse->assertOk();

        // Can access Permission Management
        $permResponse = $this->get(route('permissions.index'));
        $permResponse->assertOk();
    }

    /**
     * Test 17: HR Manager with Role Management View-only permission sees Role Management (without Permission Management), while mutations & permissions URL remain forbidden.
     */
    public function test_hr_manager_with_roles_view_only_sees_role_management_menu_and_cannot_mutate(): void
    {
        $hrRole = Role::where('name', 'HR Manager')->firstOrFail();
        $hrRole->givePermissionTo('roles.view');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->saparitoHr);

        $dashboard = $this->get(route('dashboard'));
        $dashboard->assertOk()
            ->assertSee('Role Management')
            ->assertSee('Role Master')
            ->assertDontSee('Permission Management');

        $rolesIndex = $this->get(route('roles.index'));
        $rolesIndex->assertOk()
            ->assertDontSee('Create Role')
            ->assertDontSee('Permission Matrix');

        $this->get(route('permissions.index'))->assertForbidden();
        $this->get(route('roles.create'))->assertForbidden();
        $this->post(route('roles.store'), ['name' => 'Blocked Custom Role'])->assertForbidden();
        $this->get(route('roles.edit', $hrRole))->assertForbidden();
        $this->put(route('permissions.update', $hrRole), ['permissions' => ['dashboard.view']])->assertForbidden();
        $this->delete(route('roles.destroy', $hrRole))->assertForbidden();
    }

    /**
     * Test 18: HR Manager with Role Management View, Create, Edit, and Delete permissions sees Role Management (not Permission Management) and manages custom roles.
     */
    public function test_hr_manager_with_full_role_management_permissions_sees_sidebar_and_crud_actions(): void
    {
        $hrRole = Role::where('name', 'HR Manager')->firstOrFail();
        $hrRole->givePermissionTo(['roles.view', 'roles.create', 'roles.edit', 'roles.delete']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->saparitoHr);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Role Management')
            ->assertSee('Role Master')
            ->assertDontSee('Permission Management');

        $this->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Create Role');

        // Create custom role
        $this->post(route('roles.store'), [
            'name' => 'HR Coordinator Custom',
            'description' => 'Created by HR Manager',
            'permissions' => ['dashboard.view', 'employees.view'],
        ])->assertRedirect(route('roles.index'));

        $customRole = Role::where('name', 'HR Coordinator Custom')->firstOrFail();

        // Edit custom role & update permissions
        $this->get(route('roles.edit', $customRole))->assertOk();
        $this->put(route('roles.update', $customRole), [
            'name' => 'HR Coordinator Updated',
            'description' => 'Updated by HR Manager',
            'permissions' => ['dashboard.view', 'employees.view', 'onboarding.view'],
        ])->assertRedirect(route('roles.index'));

        $customRole->refresh();
        $this->assertSame('HR Coordinator Updated', $customRole->name);
        $this->assertTrue($customRole->hasPermissionTo('onboarding.view'));

        // Delete unassigned custom role
        $this->delete(route('roles.destroy', $customRole))
            ->assertRedirect(route('roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    /**
     * Test 19: Permission Management is an independent top-level menu controlled solely by permissions.view and permissions.edit.
     */
    public function test_permission_management_menu_and_actions_require_dedicated_permissions(): void
    {
        $hrRole = Role::where('name', 'HR Manager')->firstOrFail();
        app(RolePermissionService::class)->syncPermissionsCatalog();

        // Grant only permissions.view (without roles.view or permissions.edit)
        $hrRole->givePermissionTo('permissions.view');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($this->saparitoHr);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Permission Management')
            ->assertDontSee('Role Management');

        $this->get(route('roles.index'))->assertForbidden();

        $this->get(route('permissions.index'))
            ->assertOk()
            ->assertDontSee('Save Permissions for');

        $this->put(route('permissions.update', $hrRole), ['permissions' => ['dashboard.view', 'permissions.view']])
            ->assertForbidden();

        // Grant permissions.edit as well -> can save permissions
        $hrRole->givePermissionTo('permissions.edit');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->get(route('permissions.index'))
            ->assertOk()
            ->assertSee('Save Permissions for');

        $this->put(route('permissions.update', $hrRole), [
            'permissions' => ['dashboard.view', 'permissions.view', 'permissions.edit', 'employees.view'],
        ])->assertRedirect(route('permissions.index', ['role_id' => $hrRole->id]));

        $this->assertTrue($hrRole->fresh()->hasPermissionTo('employees.view'));
    }
}
