<?php

namespace Tests\Feature;

use App\Http\Controllers\AllocationImportController;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Team Leader / Product Manager named in the allocation file must see the case even if the FOS has no FOS Mapping. */
class AllocationUnmappedFosVisibilityTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $code, string $name, ?string $type, ?string $role = null): array
    {
        $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active']);
        if ($type) {
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type]); // no TL / PM mapping on purpose
        }
        $u = User::factory()->create();
        if ($role) {
            $u->assignRole($role);
        }
        $e->forceFill(['user_id' => $u->id])->save();

        return [$e, $u];
    }

    public function test_pm_and_tl_from_file_see_case_without_fos_mapping(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        [, $manager] = $this->person('M1', 'Boss Manager', null, 'Manager');
        $this->person('1220', 'Unmapped Fos', 'FOS');
        [, $pm] = $this->person('2001', 'Pratap PM', null, 'Product Manager');
        [, $tl] = $this->person('3001', 'Tina TL', 'TLD', 'TEAM LEADER');
        [, $otherPm] = $this->person('2002', 'Other PM', null, 'Product Manager');

        $this->actingAs($manager);
        $cols = AllocationImportController::COLUMNS;
        $row = array_merge(array_fill_keys($cols, ''), ['Loan No' => '555001', 'Customer Name' => 'Visible Customer', 'Pos' => '1000', 'Bkt' => '1',
            'Finance' => 'HDFC', 'Product' => 'PL', 'Fos Emp Id' => '1220', 'Pm Emp Id' => '2001', 'Tl Emp Id' => '3001',
            'Branch' => 'SATARA', 'Allocation' => 'ALLOCATED', 'Case Status' => 'FLOW']);
        $file = UploadedFile::fake()->createWithContent('a.csv', implode("\t", $cols) . "\n" . implode("\t", $row));

        $this->post('/allocations/import/source', ['import_from' => 'file', 'file' => $file])->assertSessionHasNoErrors();
        $this->post('/allocations/import')->assertRedirect('/allocations/import/results');

        $case = CollectionCase::where('case_no', '555001')->firstOrFail();
        $this->assertSame('Pratap PM', $case->productManager->name_as_per_aadhaar);
        $this->assertSame('Tina TL', $case->teamLeader->name_as_per_aadhaar);

        $this->assertTrue(CollectionCase::visibleTo($pm)->whereKey($case->id)->exists());
        $this->assertTrue(CollectionCase::visibleTo($tl)->whereKey($case->id)->exists());
        $this->assertFalse(CollectionCase::visibleTo($otherPm)->whereKey($case->id)->exists());

        // Allocation List shows the case to the Product Manager, with the PM name
        $this->actingAs($pm)->get('/allocations/list')->assertOk()->assertSee('Visible Customer')->assertSee('Pratap PM');
        $this->actingAs($otherPm)->get('/allocations/list')->assertOk()->assertDontSee('Visible Customer');
        // downloads show / filter by the Product Manager named in the file too
        $csv = $this->actingAs($manager)->get('/allocations/download/file?report_type=primary&product_manager=' . urlencode('Pratap PM'))->streamedContent();
        $this->assertStringContainsString('Visible Customer', $csv);
        $this->assertStringContainsString('Pratap PM', $csv);
        $ir = $this->actingAs($manager)->get('/allocations/report/download?year=' . now()->year)->streamedContent();
        $this->assertStringContainsString('Pratap PM', $ir);
        // and the Product Manager dashboard counts it
        $this->actingAs($pm)->get('/product-manager/dashboard')->assertOk();
        $this->actingAs($tl)->get('/team-leader/dashboard')->assertOk();
    }
}
