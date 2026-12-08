<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Adds ptp_master.edit and grants it, additively, to Super Admin and Manager. */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $perm = Permission::firstOrCreate(['name' => 'ptp_master.edit', 'guard_name' => 'web']);
        foreach (['Super Admin', 'Manager'] as $name) {
            Role::where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($perm);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permission is intentionally left in place.
    }
};
