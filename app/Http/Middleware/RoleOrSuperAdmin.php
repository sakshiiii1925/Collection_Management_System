<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleOrSuperAdmin
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        // User must be logged in
        if (!$user) {
            return redirect()->route('login');
        }

        // Super Admin has full access to all role-protected routes
        if ($user->hasRole('Super Admin')) {
            return $next($request);
        }

        // Check whether user has the required role
        if ($roles && $user->hasRole($roles)) {
            return $next($request);
        }

        // Friendly response for API requests
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'You do not have permission to access this module.',
            ], 403);
        }

        $redirectRoute = $user->dashboardRoute();

        // Logout users without an assigned dashboard role
        if (!$redirectRoute) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account does not have an assigned dashboard.',
            ]);
        }

        // Redirect to own dashboard with a friendly message
        return redirect()->route($redirectRoute)->with(
            'access_denied',
            'You do not have permission to access this module.'
        );
    }
}
