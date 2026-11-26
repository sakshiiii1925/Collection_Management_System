<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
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
        'case_id', 'employee_id', 'due_date', 'mode', 'status', 'outcome', 'remarks',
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
