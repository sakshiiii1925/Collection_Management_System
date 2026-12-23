<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Agency;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\FollowUp;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CollectionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $this->seed([PermissionSeeder::class, RolePermissionSeeder::class]);
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    private function employee(string $type, ?User $user = null): Employee
    {
        static $n = 0;
        $n++;
        $e = Employee::create([
            'employee_id' => 'E' . $n, 'name_as_per_aadhaar' => "$type Person $n", 'employee_status' => 'active',
        ]);
        if ($user) {
            $e->user_id = $user->id; // not mass-assignable, same as EmployeeLoginController
            $e->save();
        }
        EmployeeOfficeDetail::create(['employee_id' => $e->id, 'employee_type' => $type]);

        return $e;
    }

    private function makeCase(array $over = []): CollectionCase
    {
        static $c = 0;
        $c++;

        return CollectionCase::create($over + [
            'case_no' => 'T-' . $c, 'customer_name' => 'Customer ' . $c, 'outstanding_amount' => 10000, 'dpd' => 45,
        ]);
    }

    public function test_manager_dashboard_renders_with_and_without_data(): void
    {
        $m = $this->user('Manager');
        $this->actingAs($m)->get(route('manager.dashboard'))->assertOk()->assertSee('Active Cases');

        $this->makeCase();
        $this->actingAs($m)->get(route('manager.dashboard'))->assertOk()->assertSee('Needs Allocation');
    }

    public function test_case_crud_and_bucket_from_dpd(): void
    {
        $m = $this->user('Manager');
        $branch = Branch::create(['agency_id' => Agency::create(['name' => 'A', 'code' => 'A1', 'status' => 'active'])->id,
            'name' => 'Pune', 'code' => 'PN', 'status' => 'active']);

        $this->actingAs($m)->post(route('cases.store'), [
            'customer_name' => 'Ramesh', 'outstanding_amount' => 25000, 'dpd' => 75, 'status' => 'unpaid', 'branch_id' => $branch->id,
        ])->assertRedirect();

        $case = CollectionCase::first();
        $this->assertSame('3', $case->bucket);
        $this->assertStringStartsWith('CASE-', $case->case_no);
        $this->assertSame($branch->agency_id, $case->agency_id);

        $this->actingAs($m)->put(route('cases.update', $case), [
            'customer_name' => 'Ramesh', 'outstanding_amount' => 25000, 'dpd' => 120, 'status' => 'unpaid',
        ])->assertRedirect();
        $this->assertSame('4', $case->fresh()->bucket);

        $this->actingAs($m)->get(route('cases.index'))->assertOk()->assertSee('Ramesh');
        $this->actingAs($m)->get(route('cases.show', $case))->assertOk();
    }

    public function test_allocation_replaces_previous_owner_and_keeps_history(): void
    {
        $m = $this->user('Manager');
        $case = $this->makeCase();
        $fos1 = $this->employee('FOS');
        $fos2 = $this->employee('FOS');
        $tco = $this->employee('TCO');

        $this->actingAs($m)->post(route('allocations.assign'), ['case_ids' => [$case->id], 'fos_employee_id' => $fos1->id, 'tco_employee_id' => $tco->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($m)->post(route('allocations.assign'), ['case_ids' => [$case->id], 'fos_employee_id' => $fos2->id]);

        $this->assertSame(2, CaseAllocation::whereNull('released_at')->count());           // fos2 + tco
        $this->assertSame(3, CaseAllocation::count());                                      // fos1 kept as history
        $this->assertSame($fos2->id, $case->currentFos()->first()->employee_id);
        $this->assertSame(0, CollectionCase::unallocated()->count());
    }

    public function test_cannot_assign_wrong_employee_type(): void
    {
        $m = $this->user('Manager');
        $case = $this->makeCase();
        $tco = $this->employee('TCO');

        $this->actingAs($m)->post(route('allocations.assign'), ['case_ids' => [$case->id], 'fos_employee_id' => $tco->id])
            ->assertSessionHasErrors('fos_employee_id');
        $this->assertSame(0, CaseAllocation::count());
    }

    public function test_followup_schedule_complete_updates_case(): void
    {
        $m = $this->user('Manager');
        $case = $this->makeCase();

        $this->actingAs($m)->post(route('follow-ups.store', $case), ['due_date' => today()->toDateString(), 'mode' => 'call'])->assertSessionHasNoErrors();
        $f = FollowUp::first();

        $ptp = \App\Models\PtpMaster::where('sub_code', 'PTP')->where('type', 'TC')->first();

        // promise needs date + amount
        $this->actingAs($m)->put(route('follow-ups.complete', $f), ['ptp_master_id' => $ptp->id])
            ->assertSessionHasErrors(['promise_date', 'promise_amount']);

        $this->actingAs($m)->put(route('follow-ups.complete', $f), [
            'ptp_master_id' => $ptp->id, 'promise_date' => today()->addDays(3)->toDateString(), 'promise_amount' => 5000,
            'next_due_date' => today()->addDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertSame('unpaid', $case->fresh()->status); // a promise no longer changes the case status
        $this->assertSame('completed', $f->fresh()->status);
        $this->assertSame('PTP', $f->fresh()->ptp_sub_code);
        $this->assertSame('promise_to_pay', $f->fresh()->outcome);
        $this->assertSame(1, FollowUp::pending()->count()); // next one auto-scheduled
        $this->actingAs($m)->get(route('follow-ups.index', ['tab' => 'today']))->assertOk();
    }

    public function test_collection_verify_flow_closes_case_and_blocks_overpayment(): void
    {
        $m = $this->user('Manager');
        $case = $this->makeCase(['outstanding_amount' => 10000]);

        $this->actingAs($m)->post(route('collections.store'), [
            'case_id' => $case->id, 'amount' => 4000, 'mode' => 'cash', 'collected_on' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $r1 = CollectionReceipt::first();
        $this->assertSame('pending', $r1->status);
        $this->assertSame(10000.0, $case->fresh()->balance());          // pending does not count yet

        // non-cash needs a reference
        $this->actingAs($m)->post(route('collections.store'), [
            'case_id' => $case->id, 'amount' => 100, 'mode' => 'upi', 'collected_on' => today()->toDateString(),
        ])->assertSessionHasErrors('reference_no');

        // cannot exceed balance (10000 - 4000 pending)
        $this->actingAs($m)->post(route('collections.store'), [
            'case_id' => $case->id, 'amount' => 6500, 'mode' => 'cash', 'collected_on' => today()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->actingAs($m)->post(route('collections.verify', $r1))->assertSessionHasNoErrors();
        $this->assertSame('unpaid', $case->fresh()->status); // status is not changed automatically
        $this->assertSame(6000.0, $case->fresh()->balance());

        $this->actingAs($m)->post(route('collections.store'), [
            'case_id' => $case->id, 'amount' => 6000, 'mode' => 'cash', 'collected_on' => today()->toDateString(),
        ]);
        $this->actingAs($m)->post(route('collections.verify', CollectionReceipt::latest('id')->first()));
        $this->assertSame('normal', $case->fresh()->status); // 10000 collected = the whole Total Due

        // a fully paid case takes no more money (balance is 0), and verified receipts can't be deleted
        $this->actingAs($m)->post(route('collections.store'), [
            'case_id' => $case->id, 'amount' => 1, 'mode' => 'cash', 'collected_on' => today()->toDateString(),
        ])->assertSessionHasErrors(); // the case is NORMAL now, so it is closed for more collections
        $this->actingAs($m)->delete(route('collections.destroy', $r1))->assertSessionHasErrors('receipt');
        $this->assertSame(2, CollectionReceipt::count());

        $this->actingAs($m)->get(route('collections.index'))->assertOk();
        $this->actingAs($m)->get(route('collections.export'))->assertOk();
    }

    public function test_reject_requires_reason_and_does_not_count(): void
    {
        $m = $this->user('Manager');
        $case = $this->makeCase();
        $this->actingAs($m)->post(route('collections.store'), ['case_id' => $case->id, 'amount' => 500, 'mode' => 'cash', 'collected_on' => today()->toDateString()]);
        $r = CollectionReceipt::first();

        $this->actingAs($m)->post(route('collections.reject', $r))->assertSessionHasErrors('remarks');
        $this->actingAs($m)->post(route('collections.reject', $r), ['remarks' => 'Bad entry'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $r->fresh()->status);
        $this->assertSame('unpaid', $case->fresh()->status);
    }

    public function test_fos_only_sees_own_cases_and_cannot_verify_or_assign(): void
    {
        $fosUser = $this->user('FOS');
        $fos = $this->employee('FOS', $fosUser);
        $other = $this->employee('FOS');
        $mine = $this->makeCase(['customer_name' => 'Mine Customer']);
        $theirs = $this->makeCase(['customer_name' => 'Theirs Customer']);
        CaseAllocation::create(['case_id' => $mine->id, 'employee_id' => $fos->id, 'role_type' => 'FOS']);
        CaseAllocation::create(['case_id' => $theirs->id, 'employee_id' => $other->id, 'role_type' => 'FOS']);

        $this->actingAs($fosUser)->get(route('cases.index'))->assertOk()->assertSee('Mine Customer')->assertDontSee('Theirs Customer');
        $this->actingAs($fosUser)->get(route('cases.show', $theirs))->assertForbidden();
        $this->actingAs($fosUser)->post(route('follow-ups.store', $theirs), ['due_date' => today()->toDateString(), 'mode' => 'call'])->assertForbidden();

        // FOS can record a collection on their own case, not on someone else's
        $this->actingAs($fosUser)->post(route('collections.store'), ['case_id' => $mine->id, 'amount' => 100, 'mode' => 'cash', 'collected_on' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame($fos->id, CollectionReceipt::first()->collected_by);
        $this->actingAs($fosUser)->post(route('collections.store'), ['case_id' => $theirs->id, 'amount' => 100, 'mode' => 'cash', 'collected_on' => today()->toDateString()])
            ->assertSessionHasErrors('case_id');

        // no verify / assign / case create rights (app redirects denied users to their own dashboard)
        $receipt = CollectionReceipt::first();
        $this->actingAs($fosUser)->post(route('collections.verify', $receipt))->assertRedirect(route('fos.dashboard'));
        $this->assertSame('pending', $receipt->fresh()->status);

        $before = CaseAllocation::count();
        $this->actingAs($fosUser)->post(route('allocations.assign'), ['case_ids' => [$mine->id], 'fos_employee_id' => $other->id])
            ->assertRedirect(route('fos.dashboard'));
        $this->assertSame($before, CaseAllocation::count());

        $this->actingAs($fosUser)->get(route('cases.create'))->assertRedirect(route('fos.dashboard'));
    }

    public function test_csv_import_creates_cases_skips_duplicates_and_reports_bad_rows(): void
    {
        $m = $this->user('Manager');
        $csv = "case_no,customer_name,mobile,outstanding_amount,dpd\n"
            . "IMP-1,Alpha,9876543210,1000,10\n"
            . "IMP-1,Alpha dup,9876543210,1000,10\n"
            . ",Beta,,2500.50,95\n"
            . "IMP-3,,,100,1\n"
            . "IMP-4,Bad Mobile,123,100,1\n";
        $file = UploadedFile::fake()->createWithContent('cases.csv', $csv);

        $this->actingAs($m)->post(route('cases.import.store'), ['file' => $file])
            ->assertRedirect(route('cases.import'))
            ->assertSessionHas('success')
            ->assertSessionHas('import_errors', fn ($e) => count($e) === 2);

        $this->assertSame(2, CollectionCase::count());
        $this->assertSame('4', CollectionCase::where('customer_name', 'Beta')->value('bucket'));
        $this->actingAs($m)->get(route('cases.import.template'))->assertOk();
    }

    public function test_permission_migration_is_additive_for_existing_installs(): void
    {
        $m = $this->user('Manager');
        // Simulate an existing install: admin customised Manager and the new permissions don't exist yet
        \Spatie\Permission\Models\Permission::whereIn('name', ['cases.view', 'followups.view'])->delete();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
        \Spatie\Permission\Models\Role::findByName('Manager')->revokePermissionTo('reports.view');

        (include database_path('migrations/2026_11_26_100400_add_case_follow_up_collection_permissions.php'))->up();

        $role = \Spatie\Permission\Models\Role::findByName('Manager');
        $this->assertTrue($role->hasPermissionTo('cases.view'));
        $this->assertTrue($role->hasPermissionTo('followups.view'));
        $this->assertFalse($role->hasPermissionTo('reports.view'), 'must not undo admin customisation');
    }
}
