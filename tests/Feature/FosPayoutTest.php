<?php

namespace Tests\Feature;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\PayoutRule;
use App\Models\User;
use App\Services\PayoutCalculator;
use App\Support\PayoutRuleImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FosPayoutTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return base_path('tests/fixtures/fos_payout_structure.csv');
    }

    private function fos(string $code, string $branch, string $finance = 'HDFC'): Employee
    {
        $e = Employee::forceCreate(['employee_id' => $code, 'name_as_per_aadhaar' => "Fos $code", 'employee_status' => 'active']);
        EmployeeOfficeDetail::forceCreate(['employee_id' => $e->id, 'employee_type' => 'FOS', 'branch_name' => $branch, 'finance_name' => $finance]);

        return $e;
    }

    private function giveCase(Employee $fos, string $finance, string $product, string $bucket, string $status, float $pos, string $date = '2026-12-05'): CollectionCase
    {
        static $n = 0;
        $case = CollectionCase::forceCreate([
            'case_no' => 'C' . ++$n, 'customer_name' => 'Cust', 'finance_name' => $finance, 'product' => $product, 'bucket' => $bucket,
            'status' => $status, 'pos_amount' => $pos, 'outstanding_amount' => $pos, 'allocation_date' => $date, 'dpd' => 10,
        ]);
        CaseAllocation::forceCreate(['case_id' => $case->id, 'employee_id' => $fos->id, 'role_type' => 'FOS', 'allocated_at' => now()]);

        return $case;
    }

    private function load(): array
    {
        return (new PayoutRuleImporter)->import($this->fixture(), 'csv');
    }

    public function test_structure_file_is_loaded_and_checked(): void
    {
        $result = $this->load();

        $this->assertSame(1893, $result['imported']);
        $this->assertSame(1893, PayoutRule::count());
        // the Muthoot row with no case status is not loaded
        $this->assertCount(1, $result['skipped']);
        $this->assertStringContainsString('Row 1470', $result['skipped'][0]);
        // "95.01 - 900" next to percent slabs is read as 100 %
        $this->assertTrue(PayoutRule::where('branch_name', 'PANDHARPUR')->where('finance_name', 'MUTHOOT')->where('bucket', '1')->where('case_status', 'stable')->where('slab_from', 95.01)->value('slab_to') == 100);
        // write-off rows and Muthoot BKT-4 are POS-amount slabs
        $this->assertSame('amount', PayoutRule::where('product', 'WOFF-TW')->where('branch_name', 'SATARA')->where('case_status', 'regular')->first()->slab_basis);
        $this->assertSame('amount', PayoutRule::where('finance_name', 'MUTHOOT')->where('bucket', '4')->where('case_status', 'stable')->first()->slab_basis);
        $this->assertSame('percent', PayoutRule::where('finance_name', 'HDFC')->where('product', 'TW')->where('bucket', '1')->where('case_status', 'stable')->first()->slab_basis);
        $this->assertNotEmpty(array_filter($result['warnings'], fn ($w) => str_contains($w, 'overlap')));

        // a second upload replaces, never doubles
        $this->load();
        $this->assertSame(1893, PayoutRule::count());
    }

    public function test_percent_slab_payout_uses_group_resolution(): void
    {
        $this->load();
        $fos = $this->fos('F1', 'SATARA');
        // HDFC TW bucket 1: 9 stable + 1 unpaid = 90% -> slab 0-92 -> Payout 6% of POS
        foreach (range(1, 9) as $i) {
            $this->giveCase($fos, 'HDFC', 'TW', '1', 'stable', 100000);
        }
        $this->giveCase($fos, 'HDFC', 'TW', '1', 'unpaid', 100000);

        $r = (new PayoutCalculator)->calculate(now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 31));

        $this->assertCount(1, $r['lines']);
        $this->assertSame(10, $r['lines'][0]['allocated']);
        $this->assertSame(9, $r['lines'][0]['resolved']);
        $this->assertEquals(90.0, $r['lines'][0]['resolution_percent']);
        $this->assertEquals(54000.0, $r['totals']['payout']); // 9 x 6% x 1,00,000
        $this->assertSame(0, $r['totals']['unmatched']);
    }

    public function test_stable_and_rollback_slabs_use_their_own_resolution(): void
    {
        $this->load();
        $fos = $this->fos('F5', 'SATARA');
        // 1 stable + 19 rollback of 20: stable = 5% (STABLE slab 0-92 = 6%); stable + rollback = 100% (ROLLBACK slab 95-100 = 5%)
        $this->giveCase($fos, 'HDFC', 'TW', '1', 'stable', 100000);
        foreach (range(1, 19) as $i) {
            $this->giveCase($fos, 'HDFC', 'TW', '1', 'rollback', 100000);
        }

        $r = (new PayoutCalculator)->calculate(now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 31));

        $this->assertEquals(5.0, $r['lines'][0]['stable_percent']);
        $this->assertEquals(100.0, $r['lines'][0]['rollback_percent']);
        $this->assertEquals(6000 + 19 * 5000, $r['totals']['payout']);
    }

    public function test_higher_slab_when_resolution_improves_and_rate_per_case(): void
    {
        $this->load();
        $fos = $this->fos('F2', 'SATARA');
        // 10 of 10 resolved -> HDFC TW BKT-1 STABLE slab 95-100 -> 10%
        foreach (range(1, 10) as $i) {
            $this->giveCase($fos, 'HDFC', 'TW', '1', 'stable', 50000);
        }
        // AU HL BKT-1: flat Rs 200 per stable case, Rs 250 rollback
        $this->giveCase($fos, 'AU', 'HL', '1', 'stable', 1000);
        $this->giveCase($fos, 'AU', 'HL', '1', 'rollback', 1000);

        $r = (new PayoutCalculator)->calculate(now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 31));
        $byKey = collect($r['lines'])->keyBy(fn ($l) => $l['finance'] . $l['product']);

        $this->assertEquals(50000.0, $byKey['HDFCTW']['payout']); // 10 x 10% x 50,000
        $this->assertEquals(450.0, $byKey['AUHL']['payout']);
    }

    public function test_period_branch_and_no_slab_are_respected(): void
    {
        $this->load();
        $fos = $this->fos('F3', 'PUNE'); // PUNE has no TW structure
        $this->giveCase($fos, 'HDFC', 'TW', '1', 'stable', 10000);
        $this->giveCase($fos, 'HDFC', 'TW', '1', 'stable', 10000, '2026-11-20'); // outside the month

        $r = (new PayoutCalculator)->calculate(now()->setDate(2026, 12, 1), now()->setDate(2026, 12, 31));

        $this->assertSame(1, $r['totals']['allocated']);
        $this->assertSame(1, $r['totals']['unmatched']);
        $this->assertEquals(0.0, $r['totals']['payout']);
    }

    public function test_pages_import_and_fos_edit_panel(): void
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('Super Admin');
        $this->actingAs($u);

        $file = new UploadedFile($this->fixture(), 'structure.csv', 'text/csv', null, true);
        $this->post('/payouts/rules/import', ['file' => $file])->assertRedirect('/payouts/rules')->assertSessionHas('success');
        $this->assertSame(1893, PayoutRule::count());

        $this->get('/payouts/rules?branch=SATARA&finance=HDFC&product=TW')->assertOk()->assertSee('STABLE');
        $this->get('/payouts/rules?download=csv')->assertOk();

        $fos = $this->fos('F4', 'SATARA');
        $this->giveCase($fos, 'HDFC', 'TW', '1', 'stable', 1000, now()->toDateString());
        $this->get('/payouts')->assertOk()->assertSee('Fos F4')->assertSee('Monthly FOS Payout');
        $this->get('/payouts?download=csv')->assertOk();

        $fos->update(['product' => ['TW']]);
        $this->get('/fos-mapping/' . $fos->id . '/edit')->assertOk()->assertSee('Payout slabs for SATARA');

        // a login without payout permission is refused
        $this->actingAs(User::factory()->create())->get('/payouts')->assertForbidden();
    }
}
