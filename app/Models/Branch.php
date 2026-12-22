<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'agency_id', 'name', 'code', 'branch_manager_id', 'mobile', 'email',
        'address', 'city', 'state', 'pincode', 'status',
    ];

    /** Agency and branch names are kept in capital letters, the way the allocation file must write them. */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn ($v) => $v === null ? null : mb_strtoupper(trim($v)));
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'branch_manager_id');
    }
}
