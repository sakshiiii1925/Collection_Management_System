<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'product',
        'designation',
        'title',
        'name_as_per_aadhaar',
        'gender',
        'marital_status',
        'father_husband_name',
        'date_of_joining',
        'date_of_birth',
        'highest_education',
        'blood_group',
        'height',
        'weight',
        'photo_path',
        'email',
        'primary_mobile',
        'secondary_mobile',
        'employee_status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'date_of_joining' => 'date',
            'date_of_birth' => 'date',
            'height' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }
public function addresses(): HasMany
{
    return $this->hasMany(EmployeeAddress::class);
}
public function bankKycDetails(): HasOne
{
    return $this->hasOne(EmployeeBankKycDetail::class);
}
public function nominee(): HasOne
{
    return $this->hasOne(EmployeeNominee::class);
}
public function officeDetails(): HasOne
{
    return $this->hasOne(EmployeeOfficeDetail::class);
}
public function references(): HasMany
{
    return $this->hasMany(EmployeeReference::class);
}
public function documents(): HasMany
{
    return $this->hasMany(EmployeeDocument::class);
}
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
public function employee(): HasOne
{
    return $this->hasOne(Employee::class);
}

    /** Active employees of the given office types (e.g. ['FOS','TCO']), for allocation / collector dropdowns. */
    public function scopeOfType($query, array $types)
    {
        return $query->where('employee_status', 'active')
            ->whereHas('officeDetails', fn ($q) => $q->whereIn('employee_type', $types));
    }
}
