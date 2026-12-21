<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FosBulkAssignTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_assign_sets_product_manager_per_product(): void
    {
        $perm = Permission::firstOrCreate(['name' => 'employees.edit', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web'])); // FOS Mapping is for Super Admin and Manager
        $user->givePermissionTo($perm);

        $mk = function (string $id, string $name, string $type, ?string $product = null) {
            $e = Employee::forceCreate(['employee_id' => $id, 'name_as_per_aadhaar' => $name, 'product' => $product]);
            $e->officeDetails()->create(['employee_type' => $type, 'designation' => $type === 'FOS' ? 'FOS' : 'Product Manager']);
            return $e;
        };
        $pm = $mk('9001', 'PM ONE', 'BOS');
        $pm->update(['designation' => 'Product Manager']);
        $a = $mk('1', 'FOS A', 'FOS', 'TW,CC');
        $b = $mk('2', 'FOS B', 'FOS', 'CC');

        $this->actingAs($user)->post(route('fos-mapping.bulk.save'), [
            'ids' => [$a->id, $b->id], 'action' => 'assign', 'product' => 'TW', 'product_manager_name' => 'PM ONE', 'add_product' => 1,
        ]);

        $this->assertSame('PM ONE', $a->fresh()->load('productManagers', 'officeDetails')->productManagerFor('TW'));
        $this->actingAs($user)->get(route('fos-mapping.bulk', ['has_product' => 'TW']))->assertOk()->assertSee('FOS A');
        $this->assertSame(['CC', 'TW'], collect($b->fresh()->product_list)->sort()->values()->all());
    }
}
