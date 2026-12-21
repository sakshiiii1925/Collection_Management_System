<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class FosMappingCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fos_can_be_mapped_many_times_once_per_product(): void
    {
        $user = User::factory()->create();
        $user->assignRole(\Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'web'])); // FOS Mapping is for Super Admin and Manager
        $user->givePermissionTo(
            Permission::firstOrCreate(['name' => 'employees.edit', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'fos.view', 'guard_name' => 'web']),
            Permission::firstOrCreate(['name' => 'employees.view', 'guard_name' => 'web']),
        );
        $mk = function (string $id, string $name, string $type, string $designation = '') {
            $e = Employee::forceCreate(['employee_id' => $id, 'name_as_per_aadhaar' => $name, 'designation' => $designation ?: null]);
            $e->officeDetails()->create(['employee_type' => $type, 'designation' => $designation ?: null]);

            return $e;
        };
        $fos = $mk('1', 'FOS ONE', 'FOS');
        $mk('2', 'TL ONE', 'TLD');
        $mk('3', 'MGR ONE', 'BOS', 'Manager');
        $mk('4', 'TCO ONE', 'TCO');
        $mk('5', 'PM ONE', 'BOS', 'Product Manager');
        $mk('6', 'PM TWO', 'BOS', 'Product Manager');

        // the page and its sidebar entry
        $this->actingAs($user)->get(route('fos-mapping.create'))->assertOk()->assertSee('Create FOS Mapping')->assertSee('FOS ONE');
        $this->actingAs($user)->get(route('employees.index'))->assertSee(route('fos-mapping.index'), false)->assertDontSee('Bulk Assign by Product')->assertDontSee('Mapping List');

        $row = fn (string $product, string $pm) => [
            'employee_id' => $fos->id, 'product' => $product, 'team_leader_name' => 'TL ONE', 'manager_name' => 'MGR ONE',
            'telecaller_name' => 'TCO ONE', 'product_manager_name' => $pm,
        ];
        $this->actingAs($user)->post(route('fos-mapping.store'), $row('TW', 'PM ONE'))->assertRedirect(route('fos-mapping.create', ['fos' => $fos->id]));
        $this->actingAs($user)->post(route('fos-mapping.store'), $row('CC', 'PM TWO'))->assertSessionHasNoErrors();

        $fos = $fos->fresh()->load('productManagers', 'officeDetails');
        $this->assertEqualsCanonicalizing(['TW', 'CC'], $fos->product_list);
        $this->assertSame('PM ONE', $fos->mappingFor('TW', 'product_manager_name'));
        $this->assertSame('PM TWO', $fos->mappingFor('CC', 'product_manager_name'));
        $this->assertSame('TCO ONE', $fos->mappingFor('CC', 'telecaller_name'));

        // the same product twice is refused; a person outside the lists is refused
        $this->actingAs($user)->post(route('fos-mapping.store'), $row('TW', 'PM TWO'))->assertSessionHasErrors('product');
        $this->actingAs($user)->post(route('fos-mapping.store'), ['employee_id' => $fos->id, 'product' => 'HL', 'manager_name' => 'NOBODY'])->assertSessionHasErrors('manager_name');
        $this->assertSame(2, $fos->productManagers()->count());

        // the page lists both mappings; one can be removed
        $this->actingAs($user)->get(route('fos-mapping.create', ['fos' => $fos->id]))->assertOk()->assertSee('PM ONE')->assertSee('PM TWO');
        $this->actingAs($user)->delete(route('fos-mapping.product.destroy', [$fos, 'CC']))->assertRedirect();
        $this->assertSame(['TW'], $fos->productManagers()->pluck('product')->all());
    }
}
