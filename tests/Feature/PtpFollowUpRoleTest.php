<?php

namespace Tests\Feature;

use App\Models\{CaseAllocation, CollectionCase, Employee, EmployeeOfficeDetail, FollowUp, PtpMaster, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder, RoleSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Follow-up results come from the PTP Master: TC codes for a TCO, FV codes for a FOS, shown on their dashboards. */
class PtpFollowUpRoleTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $type, int $n): array
    {
        $u = User::factory()->create();
        $u->assignRole($type);
        $e = Employee::unguarded(fn () => Employee::create(['employee_id' => "E$n", 'name_as_per_aadhaar' => "$type Person", 'user_id' => $u->id, 'employee_status' => 'active']));
        EmployeeOfficeDetail::unguarded(fn () => EmployeeOfficeDetail::create(['employee_id' => $e->id, 'employee_type' => $type]));

        return [$u, $e];
    }

    public function test_tco_and_fos_use_their_own_ptp_codes_on_the_dashboard(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        foreach (['TCO' => ['TC', 'FV', 'NC - BUSY', 'NC - NC VISIT'], 'FOS' => ['FV', 'TC', 'NC - NC VISIT', 'NC - BUSY']] as $type => [$own, $foreign, $seen, $hidden]) {
            [$u, $e] = $this->staff($type, $type === 'TCO' ? 1 : 2);
            $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => "C$type", 'customer_name' => "Cust $type", 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => 1]));
            CaseAllocation::create(['case_id' => $case->id, 'employee_id' => $e->id, 'role_type' => $type, 'allocated_at' => now()]);
            $f = FollowUp::create(['case_id' => $case->id, 'employee_id' => $e->id, 'due_date' => today(), 'mode' => $type === 'TCO' ? 'call' : 'visit', 'status' => 'pending']);

            $html = $this->actingAs($u)->get(route(strtolower($type) . '.dashboard'))->assertOk()->assertSee('Record result')->getContent();
            $this->assertStringContainsString($seen, $html);
            $this->assertStringNotContainsString($hidden, $html);

            // a code of the other role is refused; a PTP code needs date + amount
            $foreignId = PtpMaster::where('type', $foreign)->value('id');
            $ptp = PtpMaster::where('sub_code', 'PTP')->where('type', $own)->first();
            $this->actingAs($u)->put(route('follow-ups.complete', $f), ['ptp_master_id' => $foreignId])->assertSessionHasErrors('ptp_master_id');
            $this->actingAs($u)->put(route('follow-ups.complete', $f), ['ptp_master_id' => $ptp->id])->assertSessionHasErrors(['promise_date', 'promise_amount']);
            $this->actingAs($u)->put(route('follow-ups.complete', $f), ['ptp_master_id' => $ptp->id, 'promise_date' => today()->addDay()->toDateString(), 'promise_amount' => 1000])
                ->assertSessionHasNoErrors();

            $this->assertSame('PTP', $f->fresh()->ptp_sub_code);
            $this->assertSame('unpaid', $case->fresh()->status);
            $this->actingAs($u)->get(route(strtolower($type) . '.dashboard'))->assertOk()->assertSee('This Month by PTP Code');
        }

        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin)->get(route('follow-ups.index', ['tab' => 'completed']))->assertOk()->assertSee('Action Code')->assertSee('PTP'); // result shows as its Action Code in the list format
        $this->actingAs($admin)->get(route('reports.follow-up-summary'))->assertOk();
        $this->actingAs($admin)->get(route('follow-ups.feedback'))->assertOk();
    }

    public function test_allocation_wise_feedback_on_dashboard(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        [$u, $e] = $this->staff('FOS', 7);
        $case = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'CF1', 'customer_name' => 'Alloc Cust', 'outstanding_amount' => 9000, 'status' => 'unpaid', 'bucket' => 2]));
        CaseAllocation::create(['case_id' => $case->id, 'employee_id' => $e->id, 'role_type' => 'FOS', 'allocated_at' => now()]);

        $this->actingAs($u)->get(route('fos.dashboard'))->assertOk()->assertSee('Allocation-wise Follow-up Feedback')->assertSee('Alloc Cust')->assertSee('No feedback yet');

        $rtp = PtpMaster::where('sub_code', 'NC')->where('type', 'FV')->first();
        $this->actingAs($u)->post(route('follow-ups.feedback.store', $case), ['ptp_master_id' => $rtp->id, 'remarks' => 'house locked', 'next_due_date' => today()->addDays(2)->toDateString()])
            ->assertSessionHasNoErrors();

        $f = FollowUp::where('status', 'completed')->first();
        $this->assertSame('NC', $f->ptp_sub_code);
        $this->assertSame($e->id, $f->employee_id);
        $this->assertSame('visit', $f->mode);
        $this->assertSame(1, FollowUp::pending()->count());
        $this->actingAs($u)->get(route('fos.dashboard'))->assertOk()->assertSee('house locked')->assertDontSee('No feedback yet');

        // a calling (TC) code is refused for a FOS
        $tc = PtpMaster::where('type', 'TC')->first();
        $this->actingAs($u)->post(route('follow-ups.feedback.store', $case), ['ptp_master_id' => $tc->id])->assertSessionHasErrors('ptp_master_id');
    }
}
