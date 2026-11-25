<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display login page.
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Handle login using Email or Mobile Number.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['email']);
        $password = $validated['password'];
        $remember = $request->boolean('remember');

        $loginSuccessful = false;

        // Login using Email
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {

            $loginSuccessful = Auth::attempt([
                'email' => strtolower($identifier),
                'password' => $password,
<<<<<<< HEAD
                'is_active' => true,
=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            ], $remember);

        } else {

            // Login using 10-digit Mobile Number
            if (!preg_match('/^[0-9]{10}$/', $identifier)) {
                throw ValidationException::withMessages([
                    'email' => 'Enter a valid email address or 10-digit mobile number.',
                ]);
            }

            // Find the user linked to an active employee
            $user = User::query()
                ->where('mobile_number', $identifier)
<<<<<<< HEAD
                ->where('is_active', true)
=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                ->whereHas('employee', function ($query) {
                    $query->where('employee_status', 'active');
                })
                ->first();

            if ($user && Hash::check($password, $user->password)) {
                Auth::login($user, $remember);
                $loginSuccessful = true;
            }
        }

        if (!$loginSuccessful) {
            throw ValidationException::withMessages([
                'email' => 'Email / Mobile Number or Password is incorrect.',
            ]);
        }

        $request->session()->regenerate();
     
$redirectRoute = Auth::user()->dashboardRoute();

        if (!$redirectRoute) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Your account does not have an assigned dashboard role.',
            ]);
        }

        return redirect()->route($redirectRoute);
    }

    /**
     * Handle logout request.
     */
    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
<<<<<<< HEAD
}
=======
}
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
