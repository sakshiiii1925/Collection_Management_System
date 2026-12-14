<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FosReallocationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reallocate_fos_with_mapping(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create(); $u->assignRole('Manager'); $this->actingAs($u);

        $mk = function ($code, $name, $type, $office = []) {
            $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active']);
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type] + $office);
            return $e;
        };
        $old = $mk('F1', 'Old Fos', 'FOS');
        $new = $mk('F2', 'New Fos', 'FOS', ['manager_name' => 'Meena M', 'product_manager_name' => 'Pratap PM', 'telecaller_name' => 'Sita T']);
        $tco = $mk('T1', 'Sita T', 'TCO');

        $case = CollectionCase::create(['case_no' => 'L1', 'loan_account_no' => 'L1', 'customer_name' => 'Amit', 'finance_name' => 'HDFC',
            'product' => 'CC', 'outstanding_amount' => 1000, 'dpd' => 10, 'status' => 'unpaid', 'created_by' => $u->id]);
        CaseAllocation::create(['case_id' => $case->id, 'employee_id' => $old->id, 'role_type' => 'FOS', 'allocated_by' => $u->id, 'allocated_at' => now()]);

        $this->get('/allocations/reallocation')->assertOk()->assertSee('Old Fos')->assertSee('Pratap PM')->assertSee('Reallocate')->assertSee('Re Allocate Fos Name')->assertSee('Tele Caller');
        $this->get('/allocations/reallocation?finance_name=BAJAJ')->assertOk()->assertDontSee('Amit');
        $this->get('/allocations/reallocation?product=CC&fos_employee_id=' . $old->id)->assertOk()->assertSee('Amit');
        $this->get('/allocations/reallocation?loan_no=L1')->assertOk()->assertSee('Amit');
        $this->get('/allocations/reallocation?loan_no=ZZZ')->assertOk()->assertDontSee('Amit');
        // many loan numbers pasted at once (one per line / commas); unknown ones are reported
        $this->get('/allocations/reallocation?' . http_build_query(['loan_no' => "L1\nNOPE-9, NOPE-8"]))->assertOk()->assertSee('Amit')->assertSee('NOPE-9')->assertSee('NOPE-8')->assertDontSee('NOPE-1');
        $this->get('/allocations/reallocation?' . http_build_query(['loan_no' => "L1\nL1x"]))->assertOk()->assertSee('Amit')->assertSee('L1x');
        $this->get('/allocations')->assertOk()->assertSee('FOS Reallocation');

        $this->post('/allocations/reallocate', ['case_ids' => [$case->id], 'fos_employee_id' => $new->id, 'tco_employee_id' => $tco->id])->assertSessionHasNoErrors();

        $live = CaseAllocation::where('case_id', $case->id)->whereNull('released_at')->pluck('employee_id', 'role_type');
        $this->assertSame($new->id, $live['FOS']);
        $this->assertSame($tco->id, $live['TCO']);
        $this->assertNotNull(CaseAllocation::where('employee_id', $old->id)->first()->released_at); // history kept

        // same FOS again = no change
        $this->post('/allocations/reallocate', ['case_ids' => [$case->id], 'fos_employee_id' => $new->id])->assertSessionHas('success', 'No change – the case(s) were already with New Fos.');
        // a non-FOS cannot be chosen
        $this->post('/allocations/reallocate', ['case_ids' => [$case->id], 'fos_employee_id' => $tco->id])->assertSessionHasErrors('fos_employee_id');
    }
}