<?php

namespace Tests\Feature;

use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The resolution status follows the collections received against the allocation. */
class ResolutionFromCollectionsTest extends TestCase
{
    use RefreshDatabase;

    private function receipt(CollectionCase $case, float $amount, string $on, string $status = 'verified'): CollectionReceipt
    {
        static $n = 0;

        return CollectionReceipt::forceCreate(['receipt_no' => 'R' . ++$n, 'case_id' => $case->id, 'amount' => $amount, 'mode' => 'cash', 'collected_on' => $on, 'status' => $status]);
    }

    public function test_status_comes_from_the_amounts_collected_since_allocation(): void
    {
        $case = CollectionCase::forceCreate([
            'case_no' => '1010210000000099', 'customer_name' => 'T', 'loan_account_no' => '1010210000000099', 'status' => 'unpaid',
            'outstanding_amount' => 10000, 'mad_amount' => 3000, 'allocation_date' => '2026-12-01', 'import_data' => ['Rollback Amt' => '6,000'],
        ]);
        $this->assertSame('unpaid', $case->resolutionStatus());

        $this->receipt($case, 9000, '2026-11-20');                          // before the allocation: not counted
        $this->receipt($case, 2000, '2026-12-05', 'pending');               // not verified yet: not counted
        $this->assertSame('unpaid', $case->fresh()->status);

        $r1 = $this->receipt($case, 2000, '2026-12-05');                    // 2000 < Mad Amt
        $this->assertSame('unpaid', $case->fresh()->status);
        $r2 = $this->receipt($case, 1500, '2026-12-10');                    // 3500 >= Mad Amt 3000
        $this->assertSame('stable', $case->fresh()->status);
        $this->assertSame('STABLE', $case->fresh()->source_case_status);
        $r3 = $this->receipt($case, 3000, '2026-12-12');                    // 6500 >= Rollback Amt 6000
        $this->assertSame('rollback', $case->fresh()->status);
        $r4 = $this->receipt($case, 3500, '2026-12-15');                    // 10000 >= Total Due
        $this->assertSame('normal', $case->fresh()->status);

        $r4->update(['status' => 'rejected']);                              // a rejected receipt no longer counts
        $this->assertSame('rollback', $case->fresh()->status);
        $r3->delete();
        $this->assertSame('stable', $case->fresh()->status);
        $r2->delete();
        $r1->delete();
        $this->assertSame('unpaid', $case->fresh()->status);
    }

    public function test_report_percentages_follow_allocation_and_collections(): void
    {
        $fos = \App\Models\Employee::forceCreate(['employee_id' => 'F1', 'name_as_per_aadhaar' => 'Fos One', 'employee_status' => 'active']);
        $make = function (string $no, float $pos, float $mad, float $rollback) use ($fos) {
            $c = CollectionCase::forceCreate(['case_no' => $no, 'customer_name' => 'T', 'loan_account_no' => $no, 'status' => 'unpaid', 'bucket' => '1',
                'pos_amount' => $pos, 'outstanding_amount' => $pos, 'mad_amount' => $mad, 'allocation_date' => '2026-12-01', 'import_data' => ['Rollback Amt' => (string) $rollback]]);
            \App\Models\CaseAllocation::forceCreate(['case_id' => $c->id, 'employee_id' => $fos->id, 'role_type' => 'FOS', 'allocated_at' => now()]);

            return $c;
        };
        $flow = $make('C1', 4000, 1000, 2000);       // nothing collected
        $stable = $make('C2', 3000, 1000, 2000);     // 1000 collected  >= Mad Amt
        $rollback = $make('C3', 2000, 500, 1000);    // 1000 collected  >= Rollback Amt
        $normal = $make('C4', 1000, 300, 600);       // 1000 collected  = Total Due
        $this->receipt($stable, 1000, '2026-12-05');
        $this->receipt($rollback, 1000, '2026-12-06');
        $this->receipt($normal, 1000, '2026-12-07');

        \Spatie\Permission\Models\Role::findOrCreate('Super Admin', 'web');
        $admin = \App\Models\User::forceCreate(['name' => 'A', 'email' => 'a@example.com', 'password' => bcrypt('x')]);
        $admin->assignRole('Super Admin');
        $r = (new \App\Services\ResolutionReport)->build($admin, \Carbon\Carbon::parse('2026-12-01'), \Carbon\Carbon::parse('2026-12-31'));

        // total POS 10000: flow 4000, stable 3000, rollback 2000, normal 1000; each % = status POS / total POS x 100
        $g = $r['grand'];
        $this->assertEquals([4000, 3000, 2000, 1000, 6000, 10000], [$g['pos']['flow'], $g['pos']['stable'], $g['pos']['rollback'], $g['pos']['normal'], $g['pos']['resolution'], $g['pos']['total']]);
        $this->assertEquals([40.0, 30.0, 20.0, 10.0, 60.0, 100.0], [$g['pct']['flow'], $g['pct']['stable'], $g['pct']['rollback'], $g['pct']['normal'], $g['pct']['resolution'], $g['pct']['total']]);
    }
}
