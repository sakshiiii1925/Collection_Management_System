<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    /**
     * Only the allocated TCO (calls) or FOS (visits) may add a customer response. Returns the user's role ('TCO' / 'FOS'),
     * or null for everybody else (managers, team leaders, admins ... they can only view responses).
     */
    public static function responderRole(?\App\Models\User $user): ?string
    {
        if (! $user || ! $user->can('followups.create')) {
            return null;
        }
        $type = strtoupper((string) Employee::with('officeDetails')->where('user_id', $user->id)->first()?->officeDetails?->employee_type);

        return isset(PtpMaster::TYPES_BY_ROLE[$type]) ? $type : null;
    }

    public const MODES = ['call' => 'Phone Call', 'visit' => 'Field Visit', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'];

    public const OUTCOMES = [
        'promise_to_pay' => 'Promise to Pay',
        'paid' => 'Paid / Will Deposit',
        'callback' => 'Call Back Later',
        'no_answer' => 'No Answer / Not Reachable',
        'wrong_number' => 'Wrong Number',
        'refused' => 'Refused to Pay',
        'other' => 'Other',
    ];

    protected $fillable = [
        'case_id', 'employee_id', 'due_date', 'mode', 'status', 'outcome', 'ptp_master_id', 'ptp_sub_code', 'remarks',
        'promise_date', 'promise_amount', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'promise_date' => 'date',
            'promise_amount' => 'decimal:2',
            'completed_at' => 'datetime',
        ];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(CollectionCase::class, 'case_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function ptpMaster(): BelongsTo
    {
        return $this->belongsTo(PtpMaster::class);
    }

    /** Result shown to people: the PTP Master code and remark when recorded that way, else the old outcome label. */
    public function resultLabel(): string
    {
        if ($this->ptpMaster) {
            return $this->ptpMaster->label();
        }

        return $this->ptp_sub_code ?: (self::OUTCOMES[$this->outcome] ?? '');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePending(Builder $q): Builder
    {
        return $q->where('status', 'pending');
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->pending()->whereDate('due_date', '<', today());
    }

    public function scopeDueToday(Builder $q): Builder
    {
        return $q->pending()->whereDate('due_date', today());
    }

    public function isOverdue(): bool
    {
        return $this->status === 'pending' && $this->due_date->lt(today());
    }
}
