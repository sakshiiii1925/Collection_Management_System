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

        $this->actingAs($admin)->get(route('collections.approval'))->assertOk()->assertDontSee('LN-777'); // approved cases only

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

    public function test_manager_and_tco_can_correct_details_and_approve_from_the_page(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);

        foreach (['Manager', 'TCO'] as $i => $role) {
            $user = User::factory()->create();
            $user->assignRole($role);
            $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => "C$i", 'customer_name' => 'Asha', 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => '2']));
            $r = CollectionReceipt::create(['receipt_no' => "R$i", 'case_id' => $case->id, 'amount' => 1200, 'mode' => 'cash', 'collected_on' => today(), 'status' => 'pending']);
            if ($role === 'TCO') {
                // TCOs only see cases allocated to them
                $employee = \App\Models\Employee::create(['employee_id' => 'T1', 'name_as_per_aadhaar' => 'Tco One', 'employee_status' => 'active']);
                $employee->user_id = $user->id;
                $employee->save();
                \App\Models\EmployeeOfficeDetail::create(['employee_id' => $employee->id, 'employee_type' => 'TCO']);
                $case->allocations()->create(['employee_id' => $employee->id, 'role_type' => 'TCO', 'assigned_on' => today()]);
            }

            $input = ['amount' => 1500, 'loan_reenter_amount' => 1400, 'mode' => 'cheque', 'cheque_no' => '998877', 'cheque_date' => '05-DEC-2026',
                      'approved_bucket' => '1', 'case_status' => 'rollback', 'remarks' => 'Checked', 'approved_by_name' => 'Ravi'];

            $this->actingAs($user)->post(route('collections.approval.save', $r), $input)->assertSessionHasErrors('loan_reenter_amount');
            $this->assertSame('pending', $r->fresh()->status);

            $this->actingAs($user)->post(route('collections.approval.save', $r), ['loan_reenter_amount' => 1500] + $input)->assertSessionHasNoErrors();
            $r->refresh();
            $this->assertSame(['verified', '1500.00', '2026-12-05', '1', '998877'], [$r->status, $r->amount, $r->cheque_date->toDateString(), $r->approved_bucket, $r->reference_no]);
            $this->assertSame(['rollback', '2'], [$case->fresh()->status, $case->fresh()->bucket]); // the status chosen in the dropdown is set
            $this->actingAs($user)->get(route('collections.approval.show', $r))->assertOk()->assertSee('05-DEC-2026')->assertSee('Save changes');

            // an approved receipt can still be corrected; the approval date is kept
            $approvedAt = $r->verified_at->toDateTimeString();
            $this->actingAs($user)->post(route('collections.approval.save', $r), ['amount' => 1600, 'loan_reenter_amount' => 1600] + $input)->assertSessionHasNoErrors();
            $this->assertSame(['verified', '1600.00', $approvedAt], [$r->fresh()->status, $r->fresh()->amount, $r->fresh()->verified_at->toDateTimeString()]);
            $this->actingAs($user)->post(route('collections.approval.save', $r), ['amount' => 9000, 'loan_reenter_amount' => 9000] + $input)->assertSessionHasErrors('amount');
        }
    }

    public function test_case_status_dropdown_sets_the_status_when_approving(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $new = fn (string $no) => CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => $no, 'customer_name' => 'Asha', 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => '2']));
        $receipt = fn (CollectionCase $c, string $no) => CollectionReceipt::create(['receipt_no' => $no, 'case_id' => $c->id, 'amount' => 1200, 'mode' => 'cash', 'collected_on' => today(), 'status' => 'pending']);
        $input = ['amount' => 1200, 'loan_reenter_amount' => 1200, 'mode' => 'cash', 'approved_by_name' => 'Ravi'];

        // the dropdown lists the four statuses, with Auto first
        $r1 = $receipt($c1 = $new('S1'), 'RS1');
        $this->actingAs($admin)->get(route('collections.approval.show', $r1))->assertOk()
            ->assertDontSee('Auto (from collections)')->assertSee('<option value="unpaid" selected', false)->assertSee('FLOW')->assertSee('STABLE')->assertSee('ROLLBACK')->assertSee('NORMAL');

        // a chosen status is set when the receipt is approved
        $this->actingAs($admin)->post(route('collections.approval.save', $r1), $input + ['case_status' => 'rollback'])->assertSessionHasNoErrors();
        $this->assertSame('verified', $r1->fresh()->status);
        $this->assertSame(['rollback', 'ROLLBACK'], [$c1->fresh()->status, $c1->fresh()->source_case_status]);

        // the dropdown starts on the status the receipt leads to: 1200 of a 2000 Mad Amt is still FLOW, 2500 reaches it (STABLE)
        $r2 = $receipt($c2 = $new('S2'), 'RS2');
        $c2->update(['mad_amount' => 1000]);
        $this->actingAs($admin)->get(route('collections.approval.show', $r2))->assertOk()->assertSee('<option value="stable" selected', false);
        $this->actingAs($admin)->post(route('collections.approval.save', $r2), $input + ['case_status' => 'stable'])->assertSessionHasNoErrors();
        $this->assertSame('stable', $c2->fresh()->status);

        // and it can be changed again on an approved receipt
        $this->actingAs($admin)->post(route('collections.approval.save', $r2), $input + ['case_status' => 'normal'])->assertSessionHasNoErrors();
        $this->assertSame(['normal', 'NORMAL'], [$c2->fresh()->status, $c2->fresh()->source_case_status]);

        // the quick Verify button takes the same field
        $r3 = $receipt($c3 = $new('S3'), 'RS3');
        $this->actingAs($admin)->post(route('collections.verify', $r3), ['case_status' => 'normal'])->assertSessionHasNoErrors();
        $this->assertSame('normal', $c3->fresh()->status);
    }
}
