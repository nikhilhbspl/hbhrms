<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AttendanceKioskController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Display the shared desktop kiosk interface.
     */
    public function showKiosk(Request $request): View
    {
        $kioskEmployeeId = session('kiosk_employee_id');
        $employee = null;
        $todayRecord = null;
        $activeShift = null;

        if ($kioskEmployeeId) {
            $employee = Employee::with(['company', 'location', 'department', 'role'])
                ->find($kioskEmployeeId);

            if ($employee) {
                $todayDate = Carbon::today()->toDateString();
                $todayRecord = AttendanceRecord::where('company_id', $employee->company_id)
                    ->where('employee_id', $employee->id)
                    ->whereDate('attendance_date', $todayDate)
                    ->first();

                $activeShift = $employee->getShiftForDate();
            } else {
                session()->forget(['kiosk_employee_id', 'kiosk_user_id']);
            }
        }

        $recordData = [
            'has_checked_in' => (bool) ($todayRecord && $todayRecord->check_in_at),
            'has_checked_out' => (bool) ($todayRecord && $todayRecord->check_out_at),
            'check_in_time' => $todayRecord?->check_in_at ? $todayRecord->check_in_at->format('h:i A') : null,
            'check_out_time' => $todayRecord?->check_out_at ? $todayRecord->check_out_at->format('h:i A') : null,
            'attendance_status' => $todayRecord?->attendance_status ?? 'not_checked_in',
            'status_label' => $todayRecord?->check_out_at ? 'Checked Out' : ($todayRecord?->check_in_at ? 'Checked In' : 'Not Checked In'),
            'working_hours' => $todayRecord?->working_hours_formatted ?? '',
            'verification_status' => $todayRecord?->verification_status ?? '',
        ];

        $location = $employee?->location;
        if (! $location && $employee) {
            $location = Location::find($employee->company?->companyLocations()->where('is_primary', true)->value('location_id'))
                ?? Location::first();
        }

        $locationData = [
            'id' => $location?->id,
            'name' => $location?->name ?? 'Corporate Head Office',
            'latitude' => $location?->latitude ? (float) $location->latitude : null,
            'longitude' => $location?->longitude ? (float) $location->longitude : null,
            'radius' => $location?->geofence_radius_meters ? (int) $location->geofence_radius_meters : 100,
        ];

        $isFaceRegistered = $employee ? $employee->hasActiveFaceProfile() : false;

        return view('attendance.kiosk', [
            'employee' => $employee,
            'todayRecord' => $todayRecord,
            'recordData' => $recordData,
            'locationData' => $locationData,
            'activeShift' => $activeShift,
            'isFaceRegistered' => $isFaceRegistered,
            'serverTime' => Carbon::now()->format('h:i A'),
            'serverDate' => Carbon::now()->format('l, d F Y'),
        ]);
    }

    /**
     * Authenticate employee on kiosk using Employee Code & Password.
     */
    public function authenticate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_code' => 'required|string',
            'password' => 'required|string',
        ]);

        $code = strtoupper(trim($validated['employee_code']));

        // Find employee by employee_code
        $employee = Employee::with(['company', 'location', 'user'])
            ->where('employee_code', $code)
            ->first();

        if (! $employee || $employee->employment_status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Employee Code or account is inactive.',
            ], 422);
        }

        // Find user account
        $user = $employee->user ?? User::where('employee_code', $code)->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'No credentials configured for this employee code. Contact HR.',
            ], 422);
        }

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Incorrect password. Please try again.',
            ], 422);
        }

        // Check if mandatory first-time password change is required
        if ($user->must_change_password) {
            return response()->json([
                'success' => true,
                'must_change_password' => true,
                'employee_id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'employee_name' => $employee->full_name,
                'message' => 'First-time login: Please set a new personal password to continue.',
            ]);
        }

        // Establish kiosk session for this employee
        session([
            'kiosk_employee_id' => $employee->id,
            'kiosk_user_id' => $user->id,
            'kiosk_login_at' => Carbon::now()->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'must_change_password' => false,
            'redirect' => route('attendance.kiosk'),
            'message' => "Welcome back, {$employee->first_name}!",
        ]);
    }

    /**
     * Handle mandatory first-time password change on kiosk.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_code' => 'required|string',
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $code = strtoupper(trim($validated['employee_code']));
        $employee = Employee::where('employee_code', $code)->first();
        if (! $employee) {
            return response()->json(['success' => false, 'message' => 'Employee not found.'], 404);
        }

        $user = $employee->user ?? User::where('employee_code', $code)->first();
        if (! $user || ! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['success' => false, 'message' => 'Current password does not match.'], 422);
        }

        $user->update([
            'password' => Hash::make($validated['new_password']),
            'must_change_password' => false,
        ]);

        session([
            'kiosk_employee_id' => $employee->id,
            'kiosk_user_id' => $user->id,
            'kiosk_login_at' => Carbon::now()->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'redirect' => route('attendance.kiosk'),
            'message' => 'Password updated successfully! Welcome to your attendance dashboard.',
        ]);
    }

    /**
     * Initialize a dynamic randomized liveness challenge for active anti-spoofing verification.
     */
    public function initChallenge(Request $request): JsonResponse
    {
        $kioskEmployeeId = session('kiosk_employee_id');
        if (! $kioskEmployeeId) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please sign in with your employee code.',
                'redirect' => route('attendance.kiosk'),
            ], 401);
        }

        $employee = Employee::find($kioskEmployeeId);
        if (! $employee) {
            return response()->json(['success' => false, 'message' => 'Employee record not found.'], 404);
        }

        $punchType = $request->input('punch_type', 'check_in');
        $challenge = $this->attendanceService->generateLivenessChallenge($employee, $punchType);

        return response()->json([
            'success' => true,
            'challenge' => $challenge,
        ]);
    }

    /**
     * Process Check In or Check Out punch from the kiosk.
     */
    public function punch(Request $request): JsonResponse
    {
        $kioskEmployeeId = session('kiosk_employee_id');
        if (! $kioskEmployeeId) {
            return response()->json([
                'success' => false,
                'message' => 'Session expired. Please sign in with your employee code.',
                'redirect' => route('attendance.kiosk'),
            ], 401);
        }

        $employee = Employee::with(['company', 'location'])->find($kioskEmployeeId);
        if (! $employee) {
            return response()->json(['success' => false, 'message' => 'Employee record not found.'], 404);
        }

        $validated = $request->validate([
            'punch_type' => 'required|in:check_in,check_out',
            'photo_base64' => 'nullable|string',
            'frames' => 'nullable|array|min:2|max:5',
            'frames.*' => 'string',
            'challenge_id' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'device_fingerprint' => 'nullable|string|max:150',
        ], [
            'latitude.required' => 'Real-time GPS latitude is required to mark attendance. Please allow location permissions in your browser.',
            'longitude.required' => 'Real-time GPS longitude is required to mark attendance. Please allow location permissions in your browser.',
        ]);

        if (empty($validated['photo_base64']) && empty($validated['frames'])) {
            return response()->json([
                'success' => false,
                'message' => 'Live webcam capture is required for biometric face verification.',
            ], 422);
        }

        $result = $this->attendanceService->recordKioskPunch($employee, $validated['punch_type'], [
            'latitude' => isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            'longitude' => isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            'photo_base64' => $validated['photo_base64'] ?? ($validated['frames'][0] ?? null),
            'frames' => $validated['frames'] ?? null,
            'challenge_id' => $validated['challenge_id'] ?? null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'device_fingerprint' => $validated['device_fingerprint'] ?? null,
        ]);

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    /**
     * Logout from the shared desktop kiosk session.
     */
    public function logout(Request $request): RedirectResponse
    {
        session()->forget(['kiosk_employee_id', 'kiosk_user_id', 'kiosk_login_at']);

        return redirect()->route('attendance.kiosk')
            ->with('info', 'Logged out of kiosk session. Ready for next employee.');
    }
}
