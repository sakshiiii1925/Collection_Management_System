<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the cases.* and followups.* permissions to existing installs and grants
 * them to roles ADDITIVELY (never removes anything an admin set up through the
 * Roles & Permissions screen). Fresh installs get the same via the seeders.
 */
return new class extends Migration
{
    private const GRANTS = [
        'Manager' => ['cases.view', 'cases.create', 'cases.edit', 'cases.delete', 'cases.import',
            'followups.view', 'followups.create', 'followups.edit'],
        'Branch Manager' => ['cases.view', 'followups.view', 'followups.create', 'followups.edit'],
        'Product Manager' => ['cases.view'],
        'TCO Manager' => ['cases.view', 'followups.view', 'followups.create', 'followups.edit'],
        'TCO' => ['cases.view', 'followups.view', 'followups.create', 'followups.edit'],
        'FOS' => ['cases.view', 'followups.view', 'followups.create', 'followups.edit'],
        'TEAM LEADER' => ['cases.view', 'followups.view', 'followups.create', 'followups.edit'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $all = [];
        foreach (self::GRANTS as $perms) {
            $all = array_merge($all, $perms);
        }
        foreach (array_unique($all) as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        Permission::firstOrCreate(['name' => 'cases.delete', 'guard_name' => 'web']);

        $superAdmin = Role::where('name', 'Super Admin')->where('guard_name', 'web')->first();
        $superAdmin?->givePermissionTo(Permission::whereIn('name', array_unique($all))->get());

        foreach (self::GRANTS as $roleName => $perms) {
            Role::where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo($perms);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permissions are intentionally left in place.
    }
};
