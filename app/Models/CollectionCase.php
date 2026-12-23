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

    /** Case status = outcome of the collection, always in capitals. New cases start as FLOW (stored as "unpaid"). */
    public const STATUSES = [
        'stable' => 'STABLE',
        'rollback' => 'ROLLBACK',
        'normal' => 'NORMAL',
        'unpaid' => 'FLOW',
    ];

    /** The only Case Status values an allocation file may carry (written exactly like this). */
    public const FILE_CASE_STATUSES = ['ROLLBACK', 'STABLE', 'FLOW', 'NORMAL'];

    /** The only Allocation value an allocation file may carry. */
    public const FILE_ALLOCATION = 'ALLOCATED';

    /** Statuses that still need work (Normal = account brought to normal, nothing left to collect). */
    public const ACTIVE_STATUSES = ['stable', 'rollback', 'unpaid'];

    protected $fillable = [
        'case_no', 'agency_id', 'branch_id', 'finance_name', 'product', 'loan_account_no',
        'customer_name', 'mobile', 'alternate_mobile', 'address', 'city', 'pincode',
        'outstanding_amount', 'emi_amount', 'dpd', 'bucket', 'status', 'last_follow_up_on', 'created_by',
        'allocation_date', 'lot_no', 'pos_amount', 'mad_amount', 'bank_status', 'source_case_status', 'import_data',
        'team_leader_id', 'product_manager_id',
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
        // Bucket follows DPD unless one was set explicitly (e.g. from the allocation file) or the case is written off.
        static::saving(function (self $case) {
            if (blank($case->bucket) || ($case->isDirty('dpd') && ! $case->isDirty('bucket') && $case->bucket !== self::WRITE_OFF)) {
                $case->bucket = self::bucketFor((int) $case->dpd);
            }
            // The Case Status shown in the allocation list / IR report is the one from the allocation file; when the
            // status is changed here (Stable, Rollback, Normal, Unpaid) the reports follow it.
            if ($case->exists && $case->isDirty('status') && ! $case->isDirty('source_case_status')) {
                $case->source_case_status = self::STATUSES[$case->status] ?? $case->status;
            }
        });
    }

    public const WRITE_OFF = 'WOFF';

    public static function bucketFor(int $dpd): string
    {
        return match (true) {
            $dpd <= 30 => '1',
            $dpd <= 60 => '2',
            $dpd <= 90 => '3',
            $dpd <= 120 => '4',
            $dpd <= 150 => '5',
            $dpd <= 180 => '6',
            $dpd <= 210 => '7',
            $dpd <= 240 => '8',
            $dpd <= 270 => '9',
            $dpd <= 300 => '10',
            $dpd <= 330 => '11',
            default => '12',
        };
    }

    public const MATURE = 'MATURE';

    /** Current / not yet overdue bucket (BKT-X). */
    public const BKT_X = 'X';

    /** Bucket (BKT) values, as shown on screen and in the allocation file. X = BKT-X, MATURE = matured loan, WOFF = written-off loan. */
    public const BUCKETS = ['X', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', 'MATURE', 'WOFF'];

    /** Buckets shown by default: 1-6, X, MATURE and WOFF. Buckets 7-12 stay hidden until the user presses "Show buckets 7-12". */
    public const BUCKETS_SHOWN = ['X', '1', '2', '3', '4', '5', '6', 'MATURE', 'WOFF'];

    public const BUCKETS_MORE = ['7', '8', '9', '10', '11', '12'];

    /** Days-past-due range behind each bucket. */
    public const BUCKET_RANGES = [
        '1' => '0-30 DPD', '2' => '31-60 DPD', '3' => '61-90 DPD', '4' => '91-120 DPD',
        '5' => '121-150 DPD', '6' => '151-180 DPD', '7' => '181-210 DPD', '8' => '211-240 DPD',
        '9' => '241-270 DPD', '10' => '271-300 DPD', '11' => '301-330 DPD', '12' => '330+ DPD',
        'X' => 'Current', 'MATURE' => 'Matured', 'WOFF' => 'Write off',
    ];

    public static function bucketRange(?string $bucket): string
    {
        return self::BUCKET_RANGES[$bucket] ?? '';
    }

    /** A column of the uploaded allocation row that has no field of its own (e.g. "Cbc", "Lpp", "Total Due Emi", "Alid"). */
    public function extra(string $column): mixed
    {
        $want = strtolower(preg_replace('/[^a-z0-9]+/i', '_', trim($column)));
        foreach ((array) $this->import_data as $key => $value) {
            if (strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', (string) $key), '_')) === $want) {
                return $value;
            }
        }

        return null;
    }

    public function teamLeader(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'team_leader_id');
    }

    public function productManager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'product_manager_id');
    }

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
        return $this->hasOne(CaseAllocation::class, 'case_id')->ofMany(['id' => 'max'], fn ($q) => $q->whereNull('released_at')->where('role_type', 'FOS'));
    }

    public function currentTco(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CaseAllocation::class, 'case_id')->ofMany(['id' => 'max'], fn ($q) => $q->whereNull('released_at')->where('role_type', 'TCO'));
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'case_id');
    }

    /** Most recent recorded feedback (completed follow-up) on this case. */
    public function latestFeedback(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(FollowUp::class, 'case_id')->ofMany(['id' => 'max'], fn ($q) => $q->where('status', 'completed'));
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

    /**
     * Resolution status from the allocation and the collections linked to it: the verified receipts received since the
     * allocation date, against the amounts of the allocation file.
     *   paid >= Total Due Amount  -> NORMAL     paid >= Rollback Amt -> ROLLBACK
     *   paid >= Mad Amt           -> STABLE     otherwise            -> FLOW (stored as "unpaid")
     * $alsoPaid adds an amount not yet verified, to show the status a pending receipt will lead to.
     */
    public function resolutionStatus(float $alsoPaid = 0): string
    {
        $paid = $alsoPaid + (float) $this->receipts()->where('status', 'verified')
            ->when($this->allocation_date, fn ($q) => $q->whereDate('collected_on', '>=', $this->allocation_date))
            ->sum('amount');
        $amount = fn ($v) => (float) preg_replace('/[^0-9.]/', '', (string) $v);
        $due = (float) $this->outstanding_amount;
        $rollback = $amount($this->extra('Rollback Amt'));
        $mad = (float) $this->mad_amount ?: $amount($this->extra('Mad Amt'));

        return match (true) {
            $due > 0 && $paid >= $due => 'normal',
            $rollback > 0 && $paid >= $rollback => 'rollback',
            $mad > 0 && $paid >= $mad => 'stable',
            default => 'unpaid',
        };
    }

    /** Sets the status from the collections (see resolutionStatus); the reports follow it. */
    public function refreshResolution(): void
    {
        $status = $this->resolutionStatus();
        if ($status !== $this->status) {
            $this->update(['status' => $status]);
        }
    }

    public function balance(): float
    {
        return max(0, (float) $this->outstanding_amount - $this->verifiedCollected());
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
    /**
     * Cases of the FOS products a person looks after, for one mapping field (product_manager_name, team_leader_name,
     * manager_name or telecaller_name): the FOS has this person for the case's product, or - when the FOS has nobody
     * chosen for that product - as the FOS default.
     */
    public function scopeHandledByPerson(Builder $q, string $field, string $name): Builder
    {
        $field = match ($field) {
            'product_manager_name', 'team_leader_name', 'manager_name', 'telecaller_name' => $field,
            default => throw new \InvalidArgumentException("Unknown mapping field {$field}"),
        };
        // the FOS's own row for the case's product
        $override = fn ($x) => $x->selectRaw('1')->from('fos_product_managers as fpm')
            ->whereColumn('fpm.employee_id', 'case_allocations.employee_id')
            ->whereRaw('UPPER(TRIM(fpm.product)) = UPPER(TRIM(collection_cases.product))');
        $named = fn ($x) => $x->whereNotNull("fpm.{$field}")->where("fpm.{$field}", '!=', '');

        return $q->whereHas('currentAllocations', fn ($a) => $a->where('role_type', 'FOS')->where(fn ($w) => $w
            ->whereExists(fn ($x) => $override($x)->where("fpm.{$field}", $name))
            ->orWhere(fn ($d) => $d
                ->whereIn('case_allocations.employee_id', EmployeeOfficeDetail::where('employee_type', 'FOS')->where($field, $name)->select('employee_id'))
                ->whereNotExists(fn ($x) => $named($override($x))))));
    }

    /** Cases of the FOS products a Product Manager looks after. */
    public function scopeHandledByProductManager(Builder $q, string $name): Builder
    {
        return $this->scopeHandledByPerson($q, 'product_manager_name', $name);
    }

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

        // Product Manager: cases of the products they are Product Manager of (each product of a FOS can have its own),
        // or cases whose allocation file names them directly
        if ($user->hasRole('Product Manager') && ! $user->hasRole('TEAM LEADER')) {
            $name = Employee::where('id', $employeeId ?? 0)->value('name_as_per_aadhaar');

            return $q->where(fn ($w) => $w->handledByProductManager($name ?: '__none__')->orWhere('product_manager_id', $employeeId ?? 0));
        }

        // Team Leader: cases of the FOS products mapped to them (each product of a FOS can have its own Team Leader),
        // or cases whose allocation file names them directly (works without a FOS Mapping)
        if ($user->hasRole('TEAM LEADER')) {
            $name = Employee::where('id', $employeeId ?? 0)->value('name_as_per_aadhaar');

            return $q->where(fn ($w) => $w->handledByPerson('team_leader_name', $name ?: '__none__')->orWhere('team_leader_id', $employeeId ?? 0));
        }

        // TCO Manager: cases handled by tele callers
        if ($user->hasRole('TCO Manager')) {
            return $q->whereHas('currentAllocations', fn ($a) => $a->where('role_type', 'TCO'));
        }

        return $q;
    }
}
