<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Uploading the same allocation data again only updates what changed. */
class AllocationReuploadTest extends TestCase
{
    use RefreshDatabase;

    private function upload(string $csv): array
    {
        $this->post('/allocations/import/source', ['import_from' => 'file', 'file' => UploadedFile::fake()->createWithContent('alloc.csv', $csv)])->assertRedirect('/allocations/import/mapping');
        $this->post('/allocations/import/mapping', ['mapping' => session('alloc_import.mapping')])->assertRedirect('/allocations/import/validate');
        $check = $this->get('/allocations/import/validate')->assertOk()->viewData('result');
        $this->post('/allocations/import')->assertRedirect();

        return $check;
    }

    public function test_same_file_again_changes_nothing_and_a_changed_file_updates_only_the_difference(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('Manager');
        $this->actingAs($u);
        foreach ([['1001', 'RAVI FOS'], ['1002', 'SITA FOS']] as [$code, $name]) {
            $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active']);
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => 'FOS']);
        }

        $head = "Loan No,Customer Name,Total Due Amount,Bkt,Finance,Product,Fos Name,Allocation,Case Status,Branch\n";
        $first = $head . "L100,AMIT KUMAR,5000,BKT-1,HDFC,TW,1001  RAVI FOS,ALLOCATED,ROLLBACK,SATARA\nL200,ZED OTHER,900,BKT-2,BAJAJ,PL,1001  RAVI FOS,ALLOCATED,ROLLBACK,SATARA\n";

        $r = $this->upload($first);
        $this->assertSame([2, 0, 0], [$r['stats']['created'], $r['stats']['updated'], $r['stats']['unchanged']]);

        // the same file again: nothing to change
        $r = $this->upload($first);
        $this->assertSame([0, 0, 2], [$r['stats']['created'], $r['stats']['updated'], $r['stats']['unchanged']]);
        $this->assertSame(2, CaseAllocation::count());
        $this->assertSame(['No change', 'No change'], array_column($r['preview'], 'action'));

        // L100 has a new amount, bucket and FOS; L200 is the same
        $r = $this->upload($head . "L100,AMIT KUMAR,6500,BKT-3,HDFC,TW,1002  SITA FOS,ALLOCATED,ROLLBACK,SATARA\nL200,ZED OTHER,900,BKT-2,BAJAJ,PL,1001  RAVI FOS,ALLOCATED,ROLLBACK,SATARA\n");
        $this->assertSame([0, 1, 1], [$r['stats']['created'], $r['stats']['updated'], $r['stats']['unchanged']]);
        $this->assertSame('Update', $r['preview'][0]['action']);
        foreach (['Total Due Amount', 'Bkt', 'FOS'] as $what) {
            $this->assertStringContainsString($what, $r['preview'][0]['changes']);
        }
        $case = CollectionCase::where('case_no', 'L100')->first();
        $this->assertEquals('6500.00', $case->outstanding_amount);
        $this->assertSame('SITA FOS', $case->currentFos->employee->name_as_per_aadhaar);
        $this->assertSame(1, CaseAllocation::where('case_id', $case->id)->whereNotNull('released_at')->count()); // the earlier FOS is released
        $this->assertSame(2, CollectionCase::count());
    }
}
