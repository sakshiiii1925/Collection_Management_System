<?php

namespace Tests\Feature;

use App\Http\Controllers\AllocationImportController;
use App\Models\Branch;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AllocationUploadTest extends TestCase
{
    use RefreshDatabase;

    private function setUpData(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('Manager');
        $this->actingAs($u);
        foreach (['1220' => 'FOS', '1242' => 'TCO'] as $code => $type) {
            $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => $type . ' ' . $code, 'employee_status' => 'active']);
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type]);
        }
        $ag = \App\Models\Agency::forceCreate(['name' => 'OM CONSULTANT', 'code' => 'OM1', 'status' => 'active']);
        Branch::forceCreate(['agency_id' => $ag->id, 'name' => 'Satara', 'code' => 'SAT', 'status' => 'active']);
    }

    private function row(array $over): string
    {
        $base = array_fill_keys(AllocationImportController::COLUMNS, '');
        $row = array_merge($base, ['Al Date' => '08-06-2025', 'Customer Name' => 'AKSHAY RAMGUDE', 'Pos' => '21191', 'Bkt' => '1',
            'Finance' => 'HDFC', 'Branch' => 'SATARA', 'Product' => 'CC', 'Allocation' => 'ALLOCATED', 'Case Status' => 'ROLLBACK',
            'Fos Emp Id' => '1220', 'Tco Emp Id' => '1242', 'Mad Amt' => '3358', 'Mobile No1' => '9876543210'], $over);

        return implode("\t", array_values($row));
    }

    public function test_tco_comes_from_fos_mapping_when_file_has_none(): void
    {
        $this->setUpData();
        EmployeeOfficeDetail::where('employee_id', Employee::where('employee_id', '1220')->value('id'))->update(['telecaller_name' => 'TCO 1242']);
        $csv = implode("\t", AllocationImportController::COLUMNS) . "\n"
            . $this->row(['Loan No' => '1010210000555555', 'Tco Emp Id' => '']) . "\n";

        $this->post('/allocations/import/source', ['import_from' => 'file', 'file' => UploadedFile::fake()->createWithContent('a.csv', $csv)])
            ->assertRedirect('/allocations/import/mapping');
        $this->post('/allocations/import');

        $case = CollectionCase::where('case_no', '1010210000555555')->first();
        $this->assertEquals(1, CaseAllocation::where('case_id', $case->id)->where('role_type', 'TCO')->whereNull('released_at')->count());
    }

    public function test_reuploading_a_file_gives_a_change_report_with_old_and_new_values(): void
    {
        $this->setUpData();
        $e = Employee::forceCreate(['employee_id' => '1300', 'name_as_per_aadhaar' => 'FOS 1300', 'employee_status' => 'active']);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => 'FOS']);
        $load = function (array $over) {
            $csv = implode("\t", AllocationImportController::COLUMNS) . "\n" . $this->row(['Loan No' => '1010210000777777'] + $over) . "\n";
            $this->post('/allocations/import/source', ['import_from' => 'file', 'file' => UploadedFile::fake()->createWithContent('a.csv', $csv)]);
            $this->post('/allocations/import');
        };

        $load([]);
        $this->get('/allocations/import/results')->assertOk()->assertDontSee('Download change report'); // nothing changed yet

        // same loan again: new amount, new bucket, new FOS
        $load(['Pos' => '30000', 'Bkt' => '2', 'Fos Emp Id' => '1300']);
        $page = $this->get('/allocations/import/results')->assertOk()->assertSee('Download change report');
        preg_match('#/allocations/import/changes/([A-Za-z0-9]{32})#', $page->getContent(), $m);

        $csv = $this->get('/allocations/import/changes/' . $m[1])->assertOk()->streamedContent() ?: file_get_contents(storage_path('app/alloc-changes/' . $m[1] . '.csv'));
        $csv = str_replace('"', '', $csv);
        $this->assertStringContainsString('Loan No,Customer Name,Changed Field,Old Value,New Value,File Row', $csv);
        $this->assertStringContainsString('1010210000777777,AKSHAY RAMGUDE,Total Due Amount,21191.00,30000', $csv);
        $this->assertStringContainsString('FOS (allocation),FOS 1220,FOS 1300', $csv);
        $this->assertStringContainsString('Bkt,1,2', $csv);
        $this->get('/allocations/import/changes/not-a-real-token')->assertNotFound();
    }

    public function test_upload_in_bank_format(): void
    {
        $this->setUpData();
        $csv = implode("\t", AllocationImportController::COLUMNS) . "\n"
            . $this->row(['Loan No' => '1010210000123456']) . "\n"
            . $this->row(['Loan No' => '1.01021E+15', 'Customer Name' => 'LOST DIGITS']) . "\n"
            . $this->row(['Loan No' => '1010210000999999', 'Fos Emp Id' => '9999']) . "\n";
        $file = UploadedFile::fake()->createWithContent('alloc.csv', $csv);

        $this->post('/allocations/import', ['file' => $file])->assertRedirect('/allocations/import')
            ->assertSessionHas('success', '2 case(s) created, 0 updated, 3 allocation(s) made.');

        $case = CollectionCase::where('case_no', '1010210000123456')->first();
        $this->assertNotNull($case);
        $this->assertEquals('21191.00', $case->outstanding_amount);   // Total Due blank -> Pos
        $this->assertEquals('1', $case->bucket);
        $this->assertEquals('2025-06-08', $case->allocation_date->toDateString());
        $this->assertEquals('9876543210', $case->mobile);
        $this->assertEquals('ROLLBACK', $case->source_case_status);
        $this->assertNotNull($case->branch_id);
        $this->assertEquals(2, CaseAllocation::where('case_id', $case->id)->whereNull('released_at')->count());
        $this->assertNull(CollectionCase::where('customer_name', 'LOST DIGITS')->first());
        $this->assertEquals(0, CaseAllocation::where('case_id', CollectionCase::where('case_no', '1010210000999999')->value('id'))->where('role_type', 'FOS')->count());

        // re-upload = update, no duplicate allocation
        $this->post('/allocations/import', ['file' => UploadedFile::fake()->createWithContent('a.csv', implode("\t", AllocationImportController::COLUMNS) . "\n" . $this->row(['Loan No' => '1010210000123456', 'Total Due Amount' => '5000']))])
            ->assertSessionHas('success', '0 case(s) created, 1 updated, 0 allocation(s) made.');
        $this->assertEquals('5000.00', $case->fresh()->outstanding_amount);
        $this->get('/allocations')->assertOk()->assertSee('Upload Allocation File');
        $this->get('/allocations/import')->assertOk();
        $this->get('/allocations/import/template')->assertOk();
    }

    public function test_xlsx_upload(): void
    {
        $this->setUpData();
        $path = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE);
        $cols = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $mk = function (array $vals, int $r) use ($cols) {
            $x = '<row r="' . $r . '">';
            foreach (array_values($vals) as $i => $v) {
                $x .= '<c r="' . (($i >= 26 ? $cols[intdiv($i, 26) - 1] : '') . $cols[$i % 26]) . $r . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $v) . '</t></is></c>';
            }

            return $x . '</row>';
        };
        $data = array_merge(array_fill_keys(AllocationImportController::COLUMNS, ''), ['Loan No' => 'LN-77', 'Customer Name' => 'XL Person', 'Fos Emp Id' => '1220', 'Total Due Amount' => '1,200']);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet><sheetData>' . $mk(array_combine(AllocationImportController::COLUMNS, AllocationImportController::COLUMNS), 1) . $mk($data, 2) . '</sheetData></worksheet>');
        $zip->close();

        $this->post('/allocations/import', ['file' => new UploadedFile($path, 'a.xlsx', null, null, true)])
            ->assertSessionHas('success', '1 case(s) created, 0 updated, 1 allocation(s) made.');
        $this->assertEquals('1200.00', CollectionCase::where('case_no', 'LN-77')->value('outstanding_amount'));
    }
}
