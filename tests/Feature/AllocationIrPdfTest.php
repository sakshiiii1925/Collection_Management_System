<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllocationIrPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Manager');
        $this->actingAs($user);
    }

    private function loans(int $n): void
    {
        $fos = Employee::forceCreate(['employee_id' => 'F1', 'name_as_per_aadhaar' => 'Ravi Fos', 'employee_status' => 'active']);
        for ($i = 1; $i <= $n; $i++) {
            $case = CollectionCase::create(['case_no' => "L$i", 'loan_account_no' => "L$i", 'customer_name' => "Customer $i", 'finance_name' => 'HDFC',
                'product' => 'CC', 'outstanding_amount' => 1000, 'status' => 'unpaid', 'created_by' => auth()->id()]);
            CaseAllocation::create(['case_id' => $case->id, 'employee_id' => $fos->id, 'role_type' => 'FOS', 'allocated_by' => auth()->id(), 'allocated_at' => now()]);
        }
    }

    public function test_ir_report_downloads_as_pdf_with_all_columns(): void
    {
        $this->loans(80);
        $this->get('/allocations/report')->assertOk()->assertSee('value="pdf"', false);

        $r = $this->get('/allocations/report/download?format=pdf&year=' . now()->year)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf = $r->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);
        foreach (['Loan No', 'Customer Name', 'Case Type', 'L80', 'Customer 80'] as $text) {
            $this->assertStringContainsString("($text)", $pdf);
        }
        if ($path = getenv('PDF_SAMPLE')) {
            file_put_contents($path, $pdf);
        }
    }

    public function test_column_filter_applies_to_the_pdf(): void
    {
        $this->loans(3);
        $pdf = $this->get('/allocations/report/download?format=pdf&year=' . now()->year . '&f[1]=Customer%202')->assertOk()->getContent();

        $this->assertStringContainsString('(Customer 2)', $pdf);
        $this->assertStringNotContainsString('(Customer 3)', $pdf);
    }
}
