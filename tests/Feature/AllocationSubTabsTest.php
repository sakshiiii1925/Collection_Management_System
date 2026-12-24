<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllocationSubTabsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Employee $fos;
    private Employee $fos2;
    private Employee $tco;
    private Employee $tco2;
    private CollectionCase $case;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->user = User::factory()->create();
        $this->user->assignRole('Manager');
        $this->actingAs($this->user);

        $mk = function ($code, $name, $type, $office = []) {
            $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => $name, 'employee_status' => 'active']);
            EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => $type] + $office);

            return $e;
        };
        $this->fos = $mk('F1', 'Ravi Fos', 'FOS', ['product_manager_name' => 'Pratap PM']);
        $this->fos2 = $mk('F2', 'Other Fos', 'FOS', ['product_manager_name' => 'Someone Else']);
        $this->tco = $mk('T1', 'Sita Tco', 'TCO');
        $this->tco2 = $mk('T2', 'Gita Tco', 'TCO');

        $this->case = CollectionCase::create(['case_no' => 'L1', 'loan_account_no' => 'L1', 'customer_name' => 'Amit Kumar', 'finance_name' => 'HDFC',
            'product' => 'CC', 'outstanding_amount' => 1000, 'dpd' => 10, 'status' => 'unpaid', 'created_by' => $this->user->id]);
        $other = CollectionCase::create(['case_no' => 'L2', 'loan_account_no' => 'L2', 'customer_name' => 'Zed Other', 'finance_name' => 'BAJAJ',
            'product' => 'PL', 'outstanding_amount' => 500, 'dpd' => 45, 'status' => 'unpaid', 'created_by' => $this->user->id]);
        foreach ([[$this->case, $this->fos, 'FOS'], [$this->case, $this->tco, 'TCO'], [$other, $this->fos2, 'FOS']] as [$c, $e, $t]) {
            CaseAllocation::create(['case_id' => $c->id, 'employee_id' => $e->id, 'role_type' => $t, 'allocated_by' => $this->user->id, 'allocated_at' => now()]);
        }
    }

    public function test_sidebar_shows_all_sub_tabs(): void
    {
        $this->get('/allocations/list')->assertOk()->assertSee('Allocation List')->assertSee('Allocation Report (IR)')
            ->assertDontSee('Monthly Allocation')->assertSee('TCO Reallocation')->assertSee('Allocation Delete');
    }

    public function test_allocation_list_filters(): void
    {
        $this->case->update(['address' => 'Plot 5 Baramati', 'pos_amount' => 900, 'source_case_status' => 'Active', 'import_data' => ['Cbc' => '120', 'Lpp' => '45', 'Total Due Emi' => '3000', 'Alid' => 'AL77']]);
        $r = $this->get('/allocations/list')->assertOk()->assertSee('Amit Kumar')->assertSee('Zed Other');
        foreach (['Loan No', 'Customer Name', 'Case Status', 'Alid', 'FOS Name', 'Product', 'Bkt', 'Customer Resident Address', 'Emi Amount', 'Total Due Emi', 'Cbc', 'Lpp', 'Total Due Amount', 'Pos', 'Finance', 'Product Manager'] as $h) {
            $r->assertSeeInOrder(["{$h}</th>"], false);
        }
        $r->assertSee('AL77')->assertSee('Plot 5 Baramati')->assertSee('3,000.00')->assertSee('120.00')->assertSee('45.00')->assertSee('900.00');
        $this->get('/allocations/list?finance_name=HDFC')->assertOk()->assertSee('Amit Kumar')->assertDontSee('Zed Other');
        $this->get('/allocations/list?fos_employee_id=' . $this->fos->id)->assertOk()->assertSee('Amit Kumar')->assertDontSee('Zed Other');
        $this->get('/allocations/list?tco_employee_id=' . $this->tco->id)->assertOk()->assertSee('Amit Kumar')->assertDontSee('Zed Other');
        $this->get('/allocations/list?tco_employee_id=' . $this->tco2->id)->assertOk()->assertDontSee('Amit Kumar');
        $this->get('/allocations/list?product=PL')->assertOk()->assertSee('Zed Other')->assertDontSee('Amit Kumar');
        $this->get('/allocations/list?bucket=2')->assertOk()->assertSee('Zed Other')->assertDontSee('Amit Kumar');
        $this->get('/allocations/list?product_manager=' . urlencode('Pratap PM'))->assertOk()->assertSee('Amit Kumar')->assertDontSee('Zed Other');
    }

    public function test_report_download_by_year_and_month(): void
    {
        $this->get('/allocations/report')->assertOk()->assertSee('Download');
        $y = now()->year;
        $csv = $this->get("/allocations/report/download?year={$y}&month=" . now()->month)->assertOk()->streamedContent();
        $this->assertStringContainsString('Loan No', $csv);
        $this->assertStringContainsString('Amit Kumar', $csv);
        $this->assertStringContainsString('Pratap PM', $csv);
        $empty = $this->get('/allocations/report/download?year=' . ($y - 1))->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Amit Kumar', $empty);
    }

    public function test_report_page_lists_the_period_and_every_heading_has_a_value_filter(): void
    {
        $y = now()->year;
        $m = now()->month;
        $r = $this->get("/allocations/report?year={$y}&month={$m}")->assertOk()->assertSee('Amit Kumar')->assertSee('Zed Other')->assertSee('2</strong> loan(s)', false);
        foreach (['Loan No', 'Customer Name', 'Finance', 'Product', 'Fos Name', 'Product Manager', 'Tele Caller'] as $h) {
            $r->assertSee('title="Click to filter ' . $h . '"', false);
        }

        // the list behind a heading: every product in the period, sorted
        $values = fn (int $col, string $extra = '') => collect($this->getJson("/allocations/report/values?year={$y}&month={$m}&col={$col}{$extra}")->assertOk()->json('values'))->pluck('label')->all();
        $this->assertSame(['CC', 'PL'], $values(9));
        $this->assertSame(['Ravi Fos'], array_map(fn ($v) => preg_replace('/^\S+\s+/', '', $v), $values(14, '&q=ravi')));
        $this->assertSame(['HDFC'], $values(8, '&fv[9][]=CC')); // other headings' choices narrow the list
        $this->assertSame(['BAJAJ', 'HDFC'], $values(8, '&fv[8][]=HDFC')); // its own choice does not

        // choosing a value filters the table (and a text filter still works)
        $this->get("/allocations/report?year={$y}&month={$m}&fv[9][]=PL")->assertOk()->assertSee('Zed Other')->assertDontSee('Amit Kumar')->assertSee('match the filters');
        $this->get("/allocations/report?year={$y}&month={$m}&fv[9][]=PL&fv[9][]=CC")->assertOk()->assertSee('Zed Other')->assertSee('Amit Kumar');
        $this->get("/allocations/report?year={$y}&month={$m}&fv[8][]=HDFC&fv[9][]=PL")->assertOk()->assertSee('No allocation found')->assertDontSee('Amit Kumar');
        $this->get("/allocations/report?year={$y}&month={$m}&f[1]=amit")->assertOk()->assertSee('Amit Kumar')->assertDontSee('Zed Other');

        // the download keeps the page's choices
        $csv = $this->get("/allocations/report/download?year={$y}&month={$m}&format=csv&fv[8][]=BAJAJ")->assertOk()->streamedContent();
        $this->assertStringContainsString('Zed Other', $csv);
        $this->assertStringNotContainsString('Amit Kumar', $csv);
        $this->get('/allocations/report?year=' . ($y - 1))->assertOk()->assertDontSee('Amit Kumar');
    }

    public function test_changing_case_status_shows_in_the_ir_report_and_list(): void
    {
        $y = now()->year;
        $m = now()->month;
        $this->case->update(['source_case_status' => 'ROLLBACK']);
        $this->get("/allocations/report?year={$y}&month={$m}")->assertOk()->assertSee('ROLLBACK');

        $this->case->update(['status' => 'normal']); // changed in the app (e.g. on a receipt)

        $this->get("/allocations/report?year={$y}&month={$m}")->assertOk()->assertSee('NORMAL')->assertDontSee('ROLLBACK');
        $csv = $this->get("/allocations/report/download?year={$y}&month={$m}&format=csv")->assertOk()->streamedContent();
        $this->assertStringContainsString('NORMAL', $csv);
        $this->assertStringNotContainsString('ROLLBACK', $csv);

        // a status that comes with the allocation file is kept as it is
        $this->case->update(['source_case_status' => 'ACTIVE']);
        $this->assertSame('ACTIVE', $this->case->fresh()->source_case_status);
    }

    public function test_allocation_delete_by_fos_name(): void
    {
        $this->case->update(['import_data' => ['Total Due Emi' => '3000', 'Allocation' => 'Fresh']]);
        $r = $this->get('/allocations/delete?fos_name=Ravi')->assertOk()->assertSee('Amit Kumar')->assertSee('Remove')->assertDontSee('Zed Other');
        foreach (['Year', 'Month', 'Loan No', 'Customer Name', 'Total Due Emi', 'Total Due Amount', 'Bkt', 'Finance', 'Product', 'Case Status', 'Case Type'] as $h) {
            $r->assertSee("{$h}</th>", false);
        }
        $r->assertSee(now()->format('F'))->assertSee('3,000.00')->assertSee('Fresh');
        $this->get('/allocations/delete?fos_name=nobody')->assertOk()->assertSee('No FOS found');

        $this->post('/allocations/delete', ['fos_employee_id' => $this->fos->id, 'case_ids' => [$this->case->id]])->assertSessionHas('success');
        $this->assertSame(1, CaseAllocation::where('employee_id', $this->fos->id)->count());
        $this->assertSame(0, CaseAllocation::where('employee_id', $this->fos->id)->whereNull('released_at')->count());
        $this->assertSame(1, CaseAllocation::where('employee_id', $this->tco->id)->whereNull('released_at')->count()); // TCO untouched
    }

    public function test_tco_reallocation(): void
    {
        $this->get('/allocations/tco-reallocation')->assertOk()->assertSee('TCO ReAllocation')->assertSee('Sita Tco')->assertSee('Amit Kumar');
        $this->get('/allocations/tco-reallocation?tco_employee_id=' . $this->tco2->id)->assertOk()->assertDontSee('Amit Kumar');
        $this->get('/allocations/tco-reallocation?loan_no=L1')->assertOk()->assertSee('Amit Kumar');

        $this->post('/allocations/tco-reallocate', ['case_ids' => [$this->case->id], 'tco_employee_id' => $this->tco2->id])->assertSessionHasNoErrors();
        $live = CaseAllocation::where('case_id', $this->case->id)->whereNull('released_at')->pluck('employee_id', 'role_type');
        $this->assertSame($this->tco2->id, $live['TCO']);
        $this->assertSame($this->fos->id, $live['FOS']); // FOS untouched
        $this->post('/allocations/tco-reallocate', ['case_ids' => [$this->case->id], 'tco_employee_id' => $this->tco2->id])
            ->assertSessionHas('success', 'No change – the case(s) were already with Gita Tco.');
        $this->post('/allocations/tco-reallocate', ['case_ids' => [$this->case->id], 'tco_employee_id' => $this->fos->id])->assertSessionHasErrors('tco_employee_id');
    }

    public function test_monthly_allocation_and_download(): void
    {
        $y = now()->year; $m = now()->month;
        $this->get("/allocations/monthly?year={$y}&month={$m}")->assertOk()->assertSee('Ravi Fos')->assertSee('Other Fos');
        $this->get("/allocations/monthly?year={$y}&month={$m}&fos_employee_id={$this->fos->id}")->assertOk()->assertSee('<td>Ravi Fos</td>', false)->assertDontSee('<td>Other Fos</td>', false);

        $csv = $this->get("/allocations/monthly/download?year={$y}&month={$m}&fos_employee_id={$this->fos->id}")->assertOk()->streamedContent();
        $this->assertStringContainsString('Amit Kumar', $csv);
        $this->assertStringNotContainsString('Zed Other', $csv);
        $this->get("/allocations/monthly/download?year={$y}")->assertSessionHasErrors('month');
    }

    public function test_fos_role_cannot_use_delete_or_tco_reallocation(): void
    {
        $u = User::factory()->create();
        $u->assignRole('FOS');
        $this->actingAs($u);
        $this->get('/allocations/delete')->assertRedirect(route('fos.dashboard'));
        $this->get('/allocations/tco-reallocation')->assertRedirect(route('fos.dashboard'));
    }

    public function test_allocation_download_primary_and_cc(): void
    {
        $cc = CollectionCase::create(['case_no' => 'L3', 'loan_account_no' => 'L3', 'customer_name' => 'Card Holder', 'finance_name' => 'HDFC',
            'product' => 'CC', 'outstanding_amount' => 700, 'dpd' => 5, 'status' => 'unpaid', 'created_by' => $this->user->id]);
        CaseAllocation::create(['case_id' => $cc->id, 'employee_id' => $this->fos->id, 'role_type' => 'FOS', 'allocated_by' => $this->user->id, 'allocated_at' => now()]);

        $this->get('/allocations/download')->assertOk()->assertSee('Primary Report')->assertSee('CC Report')->assertSee('Download');
        $this->get('/allocations')->assertSee('Allocation Download');

        $primary = $this->get('/allocations/download/file?report_type=primary')->assertOk()->streamedContent();
        $this->assertStringContainsString('Zed Other', $primary);      // product PL
        $this->assertStringNotContainsString('Card Holder', $primary); // product CC
        $this->assertStringNotContainsString('Amit Kumar', $primary);  // product CC
        $this->assertStringContainsString('Total Due Emi', $primary);

        $ccCsv = $this->get('/allocations/download/file?report_type=cc')->assertOk()->streamedContent();
        $this->assertStringContainsString('Card Holder', $ccCsv);
        $this->assertStringContainsString('Amit Kumar', $ccCsv);
        $this->assertStringNotContainsString('Zed Other', $ccCsv);

        $this->get('/allocations/download/file?report_type=cc&finance_name=BAJAJ')->assertOk();
        $this->get('/allocations/download/file?report_type=bad')->assertSessionHasErrors('report_type');
    }

    public function test_super_admin_sidebar_has_no_per_role_dashboard_links(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Super Admin');
        $this->actingAs($admin)->get('/')->assertOk()->assertSee('Dashboard')
            ->assertDontSee(route('fos.dashboard'), false)->assertDontSee(route('branch-manager.dashboard'), false)
            ->assertDontSee(route('hr-executive.dashboard'), false);

        $hr = User::factory()->create();
        $hr->assignRole('HR Executive');
        $this->actingAs($hr)->get('/hr-executive/dashboard')->assertOk()->assertSee(route('fos.dashboard'), false);
    }

    public function test_list_shows_cases_without_mapping(): void
    {
        CollectionCase::create(['case_no' => 'L9', 'loan_account_no' => 'L9', 'customer_name' => 'Nobody Mapped', 'finance_name' => 'HDFC',
            'product' => 'PL', 'outstanding_amount' => 100, 'dpd' => 1, 'status' => 'unpaid', 'created_by' => $this->user->id]);
        $fosOnly = CollectionCase::create(['case_no' => 'L10', 'loan_account_no' => 'L10', 'customer_name' => 'Fos Only', 'finance_name' => 'HDFC',
            'product' => 'PL', 'outstanding_amount' => 100, 'dpd' => 1, 'status' => 'unpaid', 'created_by' => $this->user->id]);
        CaseAllocation::create(['case_id' => $fosOnly->id, 'employee_id' => $this->fos->id, 'role_type' => 'FOS', 'allocated_by' => $this->user->id, 'allocated_at' => now()]);

        $this->get('/allocations/list')->assertOk()->assertDontSee('Nobody Mapped')->assertSee('Fos Only');
        $this->get('/allocations/list?mapping=unallocated')->assertOk()->assertSee('Nobody Mapped')->assertDontSee('Fos Only')->assertDontSee('Amit Kumar');
        $this->get('/allocations/list?mapping=no_tco')->assertOk()->assertSee('Nobody Mapped')->assertSee('Fos Only')->assertSee('Zed Other')->assertDontSee('Amit Kumar');
        $this->get('/allocations/list?mapping=no_fos')->assertOk()->assertSee('Nobody Mapped')->assertDontSee('Fos Only');
        $this->get('/allocations/list?mapping=all')->assertOk()->assertSee('Nobody Mapped')->assertSee('Amit Kumar');
    }
}
