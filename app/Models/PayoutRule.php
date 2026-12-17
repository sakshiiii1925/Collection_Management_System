<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One row of the FOS payout structure: for a branch / finance / product / bucket / case status,
 * the payout paid for a resolution % (or POS amount) slab.
 */
class PayoutRule extends Model
{
    public const ALLOCATION_TYPES = ['ALLOCATED', 'PICKUP', 'REFERAL', 'RESTRUCTURE'];

    public const BASIS_PERCENT = 'percent';

    public const BASIS_AMOUNT = 'amount';

    protected $fillable = [
        'allocation_type', 'branch_name', 'finance_name', 'product', 'bucket', 'case_status',
        'slab_basis', 'slab_from', 'slab_to', 'payout_percent', 'pay_rate_per_case',
        'foreclose_set_pos', 'foreclose_set_amt', 'foreclose_percent', 'settlement_percent', 'repo_amount',
        'cbc_lpp_rate', 'cbc_lpp_target_percent', 'cbc_lpp_below_percent', 'is_active', 'source_row',
    ];

    protected function casts(): array
    {
        return [
            'slab_from' => 'float', 'slab_to' => 'float', 'payout_percent' => 'float', 'pay_rate_per_case' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Bucket as written in the payout file (BKT-1, BKT-X, MATURE, WOFF) => as stored on a case (1, X, MATURE, WOFF). */
    public static function normalizeBucket(?string $bucket): ?string
    {
        $b = strtoupper(trim((string) $bucket));
        $b = preg_replace('/^BKT[\s\-_]*/', '', $b);

        return $b === '' ? null : $b;
    }

    public static function normalizeAllocation(?string $type): string
    {
        $t = strtoupper(trim((string) $type));
        $t = $t === 'REFERRAL' ? 'REFERAL' : $t;

        return in_array($t, self::ALLOCATION_TYPES, true) ? $t : 'ALLOCATED';
    }

    /** Human text for the slab, e.g. "85 – 100 %" or "₹50,001 – ₹1,00,000". */
    public function slabLabel(): string
    {
        if ($this->slab_from === null && $this->slab_to === null) {
            return 'Any';
        }
        $fmt = fn ($v) => $this->slab_basis === self::BASIS_AMOUNT ? '₹' . number_format((float) $v) : rtrim(rtrim(number_format((float) $v, 2), '0'), '.');

        return $fmt($this->slab_from ?? 0) . ' – ' . $fmt($this->slab_to ?? 0) . ($this->slab_basis === self::BASIS_PERCENT ? ' %' : '');
    }
}
