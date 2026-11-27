<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CollectionCase extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'promised' => 'Promise to Pay',
        'partially_paid' => 'Partially Paid',
        'closed' => 'Closed (Paid)',
        'withdrawn' => 'Withdrawn',
    ];

    /** Statuses that still need work. */
    public const ACTIVE_STATUSES = ['open', 'in_progress', 'promised', 'partially_paid'];

    protected $fillable = [
        'case_no', 'agency_id', 'branch_id', 'finance_name', 'product', 'loan_account_no',
        'customer_name', 'mobile', 'alternate_mobile', 'address', 'city', 'pincode',
        'outstanding_amount', 'emi_amount', 'dpd', 'bucket', 'status', 'last_follow_up_on', 'created_by',
        'allocation_date', 'lot_no', 'pos_amount', 'mad_amount', 'bank_status', 'source_case_status', 'import_data',
    ];

    protected function casts(): array
    {
        return [
            'outstanding_amount' => 'decimal:2',
            'emi_amount' => 'decimal:2',
            'dpd' => 'integer',
            'last_follow_up_on' => 'date',
            'allocation_date' => 'date',
            'pos_amount' => 'decimal:2',
            'mad_amount' => 'decimal:2',
            'import_data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Bucket always follows DPD unless one was typed in explicitly.
        static::saving(function (self $case) {
            if ($case->isDirty('dpd') || blank($case->bucket)) {
                $case->bucket = self::bucketFor((int) $case->dpd);
            }
        });
    }

    public static function bucketFor(int $dpd): string
    {
        return match (true) {
            $dpd <= 0 => 'Current',
            $dpd <= 30 => '1-30',
            $dpd <= 60 => '31-60',
            $dpd <= 90 => '61-90',
            default => '90+',
        };
    }

    public const BUCKETS = ['Current', '1-30', '31-60', '61-90', '90+'];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(CaseAllocation::class, 'case_id');
    }

    public function currentAllocations(): HasMany
    {
        return $this->allocations()->whereNull('released_at');
    }

    public function currentFos(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CaseAllocation::class, 'case_id')->whereNull('released_at')->where('role_type', 'FOS')->latestOfMany();
    }

    public function currentTco(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CaseAllocation::class, 'case_id')->whereNull('released_at')->where('role_type', 'TCO')->latestOfMany();
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'case_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(CollectionReceipt::class, 'case_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function verifiedCollected(): float
    {
        return (float) $this->receipts()->where('status', 'verified')->sum('amount');
    }

    public function balance(): float
    {
        return max(0, (float) $this->outstanding_amount - $this->verifiedCollected());
    }

    /** Re-derive status after a receipt is verified/rejected. */
    public function refreshPaymentStatus(): void
    {
        if (! $this->isActive() && $this->status !== 'closed') {
            return; // withdrawn stays withdrawn
        }

        $collected = $this->verifiedCollected();

        if ($collected <= 0) {
            if ($this->status === 'closed' || $this->status === 'partially_paid') {
                $this->update(['status' => 'open']);
            }
        } elseif ($collected >= (float) $this->outstanding_amount) {
            $this->update(['status' => 'closed']);
        } else {
            $this->update(['status' => 'partially_paid']);
        }
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->whereIn('status', self::ACTIVE_STATUSES);
    }

    /** Cases that currently have no field/tele caller assigned. */
    public function scopeUnallocated(Builder $q): Builder
    {
        return $q->whereDoesntHave('currentAllocations');
    }

    /**
     * Limit a query to what this user is allowed to see:
     *  - FOS / TCO: only cases currently allocated to them
     *  - Branch Manager: only cases of branches they manage
     *  - everyone else (Manager, Super Admin, ...): all cases
     */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->hasAnyRole(['Super Admin', 'Manager'])) {
            return $q;
        }

        $employeeId = Employee::where('user_id', $user->id)->value('id');

        if ($user->hasAnyRole(['FOS', 'TCO'])) {
            return $q->whereHas('currentAllocations', fn ($a) => $a->where('employee_id', $employeeId ?? 0));
        }

        if ($user->hasRole('Branch Manager')) {
            return $q->whereIn('branch_id', Branch::where('branch_manager_id', $employeeId ?? 0)->pluck('id'));
        }

        return $q;
    }
}
