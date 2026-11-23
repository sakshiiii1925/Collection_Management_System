<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->can('permissions.assign'), 403);
        $roles = Role::where('guard_name', 'web')->with('permissions')->orderBy('name')->get();
        $permissions = Permission::where('guard_name', 'web')->orderBy('name')->get();
        $assignable = auth()->user()->hasRole('Super Admin')
            ? $permissions
            : $permissions->whereIn('name', auth()->user()->getAllPermissions()->pluck('name'));
        return view('roles.permissions', compact('roles', 'permissions', 'assignable'));
    }

    public function update(Request $request, Role $role)
    {
        abort_unless(auth()->user()->can('permissions.assign'), 403);
        if ($role->name === 'Super Admin' && !auth()->user()->hasRole('Super Admin')) abort(403);

        $validated = $request->validate(['permissions' => ['nullable','array'], 'permissions.*' => ['string','exists:permissions,name']]);
        $requested = collect($validated['permissions'] ?? [])->unique()->values();
        $actor = auth()->user();
        if (!$actor->hasRole('Super Admin')) {
            $allowed = $actor->getAllPermissions()->pluck('name');
            if ($requested->diff($allowed)->isNotEmpty()) abort(403, 'You cannot grant permissions you do not hold.');
        }
        $role->syncPermissions($requested->all());
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        return back()->with('success', 'Role permissions updated successfully.');
    }
}
