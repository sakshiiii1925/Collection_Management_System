<?php

namespace Tests\Feature;

use App\Models\{Branch, CaseAllocation, CollectionCase, Employee, EmployeeOfficeDetail, FollowUp, PtpMaster, User};
use Database\Seeders\{PermissionSeeder, RolePermissionSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** TCO / FOS see their own allocation and add customer responses; every other role only views them. */
class CustomerResponseRolesTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    private function person(string $role, ?string $type = null): array
    {
        $u = User::factory()->create();
        $u->assignRole($role);
        $e = Employee::unguarded(fn () => Employee::create(['employee_id' => 'E' . ++$this->n, 'name_as_per_aadhaar' => "$role Person {$this->n}", 'user_id' => $u->id, 'employee_status' => 'active']));
        EmployeeOfficeDetail::unguarded(fn () => EmployeeOfficeDetail::create(['employee_id' => $e->id, 'employee_type' => $type ?? $role]));

        return [$u, $e];
    }

    private function caseFor(Employee $e, string $role, string $name): CollectionCase
    {
        $c = CollectionCase::unguarded(fn () => CollectionCase::create(['case_no' => 'C' . ++$this->n, 'customer_name' => $name, 'outstanding_amount' => 5000, 'status' => 'unpaid', 'bucket' => 1]));
        CaseAllocation::create(['case_id' => $c->id, 'employee_id' => $e->id, 'role_type' => $role, 'allocated_at' => now()]);

        return $c;
    }

    public function test_tco_and_fos_see_only_their_allocation_and_can_add_responses(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);

        foreach (['TCO' => ['tco', 'TC'], 'FOS' => ['fos', 'FV']] as $role => [$slug, $ptpType]) {
            [$u, $e] = $this->person($role);
            [, $other] = $this->person($role);
            $mine = $this->caseFor($e, $role, "Mine $role");
            $theirs = $this->caseFor($other, $role, "Theirs $role");

            // the sidebar gives a TCO a "My Allocation" list that shows only their own cases
            if ($role === 'TCO') {
                $this->actingAs($u)->get(route('allocations.list'))->assertOk()->assertSee('My Allocation')->assertSee("Mine $role")->assertDontSee("Theirs $role");
            }
            $this->actingAs($u)->get(route("$slug.responses"))->assertOk()
                ->assertSee("Mine $role")->assertDontSee("Theirs $role")->assertSee('Add response');

            $ptp = PtpMaster::where('type', $ptpType)->where('sub_code', 'NC')->first() ?? PtpMaster::where('type', $ptpType)->first();
            $this->actingAs($u)->post(route('follow-ups.feedback.store', $mine), ['ptp_master_id' => $ptp->id, 'remarks' => "said $role"])->assertSessionHasNoErrors();
            $this->assertSame($e->id, FollowUp::where('case_id', $mine->id)->where('status', 'completed')->value('employee_id'));

            // not on a case allocated to someone else
            $this->actingAs($u)->post(route('follow-ups.feedback.store', $theirs), ['ptp_master_id' => $ptp->id])->assertForbidden();
            $this->assertSame(0, FollowUp::where('case_id', $theirs->id)->count());

            $this->actingAs($u)->get(route("$slug.responses"))->assertSee("said $role");
        }
    }

    public function test_other_roles_can_view_responses_but_not_add(): void
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        [$tcoU, $tco] = $this->person('TCO');
        [$fosU, $fos] = $this->person('FOS');
        $tcoCase = $this->caseFor($tco, 'TCO', 'Call Customer');
        $fosCase = $this->caseFor($fos, 'FOS', 'Visit Customer');
        $tcoPtp = PtpMaster::where('type', 'TC')->first();
        $fosPtp = PtpMaster::where('type', 'FV')->first();
        $this->actingAs($tcoU)->post(route('follow-ups.feedback.store', $tcoCase), ['ptp_master_id' => $tcoPtp->id, 'remarks' => 'told me tomorrow'])->assertSessionHasNoErrors();
        $this->actingAs($fosU)->post(route('follow-ups.feedback.store', $fosCase), ['ptp_master_id' => $fosPtp->id, 'remarks' => 'met at home'])->assertSessionHasNoErrors();

        foreach (['Super Admin', 'Manager', 'Product Manager', 'TCO Manager', 'TEAM LEADER', 'Branch Manager'] as $role) {
            [$u, $e] = $this->person($role, $role === 'Branch Manager' ? 'BRANCH MANAGER' : $role);
            if ($role === 'Branch Manager') {
                $b = Branch::create(['agency_id' => \App\Models\Agency::create(['code' => 'A1', 'name' => 'A1'])->id, 'code' => 'B1', 'name' => 'B1', 'branch_manager_id' => $e->id]);
                CollectionCase::whereIn('id', [$tcoCase->id, $fosCase->id])->update(['branch_id' => $b->id]);
            }
            if (in_array($role, ['TEAM LEADER', 'Product Manager'], true)) {
                CollectionCase::whereIn('id', [$tcoCase->id, $fosCase->id])->update([$role === 'TEAM LEADER' ? 'team_leader_id' : 'product_manager_id' => $e->id]);
            }

            if ($role === 'Product Manager') {
                // Product Manager works with FOS only: the TCO list is closed to them
                $this->actingAs($u)->get(route('tco.responses'))->assertForbidden();
            } else {
                $this->actingAs($u)->get(route('tco.responses'))->assertOk()->assertSee('Call Customer')->assertSee('told me tomorrow')->assertDontSee('Add response');
            }
            $this->actingAs($u)->get(route('fos.responses'))->assertOk()->assertDontSee('Add response');

            // no way to add: the server refuses it for every one of them (some roles are bounced to their dashboard instead of a 403)
            foreach ([[$tcoCase, $tcoPtp, 'TCO'], [$fosCase, $fosPtp, 'FOS']] as [$c, $p, $r]) {
                $this->assertContains($this->actingAs($u)->post(route('follow-ups.feedback.store', $c), ['ptp_master_id' => $p->id, 'role' => $r])->status(), [302, 403], $role);
            }
            // case page shows the response but has no form
            $this->actingAs($u)->get(route('cases.show', $tcoCase))->assertDontSee('crForm');
        }
        $this->assertSame(2, FollowUp::where('status', 'completed')->count());
    }
}
