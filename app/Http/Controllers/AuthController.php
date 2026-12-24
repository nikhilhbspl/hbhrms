<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show the HighbrowHR login view.
     */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /**
     * Handle authentication login submission via Employee Email or Employee ID.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => 'required|string|max:255',
            'password' => 'required|string',
        ], [
            'email.required' => 'Please enter your Employee Email or Employee ID.',
        ]);

        $identifier = trim((string) $credentials['email']);
        $user = $this->resolveUserByIdentifier($identifier);

        if ($user && Hash::check($credentials['password'], $user->password)) {
            if (! $user->isSuperAdmin()
                && (! $user->is_active || ($user->company && ! $user->company->is_active)
                    || ($user->tenant && ! $user->tenant->is_active))) {
                return back()->withErrors([
                    'email' => 'This account or its company is inactive. Contact your platform administrator.',
                ])->onlyInput('email');
            }

            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            if ($user->must_change_password) {
                return redirect()->route('password.force.show')
                    ->with('info', 'Welcome! Please change your default password before accessing the portal.');
            }

            if ($user->isSuperAdmin()) {
                return redirect()->intended(route('superadmin.index'));
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    /**
     * Display the mandatory first-login password change form.
     */
    public function showForcePasswordChange(): View|RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ! $user->must_change_password) {
            return redirect()->route($user?->isSuperAdmin() ? 'superadmin.index' : 'dashboard');
        }

        return view('auth.force_password_change', [
            'user' => $user,
        ]);
    }

    /**
     * Update the user's temporary default password on first portal login.
     */
    public function updateForcePasswordChange(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Your new password must be different from the default password.',
        ]);

        $user = Auth::user();
        $user->update([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();

        return redirect()->route($user->isSuperAdmin() ? 'superadmin.index' : 'dashboard')
            ->with('success', 'Your password has been updated successfully. Welcome to HighbrowHR!');
    }

    /**
     * Log out the authenticated user.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('info', 'You have been safely logged out.');
    }

    /**
     * Resolve a user account by email address or Employee ID (employee_code).
     */
    private function resolveUserByIdentifier(string $identifier): ?User
    {
        $normalized = strtolower($identifier);

        $user = User::withoutGlobalScopes()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->first();

        if ($user) {
            return $user;
        }

        $user = User::withoutGlobalScopes()
            ->whereRaw('LOWER(employee_code) = ?', [$normalized])
            ->first();

        if ($user) {
            return $user;
        }

        $employee = Employee::withoutGlobalScopes()
            ->whereRaw('LOWER(employee_code) = ?', [$normalized])
            ->first();

        if ($employee && $employee->user_id) {
            return User::withoutGlobalScopes()->find($employee->user_id);
        }

        return null;
    }
}
