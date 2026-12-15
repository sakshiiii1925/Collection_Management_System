<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, CollectionReceipt, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReceiptApprovalPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_loan_no_opens_the_receipt_approval_page_and_it_can_be_approved(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');

        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'C1', 'loan_account_no' => 'LN-777', 'customer_name' => 'Asha Rao', 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => 2]));
        $r = CollectionReceipt::unguarded(fn () => CollectionReceipt::create([
            'receipt_no' => 'R1', 'case_id' => $case->id, 'amount' => 1200, 'mode' => 'cheque', 'collected_on' => today(), 'status' => 'pending',
            'total_emi' => 1000, 'cbc_amount' => 50, 'lpp_amount' => 25, 'other_amount' => 5, 'fc_amount' => 0, 'loan_reenter_amount' => 0,
            'cheque_no' => '123456', 'micr_no' => '400002001', 'bank_name' => 'HDFC Bank', 'cheque_date' => today(), 'remarks' => 'Collected at home',
        ]));

        $this->actingAs($admin)->get(route('collections.approval'))->assertOk()->assertSee(route('collections.approval.show', $r), false);

        // a case that is pending for approval opens its receipt approval page from the Pending for Approval list too
        $this->actingAs($admin)->get(route('collections.pending'))->assertOk()->assertSee(route('collections.approval.show', $r), false);

        $page = $this->actingAs($admin)->get(route('collections.approval.show', $r))->assertOk();
        foreach (['LN-777', 'Asha Rao', 'Total EMI Collection', 'CBC', 'LPP', 'Other Amount', 'Force Close Amount', 'Total Paid Amount', 'Re-Enter Amount',
                  'Payment Mode', 'Cheque/DD/TR No', '123456', 'Cheque/DD/TR Date', 'Cheque/DD MICR No', '400002001', 'HDFC Bank', 'Bucket',
                  'Approval', 'Case Status', 'Remark', 'Collected at home', 'Approved By', 'Approve'] as $text) {
            $page->assertSee($text);
        }

        $this->actingAs($admin)->post(route('collections.verify', $r), ['approved_by_name' => 'Ravi'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('collections.approval.show', $r))->assertOk()->assertSee('Approved')->assertSee('Ravi');
    }
}
