<?php

namespace App\Models;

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

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }
}
