<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeNominee extends Model
{
    protected $fillable = [
        'employee_id',
        'nominee_name',
        'relationship',
        'date_of_birth',
        'aadhaar_number',
        'occupation',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'aadhaar_number' => 'encrypted',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
