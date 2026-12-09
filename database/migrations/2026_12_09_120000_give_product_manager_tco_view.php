<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Additive: Product Manager sees the TCO Customer Response list (view only), as well as the FOS one. */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::where('name', 'Product Manager')->where('guard_name', 'web')->first();
        if ($role) {
            Permission::firstOrCreate(['name' => 'tco.view', 'guard_name' => 'web']);
            $role->givePermissionTo('tco.view');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void {}
};
