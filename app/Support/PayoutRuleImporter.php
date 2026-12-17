<?php

namespace App\Support;

use App\Models\PayoutRule;
use Illuminate\Support\Facades\DB;

/**
 * Loads the FOS payout structure file (CSV / XLSX) into payout_rules.
 *
 * Columns: Allocation, Branch, Finance, Product, Bucket, Case Status, Resolution From %, Resolution To %,
 * Payout %, PayRate /Case, Foreclose Set Pos, Foreclose Set Amt, Foreclose, Settlement, Repo,
 * Cbc Lpp Rate, Cbc Lpp Target P, Cbc Lpp Below P.
 *
 * The file is the whole structure, so an upload replaces every existing rule. Nothing is changed when the file is unusable.
 * "Resolution From / To" is a resolution % (0-100) for most rows, but a POS amount for write-off and some Muthoot rows
 * (any "To" above 100 in a group of amounts); that is detected per group and saved as the slab basis.
 */
class PayoutRuleImporter
{
    /** Heading prefix (after SheetReader normalisation) => rule field. */
    private const COLUMNS = [
        'allocation' => 'allocation_type', 'branch' => 'branch_name', 'finance' => 'finance_name', 'product' => 'product',
        'bucket' => 'bucket', 'case_status' => 'case_status',
        'resolution_from' => 'slab_from', 'resolution_to' => 'slab_to',
        'payout' => 'payout_percent', 'payrate' => 'pay_rate_per_case',
        'foreclose_set_pos' => 'foreclose_set_pos', 'foreclose_set_amt' => 'foreclose_set_amt',
        'foreclose' => 'foreclose_percent', 'settlement' => 'settlement_percent', 'repo' => 'repo_amount',
        'cbc_lpp_rate' => 'cbc_lpp_rate', 'cbc_lpp_target' => 'cbc_lpp_target_percent', 'cbc_lpp_below' => 'cbc_lpp_below_percent',
    ];

    private const NUMERIC = [
        'slab_from', 'slab_to', 'payout_percent', 'pay_rate_per_case', 'foreclose_set_pos', 'foreclose_set_amt',
        'foreclose_percent', 'settlement_percent', 'repo_amount', 'cbc_lpp_rate', 'cbc_lpp_target_percent', 'cbc_lpp_below_percent',
    ];

    /** @return array{imported:int, skipped:string[], warnings:string[]} */
    public function import(string $path, string $extension): array
    {
        $rows = SheetReader::read($path, $extension);
        if (! $rows) {
            throw new \RuntimeException('The file has no rows.');
        }
        $fieldFor = $this->headingMap(array_keys($rows[0]));
        foreach (['branch_name', 'finance_name', 'case_status'] as $need) {
            if (! in_array($need, $fieldFor, true)) {
                throw new \RuntimeException('The file needs Branch, Finance and Case Status columns. Use the same headings as the payout structure file.');
            }
        }

        $skipped = [];
        $warnings = [];
        $rules = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $rule = ['source_row' => $line];
            foreach ($fieldFor as $heading => $field) {
                $v = trim((string) ($row[$heading] ?? ''));
                if (in_array($field, self::NUMERIC, true)) {
                    $rule[$field] = $v === '' ? null : (is_numeric(str_replace(',', '', $v)) ? (float) str_replace(',', '', $v) : false);
                } else {
                    $rule[$field] = $v === '' ? null : $v;
                }
            }
            if (in_array(false, $rule, true)) {
                $skipped[] = "Row $line: a number column has text in it";
                continue;
            }
            if (! $rule['branch_name'] || ! $rule['finance_name']) {
                $skipped[] = "Row $line: Branch or Finance is blank";
                continue;
            }
            if (! $rule['case_status']) {
                // would match every case of the finance; never intended
                $skipped[] = "Row $line (" . $rule['branch_name'] . ' ' . $rule['finance_name'] . '): Case Status is blank';
                continue;
            }
            if ($rule['slab_from'] !== null && $rule['slab_to'] !== null && $rule['slab_from'] > $rule['slab_to']) {
                $skipped[] = "Row $line: Resolution From is above Resolution To";
                continue;
            }
            if (empty($rule['allocation_type'])) {
                $warnings[] = "Row $line: Allocation is blank, treated as ALLOCATED";
            }
            $rule['allocation_type'] = PayoutRule::normalizeAllocation($rule['allocation_type'] ?? null);
            $rule['branch_name'] = strtoupper($rule['branch_name']);
            $rule['finance_name'] = strtoupper($rule['finance_name']);
            $rule['product'] = $rule['product'] ? strtoupper($rule['product']) : null;
            $rule['bucket'] = PayoutRule::normalizeBucket($rule['bucket'] ?? null);
            $rule['case_status'] = strtolower($rule['case_status']);
            $rule['slab_basis'] = PayoutRule::BASIS_PERCENT;
            $rules[] = $rule;
        }

