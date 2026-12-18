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

    /** A FOS can work several products. They are stored comma-separated in the `product` column. */
    protected function product(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            set: function ($value) {
                $list = is_array($value) ? $value : explode(',', (string) $value);
                $list = array_values(array_unique(array_filter(array_map('trim', $list), 'strlen')));

                return $list ? implode(',', $list) : null;
            },
        );
    }

    /** Products as an array, e.g. ['AUTO', 'BL']. */
    public function getProductListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->product)), 'strlen'));
    }

    /** Product Managers chosen per product for this FOS. */
    public function productManagers(): HasMany
    {
        return $this->hasMany(FosProductManager::class, 'employee_id');
    }

    /**
     * One mapping field (team_leader_name, product_manager_name, manager_name, telecaller_name, finance_name) of this FOS
     * for one product: the one chosen for that product, else the FOS default of the mapping.
     * Load `productManagers` and `officeDetails` first when looping.
     */
    public function mappingFor(?string $product, string $field): ?string
    {
        $key = strtoupper(trim((string) $product));
        $row = $key === '' ? null : $this->productManagers->first(fn ($r) => strtoupper(trim($r->product)) === $key);

        return ($row?->$field ?: null) ?: ($this->officeDetails?->$field ?: null);
    }

    /** Product Manager of this FOS for one product: the one chosen for that product, else the default one of the mapping. */
    public function productManagerFor(?string $product): ?string
    {
        return $this->mappingFor($product, 'product_manager_name');
    }

    /** [product => name] of one mapping field for every product of the FOS (blank ones dropped). */
    public function mappingByProduct(string $field): array
    {
        $out = [];
        foreach ($this->product_list as $p) {
            if ($name = $this->mappingFor($p, $field)) {
                $out[$p] = $name;
            }
        }

        return $out;
    }

    /** "TW: Ravi, CC: Sunil" - every product of the FOS with its person (the name only when all products share one). */
    public function mappingSummary(string $field): string
    {
        $perProduct = $this->mappingByProduct($field);
        if (! $perProduct) {
            return (string) $this->officeDetails?->$field;
        }
        if (count(array_unique($perProduct)) === 1) {
            return reset($perProduct);
        }

        return implode(', ', array_map(fn ($p, $n) => "$p: $n", array_keys($perProduct), $perProduct));
    }

    public function productManagerSummary(): string
    {
        return $this->mappingSummary('product_manager_name');
    }

    /** Restrict a query to employees handling the given product (works with comma-separated values). */
    public function scopeHandlesProduct($query, string $product)
    {
        // portable (MySQL + SQLite): exact value, first, middle or last item of the comma-separated list
        $esc = addcslashes($product, '%_\\');

        return $query->where(fn ($w) => $w->where('product', $product)
            ->orWhere('product', 'like', $esc . ',%')
            ->orWhere('product', 'like', '%,' . $esc . ',%')
            ->orWhere('product', 'like', '%,' . $esc));
    }

    /** Active employees of the given office types (e.g. ['FOS','TCO']), for allocation / collector dropdowns. */
    public function scopeOfType($query, array $types)
    {
        return $query->where('employee_status', 'active')
            ->whereHas('officeDetails', fn ($q) => $q->whereIn('employee_type', $types));
    }
}
