<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $allPermissions = Permission::where('guard_name', 'web')->get();

        $roles = [
            'Super Admin',
            'Manager',
            'Branch Manager',
            'Product Manager',
            'TCO Manager',
            'TCO',
            'FOS',
            'TEAM LEADER',
            'HR Executive',
        ];

        // Ensure all required roles exist.
        foreach ($roles as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        $rolePermissions = [

            'Manager' => [
                'dashboard.view',
                'ptp_master.create',
                'ptp_master.edit',
                'employees.view',
                'employees.create',
                'employees.edit',
                'employees.import',
                'employees.export',
                'employee_logins.*',
                'employee_documents.*',
                'agencies.view',
                'agencies.edit',
                'branches.*',
                'cases.*',
                'followups.*',
                'followups.import',
                'allocations.*',
                'collections.*',
                'collections.import',
                'tco.*',
                'fos.*',
                'agency_payout.view',
                'agency_payout.calculate',
                'payroll.view',
                'payroll.calculate',
                'expenses.*',
                'reports.*',
                'users.view',
                'roles.view',
                'permissions.view',
                'audit_logs.view',
            ],

            'HR Executive' => [
                'dashboard.view',
                'employees.view',
                'employees.create',
                'employees.edit',
                'employees.import',
                'employees.export',
                'employee_documents.view',
                'employee_documents.upload',
            ],

            'Branch Manager' => [
                'dashboard.view',
                'tco.view',
                'fos.view',
                'employees.view',
                'employees.create',
                'employees.edit',
                'employee_documents.view',
                'employee_documents.upload',
                'branches.view',
                'cases.view',
                'followups.view',
                'followups.create',
                'followups.edit',
                'allocations.view',
                'allocations.assign',
                'collections.view',
                'collections.verify',
                'tco.view',
                'tco.assign',
                'fos.view',
                'fos.assign',
                'reports.view',
                'reports.export',
            ],

            'Product Manager' => [
                'dashboard.view',
                'fos.view',
                'followups.view',
                'cases.view',
                'allocations.view',
                'allocations.import',
                'allocations.assign',
                'collections.view',
                'reports.view',
                'reports.export',
            ],

            'TCO Manager' => [
                'dashboard.view',
                'employees.view',
                'cases.view',
                'followups.view',
                'followups.create',
                'followups.edit',
                'allocations.view',
                'allocations.assign',
                'collections.view',
                'tco.view',
                'fos.view',
                'tco.assign',
                'tco.update',
                'tco.export',
                'reports.view',
                'reports.export',
            ],

            'TCO' => [
                'dashboard.view',
                'cases.view',
                'followups.view',
                'followups.create',
                'followups.edit',
                'allocations.view',
                'allocations.import',
                'collections.view',
                'collections.create',
                'collections.edit',
                'collections.verify',
                'tco.view',
                'tco.update',
            ],

            'FOS' => [
                'dashboard.view',
                'cases.view',
                'followups.view',
                'followups.create',
                'followups.edit',
                'allocations.view',
                'collections.view',
                'collections.create',
                'fos.view',
                'fos.update',
                'fos.verify',
                'expenses.create',
            ],

            'TEAM LEADER' => [
                'dashboard.view',
                'employees.view',
                'cases.view',
                'followups.view',
                'followups.create',
                'followups.edit',
                'allocations.view',
                'allocations.assign',
                'collections.view',
                'collections.verify',
                'tco.view',
                'tco.update',
                'fos.view',
                'fos.update',
                'reports.view',
                'reports.export',
            ],
        ];

        // Super Admin receives all permissions.
        Role::findByName('Super Admin', 'web')
            ->syncPermissions($allPermissions);

        // Assign permissions to the other seven roles.
        foreach ($rolePermissions as $roleName => $patterns) {

            $permissions = $allPermissions->filter(
                function ($permission) use ($patterns) {
                    foreach ($patterns as $pattern) {
                        if (fnmatch($pattern, $permission->name)) {
                            return true;
                        }
                    }

                    return false;
                }
            );

            Role::findByName($roleName, 'web')
                ->syncPermissions($permissions);
        }

    
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
