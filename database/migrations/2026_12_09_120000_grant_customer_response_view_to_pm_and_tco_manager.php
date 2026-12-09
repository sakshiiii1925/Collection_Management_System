<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Additive: Product Manager and TCO Manager can open both Customer Response lists (TCO and FOS).
 * They still only see the cases CollectionCase::visibleTo() allows, and cannot add responses.
 */
return new class extends Migration
{
    private const GRANTS = [
        'Product Manager' => ['tco.view', 'fos.view'],
        'TCO Manager' => ['tco.view', 'fos.view'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::GRANTS as $role => $perms) {
            $r = Role::where('name', $role)->where('guard_name', 'web')->first();
            if (! $r) {
                continue;
            }
            foreach ($perms as $p) {
                Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
            }
            $r->givePermissionTo($perms);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void {}
};
