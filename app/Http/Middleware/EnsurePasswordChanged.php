<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Redirect authenticated users with a temporary default password to change it on first login.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        if (! $user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('password.force.*', 'logout', 'attendance.kiosk*') || $request->is('attendance/kiosk*')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Please change your default password before continuing.',
                'redirect_url' => route('password.force.show'),
            ], 403);
        }

        return redirect()->route('password.force.show')
            ->with('info', 'Please change your temporary default password before continuing.');
    }
}
