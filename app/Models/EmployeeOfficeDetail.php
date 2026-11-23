<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeOfficeDetail extends Model
{
    protected $fillable = [
        'employee_id',
        'employee_type',
        'salary',
        'commission',
        'firm_name',
        'branch_name',
        'area_name',
        'department',
        'office_designation',
        'pf_number',
        'uan_number',
        'esic_number',
        'insurance_policy_number',
        'insurance_start_date',
        'insurance_expiry_date',
        'document_status',
        'document_approved_by',
        'document_approved_at',
        'resignation_date',
        'resignation_reason',
        'dra_registration_date',
        'dra_training_date',
    ];

    protected function casts(): array
    {
        return [
            'salary' => 'decimal:2',
            'commission' => 'decimal:2',
            'insurance_start_date' => 'date',
            'insurance_expiry_date' => 'date',
            'document_approved_at' => 'datetime',
            'resignation_date' => 'date',
            'dra_registration_date' => 'date',
            'dra_training_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function documentApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'document_approved_by');
    }
}
