<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Collection Transaction Upload: the Transaction Report format (LOAN_YEAR ... APPROVED_BY). */
class CollectionTransactionUploadTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = 'LOAN_YEAR,LOAN_MONTH,Loan No,Receipt No,Payee Type,Place Contacted,Instrument Type,"Txn Date & Time",Bank Name,NPA STAGE,EMI Amount,CBC Amount,LPP Amount,Other Amount,Total Amount,Remarks,CASE_TYPE,APPROVED_BY';

    private function upload(User $u, string $csv)
    {
        $file = UploadedFile::fake()->createWithContent('Transaction_Report.csv', self::HEAD . "\n" . $csv);
        $this->actingAs($u)->post(route('collections.import.source'), ['import_from' => 'file', 'file' => $file, 'has_header' => 1])
            ->assertRedirect(route('collections.import.mapping'));
        $this->actingAs($u)->post(route('collections.import.mapping.save'), [
            'mapping' => session('coll_import')['mapping'],
        ])->assertRedirect(route('collections.import.validate'));
        $this->actingAs($u)->post(route('collections.import.store'))->assertRedirect(route('collections.import.results'));

        return session('coll_import_result');
    }

    public function test_transaction_report_rows_become_receipts(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('Manager');

        $fos = Employee::forceCreate(['employee_id' => 'F1', 'name_as_per_aadhaar' => 'Fos One', 'employee_status' => 'active']);
        Employee::forceCreate(['employee_id' => '1032', 'name_as_per_aadhaar' => 'Approver Name', 'employee_status' => 'active']);
        $case = CollectionCase::forceCreate(['case_no' => '1010210000000555', 'customer_name' => 'T', 'loan_account_no' => '1010210000000555',
            'status' => 'unpaid', 'outstanding_amount' => 50000, 'pos_amount' => 50000, 'allocation_date' => '2026-09-01']);
        CaseAllocation::forceCreate(['case_id' => $case->id, 'employee_id' => $fos->id, 'role_type' => 'FOS', 'allocated_at' => now()]);

        $res = $this->upload($u, implode("\n", [
            '2026,9,1010210000000555,0,,,Cash,30-09-2026 12:34,,,0,0,0,1,1,,SETTLEMENT,1032',
            '2026,9,1010210000000555,0,Customer,Home,Cash,03-09-2026 11:17,,NPA,1,2,3,0,6,,REGULAR,',
            '2026,9,1010210000000555,0,,,Cash,03-09-2026 13:15,,,0,0,0,2,2,,FORECLOUSRE,1032',
        ]));
        $this->assertSame(3, $res['stats']['created']);

        $r = CollectionReceipt::orderBy('id')->get();
        $this->assertCount(3, $r);
        // receipt number 0 = generated
        $this->assertStringStartsWith('RCP-', $r[0]->receipt_no);
        $this->assertNotSame($r[0]->receipt_no, $r[1]->receipt_no);
        // Instrument Type, Txn date, Total Amount and the amount parts
        $this->assertSame('cash', $r[1]->mode);
        $this->assertSame('2026-09-03', $r[1]->collected_on->toDateString());
        $this->assertEquals(6, $r[1]->amount);
        $this->assertEquals([1, 2, 3, 0], [$r[1]->total_emi, $r[1]->cbc_amount, $r[1]->lpp_amount, $r[1]->other_amount]);
        $this->assertSame('customer', $r[1]->payee_type);
        // CASE_TYPE
        $this->assertSame(['settlement', 'emi', 'foreclosure'], $r->pluck('receipt_type')->all());
        // APPROVED_BY filled = approved by that employee; blank = pending
        $this->assertSame(['verified', 'pending', 'verified'], $r->pluck('status')->all());
        $this->assertSame('Approver Name', $r[0]->approved_by_name);
        $this->assertNull($r[1]->approved_by_name);
        // no FOS column: the case's FOS gets the receipt
        $this->assertSame([$fos->id, $fos->id, $fos->id], $r->pluck('collected_by')->all());
    }

    public function test_sidebar_and_template_use_the_transaction_format(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('Manager');
        $this->actingAs($u)->get(route('collections.import'))->assertOk()->assertSee('Collection Transaction Upload')->assertDontSee('Collection Data Upload');
        $csv = $this->actingAs($u)->get(route('collections.import.template'))->streamedContent();
        $this->assertStringStartsWith('LOAN_YEAR,LOAN_MONTH,"Loan No","Receipt No","Payee Type","Place Contacted","Instrument Type","Txn Date & Time"', $csv);
        $this->assertStringContainsString('APPROVED_BY', $csv);
    }
}
