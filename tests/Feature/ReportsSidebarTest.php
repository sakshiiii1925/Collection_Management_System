<?php

namespace Tests\Feature;

use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\FollowUp;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsSidebarTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_reports_sidebar_lists_both_reports_and_pages_render(): void
    {
        $admin = $this->user('Super Admin');
        $case = CollectionCase::create(['case_no' => 'R-1', 'customer_name' => 'Cust', 'outstanding_amount' => 10000, 'dpd' => 45]);

        $mk = fn ($no, $status, $by) => CollectionReceipt::create([
            'receipt_no' => $no, 'case_id' => $case->id, 'amount' => 1000, 'mode' => 'cash', 'collected_on' => today(),
            'status' => $status, 'verified_by' => $by, 'verified_at' => $by ? now() : null, 'created_by' => $admin->id,
        ]);
        $mk('RCP-1', 'verified', $admin->id);
        $mk('RCP-2', 'rejected', $admin->id);
        $mk('RCP-3', 'pending', null);

        FollowUp::create(['case_id' => $case->id, 'due_date' => today()->subDay(), 'mode' => 'call', 'status' => 'pending']);
        FollowUp::create(['case_id' => $case->id, 'due_date' => today(), 'mode' => 'call', 'status' => 'completed',
            'outcome' => 'promise_to_pay', 'promise_amount' => 500, 'completed_at' => now()]);

        $this->actingAs($admin)->get(route('reports.manager-approval'))
            ->assertOk()->assertSee('Manager Approval')->assertSee('Follow-up Summary')
            ->assertViewHas('totals', fn ($t) => $t['approved_count'] === 1 && $t['rejected_count'] === 1 && $t['pending_count'] === 1 && $t['pending_amount'] == 1000.0);

        $this->actingAs($admin)->get(route('reports.follow-up-summary'))
            ->assertOk()->assertViewHas('totals', fn ($t) => $t['total'] === 2 && $t['completed'] === 1 && $t['overdue'] === 1 && $t['ptp_amount'] == 500.0);

        $this->actingAs($admin)->get(route('reports.manager-approval.download'))->assertOk();
        $this->actingAs($admin)->get(route('reports.follow-up-summary.download'))->assertOk();
        $this->actingAs($admin)->get(route('reports.manager-checking.download', ['status' => 'pending']))->assertOk();
    }

    public function test_manager_wise_table_uses_fos_mapping_manager(): void
    {
        $admin = $this->user('Super Admin');
        $fos = \App\Models\Employee::create(['employee_id' => 'F1', 'name_as_per_aadhaar' => 'Fos One', 'employee_status' => 'active']);
        \App\Models\EmployeeOfficeDetail::create(['employee_id' => $fos->id, 'employee_type' => 'FOS', 'manager_name' => '1104  RAVINDRA JADHAV']);
        $case = CollectionCase::create(['case_no' => 'M-1', 'customer_name' => 'C', 'outstanding_amount' => 5000, 'dpd' => 30]);
        \App\Models\CaseAllocation::create(['case_id' => $case->id, 'employee_id' => $fos->id, 'role_type' => 'FOS']);
        CollectionReceipt::create(['receipt_no' => 'RCP-9', 'case_id' => $case->id, 'amount' => 700, 'mode' => 'cash',
            'collected_on' => today(), 'status' => 'pending', 'created_by' => $admin->id]);

        $this->actingAs($admin)->get(route('reports.manager-approval'))
            ->assertOk()->assertSee('1104  RAVINDRA JADHAV');
    }

    public function test_users_without_reports_permission_are_blocked(): void
    {
        $fos = $this->user('FOS');
        $this->actingAs($fos)->get(route('reports.manager-approval'))->assertRedirect(route('fos.dashboard'));
        $this->actingAs($fos)->get(route('reports.follow-up-summary'))->assertRedirect(route('fos.dashboard'));
    }

    public function test_ptp_master_is_seeded_listed_created_and_downloaded(): void
    {
        $admin = $this->user('Super Admin');

        $this->assertSame(179, \App\Models\PtpMaster::count());

        $this->actingAs($admin)->get(route('reports.ptp-master'))
            ->assertOk()->assertSee('PTP Master')->assertViewHas('count', 179);
        $this->actingAs($admin)->get(route('reports.ptp-master', ['type' => 'FV']))->assertViewHas('count', 68);

        $new = ['sub_code' => 'zzt', 'bank_remark' => 'Customer test  remark', 'remarks' => 'TEST', 'type' => 'tc'];
        $this->actingAs($admin)->post(route('reports.ptp-master.store'), $new)->assertRedirect(route('reports.ptp-master'));
        $this->assertDatabaseHas('ptp_masters', ['sub_code' => 'ZZT', 'bank_remark' => 'Customer test remark', 'type' => 'TC']);

        // exact duplicate is refused
        $this->actingAs($admin)->post(route('reports.ptp-master.store'), $new)->assertSessionHasErrors('sub_code');
        $this->assertSame(1, \App\Models\PtpMaster::where('sub_code', 'ZZT')->count());

        $this->actingAs($admin)->get(route('reports.ptp-master.download'))->assertOk();
    }

    public function test_only_permitted_roles_can_create_ptp_entries(): void
    {
        $tl = $this->user('TEAM LEADER'); // has reports.view, not ptp_master.create
        $this->actingAs($tl)->get(route('reports.ptp-master'))->assertOk()->assertDontSee('New PTP entry');
        $this->actingAs($tl)->post(route('reports.ptp-master.store'), ['sub_code' => 'X', 'bank_remark' => 'a', 'remarks' => 'b'])
            ->assertRedirect();
        $this->assertDatabaseMissing('ptp_masters', ['sub_code' => 'X']);
    }

    public function test_ptp_entry_can_be_edited_and_duplicates_are_refused(): void
    {
        $admin = $this->user('Super Admin');
        $a = \App\Models\PtpMaster::create(['sub_code' => 'AAA', 'bank_remark' => 'one', 'remarks' => 'R1', 'type' => 'TC']);
        $b = \App\Models\PtpMaster::create(['sub_code' => 'BBB', 'bank_remark' => 'two', 'remarks' => 'R2', 'type' => 'FV']);

        $this->actingAs($admin)->get(route('reports.ptp-master.edit', $a))->assertOk()->assertSee('Edit PTP Entry');

        $this->actingAs($admin)->put(route('reports.ptp-master.update', $a), ['sub_code' => 'aaa', 'bank_remark' => 'one fixed', 'remarks' => 'R1', 'type' => ''])
            ->assertRedirect(route('reports.ptp-master')); // the entry's own sub_code must not become a list filter
        $this->assertDatabaseHas('ptp_masters', ['id' => $a->id, 'bank_remark' => 'one fixed', 'type' => null]);

        // returns to the filtered list the user came from
        $this->actingAs($admin)->put(route('reports.ptp-master.update', $a), ['sub_code' => 'AAA', 'bank_remark' => 'one fixed', 'remarks' => 'R1', 'back' => ['search' => 'one', 'type' => 'TC', 'evil' => 'x']])
            ->assertRedirect(route('reports.ptp-master', ['search' => 'one', 'type' => 'TC']));

        // saving an entry unchanged is fine; making it equal to another entry is not
        $this->actingAs($admin)->put(route('reports.ptp-master.update', $b), ['sub_code' => 'BBB', 'bank_remark' => 'two', 'remarks' => 'R2', 'type' => 'FV'])->assertRedirect();
        $this->actingAs($admin)->put(route('reports.ptp-master.update', $b), ['sub_code' => 'AAA', 'bank_remark' => 'one fixed', 'remarks' => 'R1', 'type' => ''])
            ->assertSessionHasErrors('sub_code');
        $this->assertDatabaseHas('ptp_masters', ['id' => $b->id, 'sub_code' => 'BBB']);
    }

    public function test_users_without_edit_permission_cannot_edit_ptp(): void
    {
        $tl = $this->user('TEAM LEADER');
        $e = \App\Models\PtpMaster::create(['sub_code' => 'CCC', 'bank_remark' => 'x', 'remarks' => 'y']);
        $this->actingAs($tl)->get(route('reports.ptp-master'))->assertDontSee('bi-pencil', false);
        $this->actingAs($tl)->put(route('reports.ptp-master.update', $e), ['sub_code' => 'ZZZ', 'bank_remark' => 'x', 'remarks' => 'y'])->assertRedirect();
        $this->assertDatabaseHas('ptp_masters', ['id' => $e->id, 'sub_code' => 'CCC']);
    }
}
