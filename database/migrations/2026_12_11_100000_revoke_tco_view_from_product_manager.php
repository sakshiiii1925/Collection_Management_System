<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Product Manager sees only the FOS Customer Response list, not the TCO one. */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Role::where('name', 'Product Manager')->where('guard_name', 'web')->first()?->revokePermissionTo('tco.view');
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void {}
};
