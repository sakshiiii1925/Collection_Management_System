<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Additive: Branch Manager can open both Customer Response lists (TCO and FOS) to view them.
 * They only see the cases of their own branches (CollectionCase::visibleTo) and cannot add responses.
 */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $role = Role::where('name', 'Branch Manager')->where('guard_name', 'web')->first();
        if ($role) {
            foreach (['tco.view', 'fos.view'] as $p) {
                Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
            }
            $role->givePermissionTo(['tco.view', 'fos.view']);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void {}
};
