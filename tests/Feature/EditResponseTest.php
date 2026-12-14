<?php

namespace Tests\Feature;

use App\Models\{CollectionCase, FollowUp, PtpMaster, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_call_response_uses_list_format_and_responses_can_be_edited(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'E1', 'loan_account_no' => 'LN-EDIT', 'customer_name' => 'Edit Cust', 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => 1]));
        $f = FollowUp::create(['case_id' => $case->id, 'due_date' => today(), 'mode' => 'call', 'status' => 'completed', 'completed_at' => now(), 'remarks' => 'old note']);
        $this->actingAs($admin);

        $page = $this->get(route('follow-ups.call-response'))->assertOk();
        $page->assertSee('LN-EDIT')->assertSee('Edit</button>', false)->assertSee(route('follow-ups.response.update', $f), false)
            ->assertSee('Total  EMI')->assertSee('Contact Place')->assertDontSee('<th class="">Remark</th>', false);

        $ptp = PtpMaster::where('sub_code', 'PTP')->first();
        // a promise needs date + amount
        $this->put(route('follow-ups.response.update', $f), ['ptp_master_id' => $ptp->id, 'remarks' => 'x'])->assertSessionHasErrors(['promise_date', 'promise_amount']);
        $this->put(route('follow-ups.response.update', $f), ['ptp_master_id' => $ptp->id, 'remarks' => 'will pay', 'promise_date' => today()->addDays(3)->toDateString(), 'promise_amount' => 1500])->assertSessionHasNoErrors();
        $f->refresh();
        $this->assertSame('PTP', $f->ptp_sub_code);
        $this->assertSame('promise_to_pay', $f->outcome);
        $this->assertSame('will pay', $f->remarks);
        $this->assertEquals(1500, $f->promise_amount);
        $this->get(route('follow-ups.call-response'))->assertSee('1,500.00');

        // switching to a non-promise code clears the promise
        $other = PtpMaster::where('sub_code', '!=', 'PTP')->whereNotIn('sub_code', ['PAID', 'PD'])->get()->first(fn ($p) => PtpMaster::outcomeFor($p->sub_code) !== 'paid' && PtpMaster::outcomeFor($p->sub_code) !== 'promise_to_pay');
        $this->put(route('follow-ups.response.update', $f), ['ptp_master_id' => $other->id, 'remarks' => 'no luck'])->assertSessionHasNoErrors();
        $this->assertNull($f->fresh()->promise_date);

        // someone without the edit permission cannot
        $fos = User::factory()->create();
        $this->actingAs($fos)->put(route('follow-ups.response.update', $f), ['ptp_master_id' => $ptp->id])->assertForbidden();
    }

    public function test_action_code_column_shows_the_ptp_description(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $ptp = PtpMaster::where('bank_remark', 'like', '%NUMBER IS WRONG%')->first();
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'W1', 'loan_account_no' => 'LN-W', 'customer_name' => 'Wrong No', 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => 1]));
        FollowUp::create(['case_id' => $case->id, 'due_date' => today(), 'mode' => 'call', 'status' => 'completed', 'completed_at' => now(), 'ptp_master_id' => $ptp->id, 'ptp_sub_code' => $ptp->sub_code]);
        $this->actingAs($admin);

        $this->get(route('follow-ups.call-response'))->assertSee('WRONG NUMBER')->assertDontSee('CALL TO ALLOCATION NUMBER');
        $csv = $this->get(route('follow-ups.index', ['download' => 'csv']))->streamedContent();
        $this->assertStringContainsString('WRONG NUMBER', $csv);
        $this->assertStringNotContainsString('CALL TO ALLOCATION NUMBER', $csv);
    }
}
