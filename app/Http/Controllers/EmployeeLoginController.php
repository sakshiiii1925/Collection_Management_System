<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class EmployeeLoginController extends Controller
{
    public const LOGIN_ROLES = ['Manager', 'Branch Manager', 'Product Manager', 'TCO Manager', 'TCO', 'FOS', 'TEAM LEADER', 'HR Executive'];

    /**
     * Create login account for an existing employee.
     */
    public function store(Request $request, $employeeId)
    {
        abort_unless(
            $request->user()->can('employee_logins.create'),
            403,
            'You do not have permission to create employee logins.'
        );

        $validated = $request->validate([
            'role' => [
                'required',
                'string',
                Rule::in(self::LOGIN_ROLES),
            ],
            'password' => [
                'required',
                'string',
                'min:6',
                'confirmed',
            ],
        ]);

        return DB::transaction(function () use ($employeeId, $validated) {

            $employee = Employee::findOrFail($employeeId);

            if ($employee->employee_status !== 'active') {
                abort(422, 'Inactive employee cannot receive a login account.');
            }

            if ($employee->user_id !== null) {
                abort(422, 'Login account already exists for this employee.');
            }

            $email = filled($employee->email)
                ? strtolower(trim($employee->email))
                : null;

            $mobile = filled($employee->primary_mobile)
                ? trim($employee->primary_mobile)
                : null;

            if (!$email && !$mobile) {
                abort(422, 'Employee must have an email or mobile number.');
            }

            if ($mobile && !preg_match('/^[0-9]{10}$/', $mobile)) {
                abort(422, 'Employee mobile number must contain exactly 10 digits.');
            }

            if ($email && User::where('email', $email)->exists()) {
                abort(422, 'This email already has a login account.');
            }

            if ($mobile && User::where('mobile_number', $mobile)->exists()) {
                abort(422, 'This mobile number already has a login account.');
            }

            $role = Role::where('name', $validated['role'])
                ->whereNotIn('name', ['Super Admin', 'Agency Owner'])
                ->firstOrFail();

            $user = User::create([
                'name' => $employee->name_as_per_aadhaar,
                'email' => $email,
                'mobile_number' => $mobile,
                'password' => $validated['password'],
            ]);

            $user->syncRoles([$role]);

            $employee->user_id = $user->id;
            $employee->save();

            return redirect()
                ->back()
                ->with('success', 'Employee login created successfully.');
        });
    }

    /**
     * Edit an existing employee login: email, mobile, role, active flag and (optionally) password.
     */
    public function update(Request $request, $employeeId)
    {
        abort_unless(
            $request->user()->can('employee_logins.create'),
            403,
            'You do not have permission to edit employee logins.'
        );

        $employee = Employee::with('user')->findOrFail($employeeId);
        $user = $employee->user;
        abort_unless($user, 422, 'This employee has no login account yet.');

        if ($user->hasAnyRole(['Super Admin', 'Agency Owner'])) {
            abort(403, 'This login cannot be edited from Employee Master.');
        }

        $validated = $request->validate([
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'mobile_number' => ['nullable', 'digits:10', Rule::unique('users', 'mobile_number')->ignore($user->id)],
            'role' => ['required', Rule::in(self::LOGIN_ROLES)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        $email = filled($validated['email'] ?? null) ? strtolower(trim($validated['email'])) : null;
        $mobile = filled($validated['mobile_number'] ?? null) ? $validated['mobile_number'] : null;
        if (!$email && !$mobile) {
            return back()->withErrors(['email' => 'A login needs an email or a mobile number.'])->withInput();
        }

        $isActive = $request->boolean('is_active');
        if ($user->id === $request->user()->id && !$isActive) {
            return back()->withErrors(['is_active' => 'You cannot disable your own login.']);
        }

        $role = Role::where('name', $validated['role'])->where('guard_name', 'web')->firstOrFail();
        $passwordChanged = filled($validated['password'] ?? null);

        DB::transaction(function () use ($user, $email, $mobile, $role, $isActive, $validated, $passwordChanged) {
            $user->email = $email;
            $user->mobile_number = $mobile;
            $user->is_active = $isActive;
            if ($passwordChanged) {
                $user->password = $validated['password'];
            }
            $user->save();
            $user->syncRoles([$role]);
        });

        // Log the person out everywhere if their password changed or the login was disabled.
        if (($passwordChanged || !$isActive) && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }

        return back()->with('success', 'Login updated for ' . $employee->name_as_per_aadhaar . ($passwordChanged ? ' (password changed).' : '.'));
    }

    /**
     * Admin sets a new password for any employee that has a login (quick reset from the Employee Master).
     */
    public function changePassword(Request $request, $employeeId)
    {
        abort_unless(
            $request->user()->can('employee_logins.create'),
            403,
            'You do not have permission to change employee passwords.'
        );

        $employee = Employee::with('user')->findOrFail($employeeId);
        $user = $employee->user;
        abort_unless($user, 422, 'This employee has no login account yet.');

        // Only a Super Admin may reset the password of another Super Admin / Agency Owner.
        if ($user->hasAnyRole(['Super Admin', 'Agency Owner']) && !$request->user()->hasRole('Super Admin')) {
            abort(403, 'Only a Super Admin can change this login\'s password.');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user->password = $validated['password'];
        $user->save();

        // Sign the employee out of every other session.
        if ($user->id !== $request->user()->id && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with('success', 'Password changed for ' . $employee->name_as_per_aadhaar . '.');
    }
}
