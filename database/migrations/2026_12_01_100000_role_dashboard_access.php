<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Additive: gives Product Manager the FOS list / follow-up view its dashboard links to. Super Admin passes every Gate check already. */
return new class extends Migration
{
    private const GRANTS = [
        'Product Manager' => ['fos.view', 'followups.view'],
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
