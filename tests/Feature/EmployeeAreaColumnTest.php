<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAreaColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_show_area_not_product(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        $e = Employee::forceCreate(['employee_id' => 'A1', 'name_as_per_aadhaar' => 'Area Person', 'employee_status' => 'active', 'product' => 'WOFF-TW']);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => 'FOS', 'area_name' => 'BARAMATI']);

        $this->get('/employees')->assertOk()->assertSee('<th>Area</th>', false)->assertDontSee('<th>Product</th>', false)->assertSee('BARAMATI')->assertDontSee('WOFF-TW');
        $this->get("/employees/{$e->id}")->assertOk()->assertSee('BARAMATI');
    }
}
