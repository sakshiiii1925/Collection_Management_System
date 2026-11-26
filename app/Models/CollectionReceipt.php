<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionReceipt extends Model
{
    public const MODES = ['cash' => 'Cash', 'upi' => 'UPI', 'cheque' => 'Cheque', 'neft' => 'NEFT / Online'];

    protected $fillable = [
        'receipt_no', 'case_id', 'collected_by', 'amount', 'mode', 'reference_no', 'collected_on',
        'status', 'verified_by', 'verified_at', 'remarks', 'created_by',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'collected_on' => 'date', 'verified_at' => 'datetime'];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(CollectionCase::class, 'case_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'collected_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeVerified(Builder $q): Builder
    {
        return $q->where('status', 'verified');
    }

    /** Next receipt number: RCP-YYYYMM-0001 (per month). */
    public static function nextNumber(): string
    {
        $prefix = 'RCP-' . now()->format('Ym') . '-';
        $last = static::where('receipt_no', 'like', $prefix . '%')->orderByDesc('receipt_no')->value('receipt_no');
        $n = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
