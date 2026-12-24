<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollectionReceipt extends Model
{
    public const MODES = ['cash' => 'Cash', 'upi' => 'UPI', 'cheque' => 'Cheque', 'neft' => 'NEFT / Online'];

    public const COLLECTION_MODES = ['field' => 'Field', 'office' => 'Office', 'online' => 'Online / Direct to bank'];
    public const ONLINE_MODES = ['upi' => 'UPI', 'neft' => 'NEFT', 'imps' => 'IMPS', 'rtgs' => 'RTGS', 'qr' => 'QR Code', 'link' => 'Payment Link'];
    public const RECEIPT_TYPES = ['emi' => 'EMI', 'part_payment' => 'Part Payment', 'foreclosure' => 'Foreclosure', 'settlement' => 'Settlement', 'repo_release' => 'Repo Release', 'other' => 'Other'];
    public const PAYEE_TYPES = ['customer' => 'Customer', 'guarantor' => 'Guarantor', 'relative' => 'Relative', 'other' => 'Other'];

    /** Optional detail columns shown on the Daily Collection List. */
    public const DETAIL_FIELDS = [
        'collection_mode', 'online_mode', 'payee_type', 'receipt_type', 'no_of_emi',
        'total_emi', 'cbc_amount', 'lpp_amount', 'other_amount', 'fc_amount', 'settlement_amount', 'loan_reenter_amount',
        'cheque_date', 'cheque_no', 'micr_no', 'bank_name',
        'repo_date', 'repo_kit_no', 'parking_date', 'yard_name', 'vehicle_model', 'vehicle_reg_no', 'vehicle_engine_no',
        'chassis_no', 'repo_col_type', 'repo_team', 'vehicle_handover',
    ];

    protected $fillable = [
        'receipt_no', 'case_id', 'collected_by', 'amount', 'mode', 'reference_no', 'collected_on',
        'status', 'verified_by', 'verified_at', 'approved_by_name', 'approved_by_role', 'approved_bucket', 'remarks', 'created_by',
        'collection_mode', 'online_mode', 'payee_type', 'receipt_type', 'no_of_emi',
        'total_emi', 'cbc_amount', 'lpp_amount', 'other_amount', 'fc_amount', 'settlement_amount', 'loan_reenter_amount',
        'cheque_date', 'cheque_no', 'micr_no', 'bank_name',
        'repo_date', 'repo_kit_no', 'parking_date', 'yard_name', 'vehicle_model', 'vehicle_reg_no', 'vehicle_engine_no',
        'chassis_no', 'repo_col_type', 'repo_team', 'vehicle_handover',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2', 'collected_on' => 'date', 'verified_at' => 'datetime',
            'cheque_date' => 'date', 'repo_date' => 'date', 'parking_date' => 'date',
            'vehicle_handover' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // a collection against an allocated loan decides its resolution status (Flow / Stable / Rollback / Normal)
        $refresh = fn (self $r) => CollectionCase::find($r->case_id)?->refreshResolution();
        static::saved($refresh);
        static::deleted($refresh);
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(CollectionCase::class, 'case_id');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'collected_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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
        $last = static::where('receipt_no', 'like', $prefix . '%')->orderByRaw('LENGTH(receipt_no) DESC')->orderByDesc('receipt_no')->value('receipt_no');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }
}
