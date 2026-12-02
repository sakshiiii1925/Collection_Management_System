<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use App\Support\SheetReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** The "Allocation Report (IR)" spreadsheet layout must load through Allocation Data Upload and assign cases. */
class AllocationIrFileUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_ir_report_file_uploads_and_assigns_cases(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('Manager');
        $this->actingAs($u);

        $path = base_path('tests/fixtures/allocation_report_ir.xlsx');
        $rows = SheetReader::read($path, 'xlsx');
        $this->assertCount(760, $rows);

        // employees named in the file ("1932  NAME")
        $mk = function (string $cell, string $type) {
            if (! preg_match('/^\s*(\d+)\s+(.+)$/', $cell, $m) || Employee::where('employee_id', $m[1])->exists()) {
                return;
            }
            $e = Employee::forceCreate(['employee_id' => $m[1], 'name_as_per_aadhaar' => trim($m[2]), 'employee_status' => 'active']);
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type]);
        };
        foreach ($rows as $r) {
            $mk($r['fos_name'], 'FOS');
            $mk($r['tele_caller'], 'TCO');
            $mk($r['tl_name'], 'TLD');
            $mk($r['product_manager'], 'BOS');
        }

        $this->post('/allocations/import/source', ['import_from' => 'file', 'file' => new UploadedFile($path, 'Allocation_Report_IR.xlsx', null, null, true)])
            ->assertRedirect('/allocations/import/mapping');
        $mapping = session('alloc_import.mapping');
        foreach (['loan_no', 'customer_name', 'fos_name', 'tele_caller', 'bkt', 'total_due_amount', 'tl_emp_id', 'pm_emp_id', 'case_status'] as $k) {
            $this->assertArrayHasKey($k, $mapping, "column for {$k} not auto-mapped");
        }

        $this->post('/allocations/import/mapping', ['mapping' => $mapping])->assertRedirect('/allocations/import/validate');
        $this->post('/allocations/import')->assertRedirect();

        $this->assertSame(760, CollectionCase::count());
        $this->assertSame(760, CaseAllocation::where('role_type', 'FOS')->whereNull('released_at')->count());
        $this->assertSame(760, CaseAllocation::where('role_type', 'TCO')->whereNull('released_at')->count());
        $this->assertSame(760, CollectionCase::whereNotNull('team_leader_id')->count());
        $this->assertSame(760, CollectionCase::whereNotNull('product_manager_id')->count());

        $c = CollectionCase::where('case_no', '465486361')->first();
        $this->assertSame('GAURI RUPESH MANE', $c->customer_name);
        $this->assertEquals('4088.00', $c->outstanding_amount);
        $this->assertEquals('55486.00', $c->pos_amount);
        $this->assertSame('1', $c->bucket);
        $this->assertSame('HDFC', $c->finance_name);
        $this->assertSame('TW', $c->product);
        $this->assertSame('ROLLBACK', $c->source_case_status);
        $this->assertSame('MAHESH RAJENDRA SABALE', $c->currentFos->employee->name_as_per_aadhaar);
        $this->assertEquals('450', $c->extra('cbc'));
        $this->assertEquals('3580', $c->extra('total_due_emi'));

        // re-upload of the same file changes nothing (no duplicate allocations)
        $this->post('/allocations/import/source', ['import_from' => 'file', 'file' => new UploadedFile($path, 'Allocation_Report_IR.xlsx', null, null, true)]);
        $this->post('/allocations/import/mapping', ['mapping' => session('alloc_import.mapping')]);
        $this->post('/allocations/import')->assertRedirect();
        $this->assertSame(760, CollectionCase::count());
        $this->assertSame(1520, CaseAllocation::count());

        $this->get('/allocations/list?search=465486361')->assertOk()->assertSee('GAURI RUPESH MANE')->assertSee('MAHESH RAJENDRA SABALE');
    }
}
