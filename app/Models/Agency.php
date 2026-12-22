<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agency extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'code', 'owner_name', 'mobile', 'email', 'gst_number',
        'pan_number', 'address', 'city', 'state', 'pincode', 'status',
    ];

    /** Agency and branch names are kept in capital letters, the way the allocation file must write them. */
    protected function name(): Attribute
    {
        return Attribute::make(set: fn ($v) => $v === null ? null : mb_strtoupper(trim($v)));
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
