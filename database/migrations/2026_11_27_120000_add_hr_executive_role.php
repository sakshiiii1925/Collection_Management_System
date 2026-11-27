<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Adds the HR Executive role to existing installs (fresh installs get it from the seeders). */
return new class extends Migration
{
    private const PERMISSIONS = [
        'dashboard.view', 'employees.view', 'employees.create', 'employees.edit', 'employees.import',
        'employees.export', 'employee_documents.view', 'employee_documents.upload',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::firstOrCreate(['name' => 'HR Executive', 'guard_name' => 'web']);
        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
        $role->givePermissionTo(self::PERMISSIONS); // additive only

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where('name', 'HR Executive')->where('guard_name', 'web')->first()?->delete();
    }
};
