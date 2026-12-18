<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\User;
use App\Services\ResolutionReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ResolutionReportTest extends TestCase
{
    use RefreshDatabase;

    private function give(Employee $fos, string $finance, string $product, string $bucket, string $status, float $pos, ?string $alloc = null): void
    {
        static $n = 0;
        $case = CollectionCase::forceCreate([
            'case_no' => 'R' . ++$n, 'customer_name' => 'Cust', 'finance_name' => $finance, 'product' => $product, 'bucket' => $bucket,
            'status' => $status, 'pos_amount' => $pos, 'outstanding_amount' => $pos, 'allocation_date' => '2026-12-05', 'dpd' => 10,
            'import_data' => $alloc ? ['Allocation' => $alloc] : null,
        ]);
        CaseAllocation::forceCreate(['case_id' => $case->id, 'employee_id' => $fos->id, 'role_type' => 'FOS', 'allocated_at' => now()]);
    }

    private function fos(string $code): Employee
    {
        $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => "Fos $code", 'employee_status' => 'active']);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => 'FOS', 'branch_name' => 'PUNE', 'finance_name' => 'HDFC']);

        return $e;
    }

    private function admin(): User
    {
        Role::findOrCreate('Super Admin', 'web');
        $u = User::forceCreate(['name' => 'Admin', 'email' => 'a@example.com', 'password' => bcrypt('x')]);
        $u->assignRole('Super Admin');

        return $u;
    }

    public function test_bucket_rows_flow_resolution_and_filters(): void
    {
        $a = $this->fos('F1');
        $b = $this->fos('F2');
        $this->give($a, 'HDFC', 'TW', 'BKT-1', 'unpaid', 100);
        $this->give($a, 'HDFC', 'TW', '1', 'stable', 300);
        $this->give($a, 'HDFC', 'TW', '1', 'rollback', 100);
        $this->give($a, 'HDFC', 'TW', '1', 'normal', 50);
        $this->give($b, 'MUTHOOT', 'CTG', '2', 'stable', 200);

        $r = (new ResolutionReport)->build($this->admin(), Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'));
        $this->assertSame(['BKT-1', 'BKT-2'], array_column($r['buckets'], 'label'));
        $b1 = $r['buckets'][0];
        $this->assertEquals(100, $b1['pos']['flow']);
        $this->assertEquals(450, $b1['pos']['resolution']);
        $this->assertEquals(550, $b1['pos']['total']);
        $this->assertEquals(81.82, $b1['pct']['resolution']);
        $this->assertSame(4, $b1['nos']['total']);
        $this->assertSame(3, $b1['nos']['resolution']);
        $this->assertEquals(750, $r['grand']['pos']['total']);

        $r = (new ResolutionReport)->build($this->admin2(), Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), ['finance' => 'muthoot', 'fos_id' => $b->id]);
        $this->assertCount(1, $r['buckets']);
        $r = (new ResolutionReport)->build($this->admin2(), Carbon::parse('2026-12-01'), Carbon::parse('2026-12-31'), ['product' => 'ctg']);
        $this->assertEquals(200, $r['grand']['pos']['total']);
    }

    private function admin2(): User
    {
        return User::first();
    }

    public function test_page_and_download_render(): void
    {
        $this->give($this->fos('F9'), 'HDFC', 'TW', '1', 'stable', 100);
        $admin = $this->admin();
        \Spatie\Permission\Models\Permission::findOrCreate('reports.view', 'web');
        \Spatie\Permission\Models\Permission::findOrCreate('reports.export', 'web');
        $admin->givePermissionTo(['reports.view', 'reports.export']);

        $this->actingAs($admin)->get(route('resolution.index', ['from' => '2026-12-01']))
            ->assertOk()->assertSee('BKT-1')->assertSee('Resolution');
        $this->actingAs($admin)->get(route('resolution.index', ['from' => '2026-12-01', 'download' => 'csv']))->assertOk();
        $this->actingAs($admin)->get(route('resolution.index', ['from' => '2026-12-01', 'download' => 'xlsx', 'detail' => 1, 'allocation' => 'ALLOCATED']))->assertOk();
    }

    public function test_allocation_filter_and_fos_detail(): void
    {
        $a = $this->fos('F5');
        $this->give($a, 'HDFC', 'TW', '1', 'stable', 300, 'ALLOCATED');
        $this->give($a, 'HDFC', 'TW', '1', 'unpaid', 100, 'PICKUP');
        $this->give($a, 'HDFC', 'TW', '1', 'stable', 50, 'Referral');
        $admin = $this->admin();
        $from = Carbon::parse('2026-12-01');
        $to = Carbon::parse('2026-12-31');

        $all = (new ResolutionReport)->build($admin, $from, $to);
        $this->assertCount(3, $all['details']);
        $this->assertEquals(450, $all['grand']['pos']['total']);

        $p = (new ResolutionReport)->build($admin, $from, $to, ['allocation' => 'pickup']);
        $this->assertEquals(100, $p['grand']['pos']['total']);
        $this->assertEquals(0, $p['grand']['pct']['resolution']);

        $r = (new ResolutionReport)->build($admin, $from, $to, ['allocation' => 'REFERAL']);
        $this->assertSame('REFERAL', $r['details'][0]['allocation']);
        $this->assertEquals(100, $r['details'][0]['pct']['resolution']);
        $this->assertStringContainsString('F5', $r['details'][0]['fos']);
    }

    public function test_sidebar_link_shows_for_fos_and_report_roles(): void
    {
        $this->seed([\Database\Seeders\PermissionSeeder::class, \Database\Seeders\RolePermissionSeeder::class]);
        foreach (['Super Admin', 'Manager', 'Branch Manager', 'Product Manager', 'TEAM LEADER', 'FOS'] as $role) {
            $u = User::factory()->create();
            $u->assignRole($role);
            $this->actingAs($u)->get(route('password.change'))->assertSee(route('resolution.index'), false);
            $this->actingAs($u)->get(route('resolution.index'))->assertOk();
        }
    }
}
