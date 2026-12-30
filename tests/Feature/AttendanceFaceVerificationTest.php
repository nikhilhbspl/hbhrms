<?php

namespace Tests\Feature;

use App\Models\AttendancePunch;
use App\Models\AttendanceRecord;
use App\Models\Company;
use App\Models\CompanyLocation;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeFaceProfile;
use App\Models\EmployeeShift;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AttendanceFaceVerificationTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private Location $office;

    private EmployeeShift $shift;

    private Employee $employee;

    private User $kioskUser;

    private User $hrAdmin;

    private string $validLivePhoto;

    private string $spoofPhoto;

    private string $mismatchPhoto;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Storage::fake('local');

        config(['face_verification.simulation_mode' => true]);

        // Base 64 test fixtures for simulation
        $this->validLivePhoto = 'data:image/jpeg;base64,'.base64_encode('live_face_clear_portrait_test_sample');
        $this->spoofPhoto = 'data:image/jpeg;base64,'.base64_encode('paper_printed_photo_spoof_sample');
        $this->mismatchPhoto = 'data:image/jpeg;base64,'.base64_encode('different_stranger_face_mismatch_sample');

        $this->company = Company::firstOrCreate(
            ['subdomain' => 'saparito'],
            [
                'name' => 'SAPARITO HOSPITALITY SERVICES',
                'slug' => 'saparito-hospitality-services',
                'official_email' => 'admin@saparito.in',
                'is_active' => true,
            ]
        );

        $this->office = Location::create([
            'name' => 'Corporate Head Office',
            'code' => 'CHO-PN-01',
            'location_type' => 'office',
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
            'geofence_radius_meters' => 150,
            'is_active' => true,
        ]);

        CompanyLocation::create([
            'company_id' => $this->company->id,
            'location_id' => $this->office->id,
            'is_primary' => true,
        ]);

        $dept = Department::create([
            'company_id' => $this->company->id,
            'name' => 'Human Resources',
        ]);

        $role = Role::create([
            'company_id' => $this->company->id,
            'name' => 'HR Operations Specialist',
        ]);

        $this->shift = EmployeeShift::create([
            'company_id' => $this->company->id,
            'location_id' => $this->office->id,
            'name' => 'General Operations Shift',
            'code' => 'GEN-01',
            'start_time' => '09:00:00',
            'end_time' => '18:00:00',
            'grace_period_minutes' => 15,
            'break_duration_minutes' => 60,
            'full_day_hours' => 8.0,
            'half_day_hours' => 4.5,
            'is_overnight' => false,
            'is_active' => true,
        ]);

        $this->kioskUser = User::create([
            'company_id' => $this->company->id,
            'department_id' => $dept->id,
            'name' => 'Rajesh Sharma',
            'email' => 'rajesh.sharma.kiosk@example.com',
            'employee_code' => 'SHS-0088',
            'password' => Hash::make('Secret@123'),
            'role' => 'employee',
            'must_change_password' => false,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'company_id' => $this->company->id,
            'user_id' => $this->kioskUser->id,
            'location_id' => $this->office->id,
            'department_id' => $dept->id,
            'role_id' => $role->id,
            'employee_code' => 'SHS-0088',
            'first_name' => 'Rajesh',
            'last_name' => 'Sharma',
            'date_of_birth' => '1994-06-12',
            'gender' => 'Male',
            'official_email' => 'rajesh.sharma@example.com',
            'mobile' => '9820098200',
            'date_of_joining' => '2026-01-10',
            'employment_status' => 'active',
            'ctc' => 550000.00,
        ]);

        $roleService = app(RolePermissionService::class);
        $roleService->syncPermissionsCatalog();
        $roleService->provisionCompanyRoles($this->company);

        $this->hrAdmin = User::factory()->create([
            'name' => 'Jaya Jaiswal (HR)',
            'email' => 'hr@saparito.in',
            'company_id' => $this->company->id,
            'role' => 'hr_manager',
            'is_active' => true,
        ]);
        $roleService->syncLegacyRole($this->hrAdmin);
        $roleService->syncLegacyRole($this->kioskUser);
    }

    /**
     * Helper to establish employee session on desktop kiosk.
     */
    private function establishKioskSession(): void
    {
        session([
            'kiosk_employee_id' => $this->employee->id,
            'kiosk_user_id' => $this->kioskUser->id,
            'kiosk_login_at' => Carbon::now()->toIso8601String(),
        ]);
    }

    /**
     * Helper to enroll an active face profile for employee.
     */
    private function enrollFaceProfile(): EmployeeFaceProfile
    {
        $profile = new EmployeeFaceProfile([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'model_version' => 'insightface_arcface_r100',
            'quality_score' => 0.95,
            'is_active' => true,
            'registered_by' => $this->hrAdmin->id,
            'registered_at' => Carbon::now(),
        ]);
        $profile->setDecryptedEmbedding(array_fill(0, 512, 0.044));
        $profile->save();

        return $profile;
    }

    /**
     * Scenario 1: Employee without registered face profile is BLOCKED from Check In.
     */
    public function test_check_in_blocked_when_employee_has_no_face_profile(): void
    {
        $this->establishKioskSession();

        $this->assertFalse($this->employee->hasActiveFaceProfile());

        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'error_code' => 'face_not_registered',
        ]);
        $this->assertStringContainsString('Face not registered', $response->json('message'));

        // Zero attendance records or punches created
        $this->assertDatabaseCount('attendance_records', 0);
        $this->assertDatabaseCount('attendance_punches', 0);

        // Verification attempt logged as not_registered
        $this->assertDatabaseHas('attendance_face_verification_logs', [
            'employee_id' => $this->employee->id,
            'punch_type' => 'check_in',
            'verification_status' => 'not_registered',
        ]);
    }

    /**
     * Scenario 2: Employee without registered face profile is BLOCKED from Check Out.
     */
    public function test_check_out_blocked_when_employee_has_no_face_profile(): void
    {
        $this->establishKioskSession();

        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_out',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'error_code' => 'face_not_registered',
        ]);

        $this->assertDatabaseCount('attendance_records', 0);
    }

    /**
     * Scenario 3: HR/Admin can register employee face via webcam with AES-256 encrypted vector.
     */
    public function test_face_registration_via_webcam_enrolls_encrypted_profile_and_logs_audit(): void
    {
        $this->actingAs($this->hrAdmin);

        $response = $this->postJson(route('employees.face.register', $this->employee), [
            'image_base64' => $this->validLivePhoto,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Profile created and active
        $profile = EmployeeFaceProfile::where('employee_id', $this->employee->id)->where('is_active', true)->first();
        $this->assertNotNull($profile);
        $this->assertEquals(0.96, $profile->quality_score);

        // Biometric embedding is encrypted, not raw plaintext
        $this->assertNotEquals('[]', $profile->encrypted_embedding);
        $this->assertFalse(str_contains($profile->encrypted_embedding, '0.044'));

        // Decrypted embedding returns 512-d array
        $decrypted = $profile->getDecryptedEmbedding();
        $this->assertIsArray($decrypted);
        $this->assertCount(512, $decrypted);

        // Audit log recorded
        $this->assertDatabaseHas('attendance_face_verification_logs', [
            'employee_id' => $this->employee->id,
            'punch_type' => 'registration',
            'verification_status' => 'success',
            'is_liveness_verified' => true,
        ]);
    }

    /**
     * Scenario 4: Correct employee face allows Check In and creates attendance record + punch.
     */
    public function test_check_in_allowed_when_face_matches_and_liveness_passes(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        // Check AttendanceRecord
        $record = AttendanceRecord::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($record);
        $this->assertNotNull($record->check_in_at);
        $this->assertEquals('verified', $record->face_verification_status);
        $this->assertNotNull($record->face_verified_at);
        $this->assertEquals('verified', $record->verification_status);

        // Check AttendancePunch
        $punch = AttendancePunch::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($punch);
        $this->assertTrue((bool) $punch->is_face_verified);
        $this->assertGreaterThanOrEqual(0.60, (float) $punch->face_similarity_score);

        // Verification log updated with record and punch IDs
        $this->assertDatabaseHas('attendance_face_verification_logs', [
            'employee_id' => $this->employee->id,
            'punch_type' => 'check_in',
            'verification_status' => 'success',
            'attendance_record_id' => $record->id,
            'attendance_punch_id' => $punch->id,
            'is_liveness_verified' => true,
        ]);
    }

    /**
     * Scenario 5: Check-in succeeds using normal face capture without eye-blink or liveness rejection.
     */
    public function test_check_in_proceeds_with_normal_capture_without_eye_blink_or_liveness_check(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->spoofPhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'employee_id' => $this->employee->id,
            'face_verification_status' => 'verified',
        ]);
        $this->assertDatabaseCount('attendance_punches', 1);
    }

    /**
     * Scenario 6: Different employee face (mismatch below threshold) is BLOCKED.
     */
    public function test_check_in_blocked_when_different_face_mismatches_template(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->mismatchPhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'error_code' => 'face_mismatch',
        ]);
        $this->assertStringContainsString('does not match registered employee profile', $response->json('message'));

        $this->assertDatabaseCount('attendance_records', 0);

        $this->assertDatabaseHas('attendance_face_verification_logs', [
            'employee_id' => $this->employee->id,
            'punch_type' => 'check_in',
            'verification_status' => 'face_mismatch',
        ]);
    }

    /**
     * Scenario 7: Correct employee face allows Check Out.
     */
    public function test_check_out_allowed_when_face_matches(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        // 1. First check in
        $inRes = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);
        $inRes->assertStatus(200);

        // 2. Check out with matching face
        Carbon::setTestNow(Carbon::now()->addHours(8));

        $outRes = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_out',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $outRes->assertStatus(200);
        $outRes->assertJson([
            'success' => true,
        ]);

        $record = AttendanceRecord::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($record->check_out_at);
        $this->assertEquals('verified', $record->face_verification_status);
        $this->assertDatabaseCount('attendance_punches', 2);
    }

    /**
     * Scenario 8: HR can deactivate face profile with mandatory reason; punches are blocked afterwards.
     */
    public function test_face_deactivation_disables_profile_with_mandatory_audit_reason_and_subsequently_blocks_punch(): void
    {
        $this->enrollFaceProfile();
        $this->actingAs($this->hrAdmin);

        // Attempt deactivation without reason fails validation
        $failRes = $this->postJson(route('employees.face.deactivate', $this->employee), [
            'reason' => 'abc', // < 5 chars
        ]);
        $failRes->assertStatus(422);

        // Deactivation with proper reason
        $deactRes = $this->postJson(route('employees.face.deactivate', $this->employee), [
            'reason' => 'Employee requested facial re-registration due to beard shaving',
        ]);
        $deactRes->assertStatus(200);
        $deactRes->assertJson(['success' => true]);

        // Profile is no longer active
        $this->assertFalse($this->employee->fresh()->hasActiveFaceProfile());
        $this->assertDatabaseHas('employee_face_profiles', [
            'employee_id' => $this->employee->id,
            'is_active' => false,
            'deactivated_by' => $this->hrAdmin->id,
            'deactivation_reason' => 'Employee requested facial re-registration due to beard shaving',
        ]);

        // Subsequent punch attempt blocked
        $this->establishKioskSession();
        $punchRes = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);
        $punchRes->assertStatus(422);
        $punchRes->assertJson(['error_code' => 'face_not_registered']);
    }

    /**
     * Scenario 9: Face verification history endpoint returns audit trail.
     */
    public function test_face_history_endpoint_returns_audit_trail_and_status(): void
    {
        $this->enrollFaceProfile();
        $this->actingAs($this->hrAdmin);

        $response = $this->getJson(route('employees.face.history', $this->employee));
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'is_registered' => true,
        ]);
        $this->assertNotEmpty($response->json('profile'));
    }

    /**
     * Scenario 10: Dual Verification Gate — Face Verified but Outside GPS Geofence records flag.
     */
    public function test_dual_verification_face_verified_with_geofence_flag_when_outside_radius(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        // Coordinates in Bangalore (outside Pune Head Office)
        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 12.9716000,
            'longitude' => 77.5946000,
        ]);

        $response->assertStatus(200);
        $record = AttendanceRecord::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($record);

        // Face is verified, but Location verification has Geofence Flag!
        $this->assertEquals('verified', $record->face_verification_status);
        $this->assertEquals('geofence_failed', $record->verification_status);
    }

    /**
     * Scenario 11: Eye-blink liveness challenge route is removed and kiosk view renders without blink prompts.
     */
    public function test_kiosk_eye_blink_challenge_route_and_ui_prompts_are_removed(): void
    {
        $this->assertFalse(Route::has('attendance.kiosk.challenge.init'));
        $this->assertNull(config('face_verification.liveness_threshold'));

        // Kiosk login screen renders show/hide password toggle icons cleanly
        $this->get(route('attendance.kiosk'))
            ->assertOk()
            ->assertSee('kiosk-login-password', false)
            ->assertSee('kiosk-current-password', false)
            ->assertSee('Show password', false)
            ->assertSee('Hide password', false);

        $this->establishKioskSession();

        $this->get(route('attendance.kiosk'))
            ->assertOk()
            ->assertDontSee('Eye blink verification failed')
            ->assertDontSee('Please blink your eyes')
            ->assertDontSee('Eye Blink Liveness Check');
    }

    /**
     * Scenario 12: Direct check-in and check-out succeed via normal face matching without eye-blink challenge.
     */
    public function test_direct_check_in_and_check_out_succeed_without_eye_blink_challenge(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        $checkIn = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $checkIn->assertStatus(200)->assertJson(['success' => true]);

        $checkOut = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_out',
            'photo_base64' => $this->validLivePhoto,
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $checkOut->assertStatus(200)->assertJson(['success' => true]);

        $record = AttendanceRecord::where('employee_id', $this->employee->id)->first();
        $this->assertNotNull($record);
        $this->assertNotNull($record->check_in_at);
        $this->assertNotNull($record->check_out_at);
        $this->assertEquals('verified', $record->face_verification_status);
        $this->assertEquals('verified', $record->verification_status);
    }

    /**
     * Scenario 13: Multi-frame payload backward compatibility still checks 1:1 face matching (rejects mismatch).
     */
    public function test_multi_frame_payload_still_enforces_face_matching_without_blink_requirement(): void
    {
        $this->enrollFaceProfile();
        $this->establishKioskSession();

        $response = $this->postJson(route('attendance.kiosk.punch'), [
            'punch_type' => 'check_in',
            'frames' => [
                $this->mismatchPhoto,
                $this->mismatchPhoto,
            ],
            'latitude' => 18.5679000,
            'longitude' => 73.9143000,
        ]);

        $response->assertStatus(422)->assertJson([
            'success' => false,
            'error_code' => 'face_mismatch',
        ]);
        $this->assertDatabaseMissing('attendance_records', [
            'employee_id' => $this->employee->id,
        ]);
    }

    /**
     * Scenario 10: Enrolled biometric face sample is shown on Employee Profile and served securely.
     */
    public function test_enrolled_biometric_face_photo_is_displayed_on_employee_profile_and_served_securely(): void
    {
        Storage::fake('local');
        $this->actingAs($this->hrAdmin);

        $registerRes = $this->postJson(route('employees.face.register', $this->employee), [
            'image_base64' => $this->validLivePhoto,
        ]);
        $registerRes->assertStatus(200)->assertJson(['success' => true]);

        $profile = EmployeeFaceProfile::where('employee_id', $this->employee->id)
            ->where('is_active', true)
            ->firstOrFail();

        $this->assertNotNull($profile->sample_photo_path);
        Storage::disk('local')->assertExists($profile->sample_photo_path);

        $showRes = $this->get(route('employees.show', $this->employee));
        $showRes->assertOk();
        $showRes->assertSee('Enrolled Biometric Face');
        $showRes->assertSee(route('employees.face.photo', $this->employee), false);

        $photoRes = $this->get(route('employees.face.photo', $this->employee));
        $photoRes->assertOk();
        $this->assertStringContainsString('image/jpeg', (string) $photoRes->headers->get('Content-Type'));

        $unauthorizedUser = User::factory()->create([
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        $unauthRes = $this->actingAs($unauthorizedUser)->get(route('employees.face.photo', $this->employee));
        $unauthRes->assertForbidden();
    }
}