        $this->settleSlabBasis($rules, $warnings);
        $this->checkSlabs($rules, $warnings);

        if (! $rules) {
            throw new \RuntimeException('No usable rows. ' . implode('; ', array_slice($skipped, 0, 3)));
        }

        DB::transaction(function () use ($rules) {
            PayoutRule::query()->delete();
            $now = now();
            foreach (array_chunk($rules, 200) as $chunk) {
                PayoutRule::insert(array_map(fn ($r) => $r + ['is_active' => true, 'created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });

        return ['imported' => count($rules), 'skipped' => $skipped, 'warnings' => $warnings];
    }

    /** @return array<string,string> heading in the file => rule field */
    private function headingMap(array $headings): array
    {
        $map = [];
        // longest prefix first so "foreclose_set_pos" is not read as "foreclose"
        $prefixes = array_keys(self::COLUMNS);
        usort($prefixes, fn ($a, $b) => strlen($b) <=> strlen($a));
        foreach ($headings as $h) {
            foreach ($prefixes as $p) {
                if ($h === $p || str_starts_with($h, $p . '_') || ($p === 'payout' && str_starts_with($h, 'payout')) || ($p === 'payrate' && str_starts_with($h, 'payrate'))) {
                    $map[$h] = self::COLUMNS[$p];
                    break;
                }
            }
        }

        return $map;
    }

    /**
     * Within one (allocation, branch, finance, product, bucket, status) group, a "To" above 100 means the slab is a POS amount.
     * If a group mixes both (e.g. "95.01 – 900" next to percent slabs), it is a typo for 100: keep percent and clamp.
     */
    private function settleSlabBasis(array &$rules, array &$warnings): void
    {
        $groups = [];
        foreach ($rules as $i => $r) {
            if ($r['slab_to'] !== null) {
                $groups[$this->groupKey($r)][] = $i;
            }
        }
        foreach ($groups as $idx) {
            $big = array_filter($idx, fn ($i) => $rules[$i]['slab_to'] > 100);
            if (! $big) {
                continue;
            }
            if (count($big) === count($idx)) {
                foreach ($idx as $i) {
                    $rules[$i]['slab_basis'] = PayoutRule::BASIS_AMOUNT;
                }
                continue;
            }
            foreach ($big as $i) {
                $warnings[] = 'Row ' . $rules[$i]['source_row'] . ': Resolution To is ' . $rules[$i]['slab_to'] . ' next to percent slabs; read as 100 %';
                $rules[$i]['slab_to'] = 100.0;
            }
        }
    }

    private function groupKey(array $r): string
    {
        return implode('|', [$r['allocation_type'], $r['branch_name'], $r['finance_name'], $r['product'], $r['bucket'], $r['case_status']]);
    }

    /** Overlapping slabs and real holes between slabs of one group. */
    private function checkSlabs(array $rules, array &$warnings): void
    {
        $groups = [];
        foreach ($rules as $r) {
            if ($r['slab_from'] !== null && $r['slab_to'] !== null) {
                $groups[$this->groupKey($r)][] = $r;
            }
        }
        foreach ($groups as $g) {
            usort($g, fn ($a, $b) => $a['slab_from'] <=> $b['slab_from']);
            for ($i = 1; $i < count($g); $i++) {
                [$a, $b] = [$g[$i - 1], $g[$i]];
                $label = $a['branch_name'] . ' ' . $a['finance_name'] . ' ' . ($a['product'] ?? '-') . ' BKT-' . ($a['bucket'] ?? '-') . ' ' . strtoupper($a['case_status']);
                $step = $a['slab_basis'] === PayoutRule::BASIS_PERCENT ? 1 : 1000;
                if ($b['slab_from'] <= $a['slab_to']) {
                    $warnings[] = "Rows {$a['source_row']} and {$b['source_row']} overlap ($label); the higher slab is used on the overlap";
                } elseif ($b['slab_from'] - $a['slab_to'] > $step) {
                    $warnings[] = "Rows {$a['source_row']} and {$b['source_row']} leave a gap between {$a['slab_to']} and {$b['slab_from']} ($label); the lower slab is used in the gap";
                }
            }
        }
    }
}
