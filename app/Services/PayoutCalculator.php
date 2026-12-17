<?php

namespace App\Services;

use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\PayoutRule;
use Carbon\CarbonInterface;

/**
 * FOS payout for a period, from the payout structure (payout_rules).
 *
 *  - Cases counted: cases allocated in the period (allocation date, else the day the case was created) that are
 *    currently allocated to a FOS.
 *  - Resolved case: status Stable, Rollback or Normal (see RESOLVED). Unpaid is not resolved.
 *  - Resolution % is counted per FOS for one finance + product + bucket (+ allocation type), over allocated cases, and
 *    depends on the slab being paid: STABLE slab = stable / allocated; ROLLBACK slab = (stable + rollback) / allocated;
 *    NORMAL slab = (stable + rollback + normal) / allocated.
 *  - Each resolved case is paid from the rule matching its branch (the FOS's), finance, product, bucket, case status and
 *    allocation type, in the slab of that resolution % (or of the case's POS, for amount slabs).
 *  - Payout of a case = the higher of "Payout %" of the case's POS and "PayRate /Case" (whichever is filled).
 *
 * Not calculated yet: foreclose / settlement / repo / CBC-LPP columns of the structure.
 */
class PayoutCalculator
{
    /** Case statuses that count as resolved. */
    public const RESOLVED = ['stable', 'rollback', 'normal'];

