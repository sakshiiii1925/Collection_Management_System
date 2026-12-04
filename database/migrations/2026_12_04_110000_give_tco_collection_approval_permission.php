<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** The TCO role gets the Collection Approval tab: grant collections.verify (additive). */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $perm = Permission::firstOrCreate(['name' => 'collections.verify', 'guard_name' => 'web']);
        Role::where('name', 'TCO')->where('guard_name', 'web')->first()?->givePermissionTo($perm);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Permission is intentionally left in place.
    }
};
