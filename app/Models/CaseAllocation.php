<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaseAllocation extends Model
{
    protected $fillable = ['case_id', 'employee_id', 'role_type', 'allocated_by', 'allocated_at', 'released_at', 'remarks'];

    protected function casts(): array
    {
        return ['allocated_at' => 'datetime', 'released_at' => 'datetime'];
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(CollectionCase::class, 'case_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }
}