    /**
     * @param array{branch?:?string, finance?:?string, fos_id?:?int} $filters
     * @return array{lines:array<int,array>, fos:array<int,array>, totals:array}
     */
    public function calculate(CarbonInterface $from, CarbonInterface $to, array $filters = []): array
    {
        $rules = PayoutRule::active()->whereNotNull('slab_from')->get()
            ->groupBy(fn ($r) => $r->allocation_type . '|' . $r->branch_name . '|' . $r->finance_name);

        $query = CollectionCase::query()
            ->join('case_allocations as ca', fn ($j) => $j->on('ca.case_id', '=', 'collection_cases.id')
                ->where('ca.role_type', 'FOS')->whereNull('ca.released_at'))
            ->whereRaw('COALESCE(collection_cases.allocation_date, DATE(collection_cases.created_at)) BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()])
            ->when(! empty($filters['finance']), fn ($q) => $q->whereRaw('UPPER(TRIM(collection_cases.finance_name)) = ?', [strtoupper(trim($filters['finance']))]))
            ->when(! empty($filters['fos_id']), fn ($q) => $q->where('ca.employee_id', $filters['fos_id']))
            ->select('collection_cases.*', 'ca.employee_id as fos_id');

        $groups = [];
        $seen = [];
        $query->chunkById(1000, function ($cases) use (&$groups, &$seen) {
            foreach ($cases as $case) {
                if (isset($seen[$case->id])) {
                    continue; // a case with two live FOS allocations is counted once
                }
                $seen[$case->id] = true;
                $product = strtoupper(trim((string) $case->product));
                $bucket = PayoutRule::normalizeBucket($case->bucket);
                // Bucket 7 and above is a written-off loan: paid from the WOFF rules of the WOFF- product (CTG -> WOFF-CTG)
                if ($bucket !== null && ctype_digit($bucket) && (int) $bucket >= 7) {
                    $bucket = 'WOFF';
                }
                if ($bucket === 'WOFF' && $product !== '' && ! str_starts_with($product, 'WOFF')) {
                    $product = 'WOFF-' . $product;
                }
                $key = implode('|', [
                    $case->fos_id, PayoutRule::normalizeAllocation((string) $case->extra('Allocation')),
                    strtoupper(trim((string) $case->finance_name)), $product, $bucket,
                ]);
                $groups[$key][] = ['status' => $case->status, 'pos' => (float) ($case->pos_amount ?: $case->outstanding_amount)];
            }
        }, 'collection_cases.id', 'id');

        $fosNames = Employee::with('officeDetails')->whereIn('id', array_unique(array_map(fn ($k) => (int) explode('|', $k)[0], array_keys($groups))))
            ->get()->keyBy('id');

        $lines = [];
        foreach ($groups as $key => $cases) {
            [$fosId, $alloc, $finance, $product, $bucket] = explode('|', $key);
            $fos = $fosNames->get((int) $fosId);
            $branch = strtoupper(trim((string) $fos?->officeDetails?->branch_name));
            if (! empty($filters['branch']) && $branch !== strtoupper(trim($filters['branch']))) {
                continue;
            }

            $allocated = count($cases);
            $resolved = array_values(array_filter($cases, fn ($c) => in_array($c['status'], self::RESOLVED, true)));
            $count = fn (array $statuses) => count(array_filter($cases, fn ($c) => in_array($c['status'], $statuses, true)));
            $pctOf = fn (int $n) => $allocated ? round($n / $allocated * 100, 2) : 0.0;
            $pct = $pctOf(count($resolved));
            $byStatus = [
                'stable' => $pctOf($count(['stable'])),
                'rollback' => $pctOf($count(['stable', 'rollback'])),
                'normal' => $pct,
            ];
            $candidates = $rules->get($alloc . '|' . $branch . '|' . $finance, collect());

            $payout = 0.0;
            $unmatched = 0;
            $used = [];
            foreach ($resolved as $c) {
                $rule = $this->findRule($candidates, $c['status'], $byStatus[$c['status']], $c['pos'], $product ?: null, $bucket ?: null);
                if (! $rule) {
                    $unmatched++;
                    continue;
                }
                $byPercent = $rule->payout_percent ? $c['pos'] * $rule->payout_percent / 100 : 0.0;
                $payout += max($byPercent, (float) $rule->pay_rate_per_case);
                $used[$rule->id] = strtoupper($rule->case_status) . ' ' . $rule->slabLabel() . ' → '
                    . ($rule->payout_percent !== null ? rtrim(rtrim(number_format($rule->payout_percent, 2), '0'), '.') . '%' : '')
                    . ($rule->payout_percent !== null && $rule->pay_rate_per_case !== null ? ' / ' : '')
                    . ($rule->pay_rate_per_case !== null ? '₹' . rtrim(rtrim(number_format($rule->pay_rate_per_case, 2), '0'), '.') . '/case' : '');
            }

            $lines[] = [
                'fos_id' => (int) $fosId,
                'fos_code' => $fos?->employee_id,
                'fos_name' => $fos?->name_as_per_aadhaar ?? 'Unknown',
                'branch' => $branch,
                'allocation' => $alloc, 'finance' => $finance, 'product' => $product, 'bucket' => $bucket,
                'allocated' => $allocated, 'resolved' => count($resolved), 'resolution_percent' => $pct, 'stable_percent' => $byStatus['stable'], 'rollback_percent' => $byStatus['rollback'],
                'unmatched' => $unmatched, 'slabs' => array_values($used), 'payout' => round($payout, 2),
                'pos_resolved' => round(array_sum(array_column($resolved, 'pos')), 2),
            ];
        }

        usort($lines, fn ($a, $b) => [$a['fos_name'], $a['finance'], $a['product'], $a['bucket']] <=> [$b['fos_name'], $b['finance'], $b['product'], $b['bucket']]);

        $fos = [];
        foreach ($lines as $l) {
            $f = &$fos[$l['fos_id']];
            $f ??= ['fos_id' => $l['fos_id'], 'fos_code' => $l['fos_code'], 'fos_name' => $l['fos_name'], 'branch' => $l['branch'],
                'allocated' => 0, 'resolved' => 0, 'unmatched' => 0, 'payout' => 0.0];
            $f['allocated'] += $l['allocated'];
            $f['resolved'] += $l['resolved'];
            $f['unmatched'] += $l['unmatched'];
            $f['payout'] = round($f['payout'] + $l['payout'], 2);
            unset($f);
        }
        foreach ($fos as &$f) {
            $f['resolution_percent'] = $f['allocated'] ? round($f['resolved'] / $f['allocated'] * 100, 2) : 0.0;
        }
        unset($f);

        return [
            'lines' => $lines,
            'fos' => array_values($fos),
            'totals' => [
                'fos' => count($fos),
                'allocated' => array_sum(array_column($lines, 'allocated')),
                'resolved' => array_sum(array_column($lines, 'resolved')),
                'unmatched' => array_sum(array_column($lines, 'unmatched')),
                'payout' => round(array_sum(array_column($lines, 'payout')), 2),
            ],
        ];
    }

    /**
     * The rule for one resolved case. A rule naming the product / bucket / status beats a general one
     * (blank product, blank bucket, status REGULAR). Inside the winners the slab with the highest "From" that the value
     * has reached is used, so overlaps pick the higher slab and holes between slabs pick the lower one.
     */
    private function findRule($candidates, string $status, float $resolutionPct, float $pos, ?string $product, ?string $bucket): ?PayoutRule
    {
        $best = [];
        $bestScore = -1;
        foreach ($candidates as $r) {
            $statusScore = $r->case_status === $status ? 4 : ($r->case_status === 'regular' ? 0 : null);
            if ($statusScore === null
                || ($r->product !== null && $r->product !== $product)
                || ($r->bucket !== null && $r->bucket !== $bucket)) {
                continue;
            }
            $score = $statusScore + ($r->product !== null ? 2 : 0) + ($r->bucket !== null ? 1 : 0);
            if ($score > $bestScore) {
                [$best, $bestScore] = [[], $score];
            }
            if ($score === $bestScore) {
                $best[] = $r;
            }
        }

        $pick = null;
        foreach ($best as $r) {
            $value = $r->slab_basis === PayoutRule::BASIS_AMOUNT ? $pos : $resolutionPct;
            if ($value + 0.0000001 < $r->slab_from) {
                continue;
            }
            if (! $pick || [$r->slab_from, $r->slab_to] > [$pick->slab_from, $pick->slab_to]) {
                $pick = $r;
            }
        }

        return $pick;
    }
}
