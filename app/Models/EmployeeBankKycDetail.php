<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class EmployeeBankKycDetail extends Model
{
    protected $fillable = [
        'employee_id',
        'bank_name',
        'account_holder_name',
        'account_number',
        'ifsc_code',
        'aadhaar_number',
        'pan_number',
        'ration_card_number',
        'voter_id',
        'driving_license_number',
    ];

    protected function casts(): array
    {
        return [
            'bank_name' => 'encrypted',
            'account_holder_name' => 'encrypted',
            'account_number' => 'encrypted',
            'ifsc_code' => 'encrypted',
            'aadhaar_number' => 'encrypted',
            'pan_number' => 'encrypted',
            'ration_card_number' => 'encrypted',
            'voter_id' => 'encrypted',
            'driving_license_number' => 'encrypted',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
