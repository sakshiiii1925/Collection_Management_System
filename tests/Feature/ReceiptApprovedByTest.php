<?php

namespace Tests\Feature;

use App\Models\{CaseAllocation, CollectionCase, CollectionReceipt, Employee, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptApprovedByTest extends TestCase
{
    use RefreshDatabase;

    private function receipt(float $amount = 400): CollectionReceipt
    {
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'C' . uniqid(), 'customer_name' => 'Asha', 'outstanding_amount' => 1000, 'status' => 'unpaid', 'bucket' => 1]));

        return CollectionReceipt::unguarded(fn () => CollectionReceipt::create(['receipt_no' => 'R' . uniqid(), 'case_id' => $case->id, 'amount' => $amount, 'mode' => 'cash', 'collected_on' => today(), 'status' => 'pending']));
    }

    public function test_tco_and_manager_can_both_approve_and_record_who_approved(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);

        $tco = User::factory()->create();
        $tco->assignRole('TCO');
        $emp = Employee::create(['employee_id' => 'E1', 'name_as_per_aadhaar' => 'Tele Caller One', 'employee_status' => 'active']);
        $emp->user_id = $tco->id;
        $emp->save();
        $r = $this->receipt();
        CaseAllocation::create(['case_id' => $r->case_id, 'employee_id' => $emp->id, 'role_type' => 'TCO', 'allocated_at' => now()]);
        $this->actingAs($tco)->post(route('collections.verify', $r), ['approved_by_name' => 'Ravi Kumar'])->assertSessionHasNoErrors();
        $r->refresh();
        $this->assertSame('verified', $r->status);
        $this->assertSame('Ravi Kumar', $r->approved_by_name);
        $this->assertSame('TCO', $r->approved_by_role);
        $this->assertSame('unpaid', $r->case->fresh()->status); // never changed automatically

        $admin = User::factory()->create(['name' => 'Boss']);
        $admin->assignRole('Manager');
        $r2 = $this->receipt();
        $this->actingAs($admin)->post(route('collections.verify', $r2))->assertSessionHasNoErrors();
        $this->assertSame('Boss', $r2->fresh()->approved_by_name); // blank field falls back to the approver's own name
        $this->assertSame('Manager', $r2->fresh()->approved_by_role);
    }

    public function test_case_status_chosen_on_approval_is_set_and_auto_follows_the_collections(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $r = $this->receipt(400);
        $this->actingAs($admin)->post(route('collections.verify', $r), ['case_status' => 'rollback'])->assertSessionHasNoErrors();
        $this->assertSame('rollback', $r->case->fresh()->status); // a status chosen at approval is set (400 of 1000 alone would stay Flow)

        $b = $this->receipt(300);
        $this->actingAs($admin)->post(route('collections.bulk-verify'), ['action' => 'approve', 'receipt_ids' => [$b->id], 'approved_by_name' => 'Team Lead', 'case_status' => 'rollback'])->assertSessionHasNoErrors();
        $this->assertSame('Team Lead', $b->fresh()->approved_by_name);
        $this->assertSame('rollback', $b->case->fresh()->status); // bulk approval takes the chosen status too

        $full = $this->receipt(1000); // the whole Total Due is collected: with no status chosen (Auto) the collections decide
        $this->actingAs($admin)->post(route('collections.verify', $full), ['case_status' => ''])->assertSessionHasNoErrors();
        $this->assertSame('normal', $full->case->fresh()->status);

        $bad = $this->receipt();
        $this->actingAs($admin)->post(route('collections.verify', $bad), ['case_status' => 'nonsense'])->assertSessionHasErrors('case_status');
    }

    public function test_approval_screens_show_the_new_fields(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $tco = User::factory()->create();
        $tco->assignRole('TCO');
        $this->receipt();
        $this->actingAs($tco)->get(route('collections.approval'))->assertOk()->assertDontSee('Approved by (name)');
        $this->actingAs($tco)->get(route('collections.pending'))->assertOk()->assertDontSee('Approved by (name)')->assertDontSee('id="bulkForm"', false)->assertDontSee('id="checkAll"', false);
    }

    public function test_new_outcome_statuses_and_filters(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        // 100 collected against: a Mad Amt of 100 = stable, a Rollback Amt of 100 = rollback, a Total Due of 100 = normal, nothing = flow
        $setups = ['stable' => ['mad_amount' => 100], 'rollback' => ['import_data' => ['Rollback Amt' => 100]], 'normal' => ['outstanding_amount' => 100], 'unpaid' => []];
        foreach ($setups as $st => $setup) {
            $r = $this->receipt(100);
            $r->case->update($setup);
            $this->actingAs($admin)->post(route('collections.verify', $r), ['approved_by_name' => 'Anil'])->assertSessionHasNoErrors();
            $this->assertSame($st, $r->case->fresh()->status);
        }

        $a = $this->receipt(100);
        $a->case->update(['finance_name' => 'HDFC', 'product' => 'CC', 'bucket' => 3, 'customer_name' => 'Zed Special']);
        $b = $this->receipt(5000);
        $b->case->update(['finance_name' => 'ICICI', 'product' => 'PL', 'bucket' => 1]);
        CollectionReceipt::whereKey([$a->id, $b->id])->update(['status' => 'verified', 'approved_by_name' => 'Meera']);

        $see = fn (array $q, string $yes, string $no) => $this->actingAs($admin)->get(route('collections.approval', ['status' => 'verified'] + $q))->assertOk()->assertSee($yes)->assertDontSee($no);
        $see(['finance_name' => 'HDFC'], $a->receipt_no, $b->receipt_no);
        $see(['bucket' => 1], $b->receipt_no, $a->receipt_no);
        $see(['product' => 'PL'], $b->receipt_no, $a->receipt_no);
        $see(['amount_min' => 1000], $b->receipt_no, $a->receipt_no);
        $see(['search' => 'Zed'], $a->receipt_no, $b->receipt_no);
        $this->actingAs($admin)->get(route('collections.approval', ['status' => 'verified', 'approved_by' => 'Meera']))->assertOk()->assertSee($a->receipt_no)->assertSee($b->receipt_no)->assertSee('Approved By');
        $this->actingAs($admin)->get(route('collections.approval', ['status' => 'verified', 'case_status' => 'stable']))->assertOk()->assertDontSee($a->receipt_no);
        $this->actingAs($admin)->get(route('collections.sheet', ['status' => 'verified', 'finance_name' => 'HDFC']))->assertOk();
    }

    public function test_pending_list_sheet_and_approval_tab_use_the_pending_layout(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $r = $this->receipt(250);
        $r->update(['cbc_amount' => 11, 'yard_name' => 'North Yard', 'remarks' => 'check cheque']);

        $headings = ['Loan No', 'Customer Name', 'Finance', 'Product', 'Approval', 'Collection Mode', 'Payment Mode', 'Online Mode', 'Loan Bucket', 'Paid Amount', 'FOS Name', 'Total EMI', 'CBC', 'LPP', 'Other Amount', 'FC Amount', 'Settl. Amount', 'Re-Enter Amount', 'Cheque Dd Date', 'Cheque Dd No', 'Cheque Dd Micr No', 'Cheque Dd Bank Name', 'Receipts Made By', 'Receipts Made Name', 'Receipt No', 'Receipt Date', 'Repo Date', 'Repo Kit No', 'Yard Parking Date', 'Yard Name', 'Vehicle Model', 'Vehicle Reg No', 'Vehicle Engin No', 'Vehicle Chasis No', 'Repo Col Type', 'Repo Team', 'Vehicle Handover', 'Remarks', 'Loan Pos'];
        $this->assertCount(39, $headings);

        foreach ([route('collections.pending')] as $url) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->assertSee($r->receipt_no)->assertSee('North Yard')->getContent();
            $html = substr($html, strpos($html, '<thead'));
            $last = -1;
            foreach ($headings as $h) {
                $pos = strpos($html, '>' . $h . '<');
                $this->assertNotFalse($pos, $h);
                $this->assertGreaterThan($last, $pos, $h);
                $last = $pos;
            }
        }

        $res = $this->actingAs($admin)->get(route('collections.sheet', ['status' => 'pending']))->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'pn') . '.xlsx';
        file_put_contents($file, $res->streamedContent());
        $zip = new \ZipArchive();
        $zip->open($file);
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml') . $zip->getFromName('xl/sharedStrings.xml');
        foreach (['Vehicle Chasis No', 'Settl. Amount', 'North Yard', $r->receipt_no] as $needle) {
            $this->assertStringContainsString($needle, $xml);
        }
    }
}
