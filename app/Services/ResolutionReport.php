<?php

namespace App\Services;

use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\User;
use Carbon\CarbonInterface;

/**
 * FOS resolution report: for cases allocated in a period (to a FOS), per bucket, how much POS / what % / how many cases
 * are still Flow (unpaid), Stable, Normal or Rollback.  Resolution = Stable + Normal + Rollback, Total = Flow + Resolution.
 *
 * Each bucket gives three rows, like the resolution sheet: POS, % and Nos.
 * Resolution % = POS of the status ÷ total POS × 100.
 *
 * Besides the bucket sheet there is a detail list per FOS + finance + product + allocation + bucket.
 */
class ResolutionReport
{
    /** Allocation types a case can carry (the "Allocation" column of the allocation file). */
    public const ALLOCATION_TYPES = ['ALLOCATED', 'REFERAL', 'PICKUP', 'RESTRUCTURE'];

    public const COLUMNS = ['flow', 'stable', 'normal', 'rollback', 'resolution', 'total'];

    /**
     * @param array{finance?:?string, product?:?string, fos_id?:?int, allocation?:?string} $filters
     * @return array{buckets:array<int,array>, grand:array, details:array<int,array>}
     */
    public function build(User $user, CarbonInterface $from, CarbonInterface $to, array $filters = []): array
    {
        $query = CollectionCase::query()->visibleTo($user)
            ->join('case_allocations as ca', fn ($j) => $j->on('ca.case_id', '=', 'collection_cases.id')
                ->where('ca.role_type', 'FOS')->whereNull('ca.released_at'))
            ->whereRaw('COALESCE(collection_cases.allocation_date, DATE(collection_cases.created_at)) BETWEEN ? AND ?', [$from->toDateString(), $to->toDateString()])
            ->when(! empty($filters['finance']), fn ($q) => $q->whereRaw('UPPER(TRIM(collection_cases.finance_name)) = ?', [strtoupper(trim($filters['finance']))]))
            ->when(! empty($filters['product']), fn ($q) => $q->whereRaw('UPPER(TRIM(collection_cases.product)) = ?', [strtoupper(trim($filters['product']))]))
            ->when(! empty($filters['fos_id']), fn ($q) => $q->where('ca.employee_id', $filters['fos_id']))
            ->select('collection_cases.id', 'collection_cases.bucket', 'collection_cases.status', 'collection_cases.pos_amount', 'collection_cases.outstanding_amount',
                'collection_cases.finance_name', 'collection_cases.product', 'collection_cases.import_data', 'ca.employee_id as fos_id');

        $allocation = ! empty($filters['allocation']) ? $this->allocationOf($filters['allocation']) : null;

        $sums = [];
        $groups = [];
        $seen = [];
        $query->chunkById(1000, function ($cases) use (&$sums, &$groups, &$seen, $allocation) {
            foreach ($cases as $case) {
                if (isset($seen[$case->id])) {
                    continue; // a case with two live FOS allocations is counted once
                }
                $seen[$case->id] = true;

                $alloc = $this->allocationOf((string) $case->extra('Allocation'));
                if ($allocation !== null && $alloc !== $allocation) {
                    continue;
                }
                $bucket = $this->bucketOf($case->bucket);
                $col = match ($case->status) {
                    'stable' => 'stable', 'normal' => 'normal', 'rollback' => 'rollback', default => 'flow',
                };
                $pos = (float) ($case->pos_amount ?: $case->outstanding_amount);
                $sums[$bucket][$col]['pos'] = ($sums[$bucket][$col]['pos'] ?? 0) + $pos;
                $sums[$bucket][$col]['nos'] = ($sums[$bucket][$col]['nos'] ?? 0) + 1;

                $key = implode('|', [$case->fos_id, strtoupper(trim((string) $case->finance_name)), strtoupper(trim((string) $case->product)), $alloc, $bucket]);
                $groups[$key][$col]['pos'] = ($groups[$key][$col]['pos'] ?? 0) + $pos;
                $groups[$key][$col]['nos'] = ($groups[$key][$col]['nos'] ?? 0) + 1;
            }
        }, 'collection_cases.id', 'id');

        uksort($sums, fn ($a, $b) => $this->bucketOrder($a) <=> $this->bucketOrder($b));

        $buckets = [];
        $grandRaw = [];
        foreach ($sums as $bucket => $cols) {
            $buckets[] = $this->rows($this->label((string) $bucket), $cols);
            foreach (['flow', 'stable', 'normal', 'rollback'] as $c) {
                $grandRaw[$c]['pos'] = ($grandRaw[$c]['pos'] ?? 0) + ($cols[$c]['pos'] ?? 0);
                $grandRaw[$c]['nos'] = ($grandRaw[$c]['nos'] ?? 0) + ($cols[$c]['nos'] ?? 0);
            }
        }

        $names = Employee::whereIn('id', array_unique(array_map(fn ($k) => (int) explode('|', $k)[0], array_keys($groups))))
            ->get(['id', 'employee_id', 'name_as_per_aadhaar'])->keyBy('id');
        $details = [];
        foreach ($groups as $key => $cols) {
            [$fosId, $finance, $product, $alloc, $bucket] = explode('|', $key);
            $fos = $names->get((int) $fosId);
            $details[] = $this->rows($this->label($bucket), $cols) + [
                'fos' => trim(($fos?->employee_id ?? '') . '  ' . ($fos?->name_as_per_aadhaar ?? 'Unknown')),
                'finance' => $finance, 'product' => $product, 'allocation' => $alloc, 'bucket' => $bucket,
            ];
        }
        usort($details, fn ($a, $b) => [$a['fos'], $a['finance'], $a['product'], $a['allocation'], $this->bucketOrder($a['bucket'])]
            <=> [$b['fos'], $b['finance'], $b['product'], $b['allocation'], $this->bucketOrder($b['bucket'])]);

        return ['buckets' => $buckets, 'grand' => $this->rows('Total', $grandRaw), 'details' => $details];
    }

