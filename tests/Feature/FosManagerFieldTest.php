<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FosManagerFieldTest extends TestCase
{
    use RefreshDatabase;

    public function test_fos_mapping_is_a_separate_sub_page_not_in_the_employee_form(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        Employee::forceCreate(['employee_id' => 'M1', 'name_as_per_aadhaar' => 'Meena Manager', 'employee_status' => 'active', 'designation' => 'Manager']);
        $f = Employee::forceCreate(['employee_id' => 'F1', 'name_as_per_aadhaar' => 'Fos One', 'employee_status' => 'active']);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $f->id, 'employee_type' => 'FOS']);
        $nonFos = Employee::forceCreate(['employee_id' => 'T9', 'name_as_per_aadhaar' => 'Tele', 'employee_status' => 'active']);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $nonFos->id, 'employee_type' => 'TCO']);

        // Not part of the employee forms any more
        $this->get('/employees/create')->assertOk()->assertDontSee('Team Leader Name')->assertDontSee('Telecaller Name');
        $this->get("/employees/{$f->id}/edit")->assertOk()->assertDontSee('Product Manager Name')->assertDontSee('Telecaller Name');

        // Sub-page under Employee Master
        $this->get('/employees')->assertOk()->assertSee('FOS Mapping');
        $this->get('/fos-mapping?show=all')->assertOk()->assertSee('Fos One'); // not mapped yet
        $this->get("/fos-mapping/{$f->id}/edit")->assertOk()->assertSee('Meena Manager');
        $this->get("/fos-mapping/{$nonFos->id}/edit")->assertNotFound();

        $this->put("/fos-mapping/{$f->id}", ['finance_name' => 'HDFC', 'manager_name' => 'Meena Manager', 'telecaller_name' => 'Sita', 'product' => ['MUDRA', 'AUTO']])
            ->assertRedirect('/fos-mapping');
        $o = $f->fresh()->officeDetails;
        $this->assertSame('Meena Manager', $o->manager_name);
        $this->assertSame('HDFC', $o->finance_name);
        $this->assertSame('MUDRA,AUTO', $f->fresh()->product);
        $this->assertSame(['MUDRA', 'AUTO'], $f->fresh()->product_list);
        $this->get("/fos-mapping/{$f->id}/edit")->assertOk()->assertSee('name="product[]" value="MUDRA" checked', false)->assertSee('name="product[]" value="AUTO" checked', false)->assertSee('WOFF-TW');
        $this->get('/fos-mapping?product=MUDRA')->assertOk()->assertSee('Fos One');
        $this->get('/fos-mapping?product=AUTO')->assertOk()->assertSee('Fos One'); // second product of the list also matches
        $this->get('/fos-mapping?product=BL')->assertOk()->assertDontSee('Fos One');
        $this->get('/fos-mapping?product=PL')->assertOk()->assertDontSee('Fos One');

        // Editing the employee itself must not wipe the mapping
        $this->get("/employees/{$f->id}")->assertOk()->assertSee('Meena Manager');
        $this->assertSame('Sita', $f->fresh()->officeDetails->telecaller_name);
    }
}
