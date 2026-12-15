<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Grants allocations.import (Allocation Data Upload), additively, to the TCO and Product Manager roles. */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $perm = Permission::firstOrCreate(['name' => 'allocations.import', 'guard_name' => 'web']);
        foreach (['TCO', 'Product Manager'] as $name) {
            Role::where('name', $name)->where('guard_name', 'web')->first()?->givePermissionTo($perm);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permission is intentionally left in place.
    }
};