    /** Detail rows for the download: one line per FOS + finance + product + allocation + bucket. */
    public function flattenDetails(array $report): array
    {
        return array_map(fn ($d) => [
            $d['fos'], $d['finance'], $d['product'], $d['allocation'], $d['label'],
            $d['nos']['total'], $d['pos']['total'],
            $d['nos']['stable'], $d['nos']['rollback'], $d['nos']['normal'], $d['nos']['flow'],
            $d['pct']['stable'], $d['pct']['rollback'], $d['pct']['normal'], $d['pct']['flow'], $d['pct']['resolution'],
        ], $report['details']);
    }

    public const DETAIL_HEADINGS = ['Fos Emp Id', 'Finance', 'Product', 'Allocation', 'Bucket', 'Nos Cases', 'Total POS',
        'Stable Nos', 'Rollback Nos', 'Normal Nos', 'Flow Nos', 'Stable %', 'Rollback %', 'Normal %', 'Flow %', 'Resolution %'];

    /** ALLOCATED unless the file says REFERAL / PICKUP / RESTRUCTURE (REFERRAL is read as REFERAL). */
    private function allocationOf(string $type): string
    {
        $t = strtoupper(trim($type));
        $t = $t === 'REFERRAL' ? 'REFERAL' : $t;

        return in_array($t, self::ALLOCATION_TYPES, true) ? $t : 'ALLOCATED';
    }

    private function bucketOrder(string $b): array
    {
        return [ctype_digit($b) ? 0 : 1, ctype_digit($b) ? (int) $b : $b];
    }

    /** Flat rows (Bkt, Catg, Flow, Stable, Normal, Rollback, Resolution, Total) for the download. */
    public function flatten(array $report): array
    {
        $out = [];
        foreach (array_merge($report['buckets'], [$report['grand']]) as $b) {
            foreach (['POS' => 'pos', ' % ' => 'pct', 'Nos' => 'nos'] as $catg => $k) {
                $out[] = array_merge([$b['label'], $catg], array_map(fn ($c) => $b[$k][$c], self::COLUMNS));
            }
        }

        return $out;
    }

    /** "BKT-1", "bkt 1" and "1" are all bucket 1; blank is NA. */
    private function bucketOf(?string $bucket): string
    {
        $b = preg_replace('/^BKT[\s\-_]*/', '', strtoupper(trim((string) $bucket)));

        return $b === '' ? 'NA' : $b;
    }

    private function label(string $bucket): string
    {
        return ctype_digit($bucket) ? 'BKT-' . $bucket : $bucket;
    }

    /** POS / % / Nos rows of one bucket from its raw per-status sums. */
    private function rows(string $label, array $cols): array
    {
        $pos = $nos = [];
        foreach (['flow', 'stable', 'normal', 'rollback'] as $c) {
            $pos[$c] = round($cols[$c]['pos'] ?? 0);
            $nos[$c] = (int) ($cols[$c]['nos'] ?? 0);
        }
        foreach ([&$pos, &$nos] as &$r) {
            $r['resolution'] = $r['stable'] + $r['normal'] + $r['rollback'];
            $r['total'] = $r['flow'] + $r['resolution'];
        }
        unset($r);
        $pct = [];
        foreach (self::COLUMNS as $c) {
            $pct[$c] = $pos['total'] ? round($pos[$c] / $pos['total'] * 100, 2) : 0.0;
        }

        return ['label' => $label, 'pos' => $pos, 'pct' => $pct, 'nos' => $nos];
    }
}
