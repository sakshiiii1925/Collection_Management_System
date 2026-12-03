<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $modules = [
            'dashboard' => ['view'],

            'employees' => ['view', 'create', 'edit', 'delete', 'import', 'export'],
            'employee_logins' => ['view','create','bulk_create','revoke'],
            'employee_documents' => ['view', 'upload', 'download', 'verify', 'delete'],

            'agencies' => ['view', 'create', 'edit', 'delete'],
            'branches' => ['view', 'create', 'edit', 'delete'],

            'clients' => ['view', 'create', 'edit', 'delete'],
            'cases' => ['view', 'create', 'edit', 'delete', 'import'],
            'followups' => ['view', 'create', 'edit', 'import'],
            'allocations' => ['view', 'import', 'create', 'edit', 'assign', 'export'],

            'collections' => ['view', 'create', 'edit', 'verify', 'export', 'import'],
            'tco' => ['view', 'assign', 'update', 'export'],
            'fos' => ['view', 'assign', 'update', 'verify', 'export'],

            'agency_payout' => ['view', 'calculate', 'approve', 'reject', 'export'],
            'payroll' => ['view', 'calculate', 'approve', 'export'],

            'expenses' => ['view', 'create', 'approve', 'reject'],
            'reports' => ['view', 'export', 'print'],

            'users' => ['view', 'create', 'edit', 'delete'],
            'roles' => ['view', 'create', 'edit', 'delete'],
            'permissions' => ['view', 'assign'],

            'settings' => ['view', 'edit'],
            'audit_logs' => ['view', 'export'],
        ];

        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                Permission::firstOrCreate([
                    'name' => $module . '.' . $action,
                    'guard_name' => 'web',
                ]);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
