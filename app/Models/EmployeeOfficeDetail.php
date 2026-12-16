<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeOfficeDetail extends Model
{
    /** Allowed employee types (BOS = Back Office Staff, FOS = Field Officer, TCO = Tele Caller, TLD = Team Leader). */
    public const TYPES = ['BOS', 'FOS', 'TCO', 'TLD'];

    public const PAY_TYPES = ['Commission', 'Salary + Commission'];

    public const DESIGNATIONS = [
        'HR Executive', 'HR Manager', 'TCO Manager', 'Teller (Cashier)', 'TCO', 'Team Leader',
        'Product Manager', 'Administrator', 'FOS', 'Manager', 'Branch Manager', 'Recovery Officer',
        'MD', 'Critical Coordinator',
    ];

    public const OCCUPATIONS = [
        'Farmer', 'Business', 'Housewife', 'Private Job', 'Government Job', 'Self Employed',
        'Teacher', 'Driver', 'Labour', 'Student', 'Retired', 'Other',
    ];

    public const FIRMS = ['OM CONSULTANT', 'ODFC'];

    public const FINANCES = ['AU', 'BAJAJ', 'HDB', 'HDFC', 'IDFC', 'KOTAK', 'L&T', 'MUTHOOT', 'THE BARAMATI BANK', 'TVS FINANCE'];

    public const BRANCHES = ['AHMEDNAGAR', 'AURANGABAD', 'BARAMATI', 'PANDHARPUR', 'PUNE', 'SATARA'];

    public const AREAS = [
        'BARAMATI', 'DAUND', 'BACK OFFICE', 'PHALTAN', 'INDAPUR', 'WALCHANDNAGAR', 'BHIGWAN',
        'AHMEDNAGAR', 'AKLUJ', 'SHIRUR', 'ATPADI', 'MALSHIRAS', 'MANGALWEDHA', 'PANDHARPUR',
        'SANGOLA', 'SATARA', 'WADUJ', 'KARAD', 'PUSEGAON', 'WAI', 'SHIRWAL', 'AURANGADABAD',
        'MAN', 'PUNE', 'SANGLI', 'MIRAJ', 'JAT', 'TASGOAN', 'WALWA', 'MOHOL',
    ];

    public const DEPARTMENTS = [
        'AU', 'BAJAJ', 'HDB', 'HDFC', 'HR', 'IDFC', 'KOTAK', 'L&T', 'TCO', 'THE BARAMATI BANK', 'TVS FINANCE',
    ];

    /** Product choices (same finance products as departments; edit if your list differs). */
    public const PRODUCTS = [
        'AUTO', 'BL', 'CC', 'CDPC', 'CTG', 'HL', 'LAP', 'MBL', 'MUDRA', 'PL', 'TW', 'WHEELS',
        'WOFF-AUTO', 'WOFF-BL', 'WOFF-CC', 'WOFF-CTG', 'WOFF-PL', 'WOFF-TW',
    ];

    /** Finance companies an FOS can be mapped to. */
    /** Names of employees of a given type (TLD / TCO) for the FOS mapping dropdowns. */
    public static function namesByType(string $type): array
    {
        return Employee::whereHas('officeDetails', fn ($q) => $q->where('employee_type', $type))
            ->orderBy('name_as_per_aadhaar')->pluck('name_as_per_aadhaar')->filter()->values()->all();
    }

    /** Names of employees who are managers (Manager role on their login, or designation Manager). */
    public static function managerNames(): array
    {
        return Employee::where(fn ($q) => $q->where('designation', 'Manager')
                ->orWhereHas('user.roles', fn ($r) => $r->where('name', 'Manager')))
            ->orderBy('name_as_per_aadhaar')->pluck('name_as_per_aadhaar')->filter()->values()->all();
    }

    /** Names of employees who are product managers (Product Manager role on their login, or designation Product Manager). */
    public static function productManagerNames(): array
    {
        return Employee::where(fn ($q) => $q->where('designation', 'Product Manager')
                ->orWhereHas('user.roles', fn ($r) => $r->where('name', 'Product Manager')))
            ->orderBy('name_as_per_aadhaar')->pluck('name_as_per_aadhaar')->filter()->values()->all();
    }

    public const EDUCATIONS = [
        'Below 10th', '10th Pass', '12th Pass', 'Diploma', 'ITI', 'Graduate', 'Post Graduate', 'Doctorate', 'Other',
    ];

    public const BANKS = [
        'State Bank of India', 'Bank of Maharashtra', 'Bank of Baroda', 'Bank of India', 'Canara Bank',
        'Union Bank of India', 'Punjab National Bank', 'Central Bank of India', 'Indian Bank', 'Indian Overseas Bank',
        'UCO Bank', 'HDFC Bank', 'ICICI Bank', 'Axis Bank', 'Kotak Mahindra Bank', 'IDFC FIRST Bank',
        'IndusInd Bank', 'Yes Bank', 'Federal Bank', 'AU Small Finance Bank', 'The Baramati Sahakari Bank',
        'Pune District Central Co-op Bank', 'India Post Payments Bank', 'Other',
    ];

    public const RESIGNATION_REASONS = [
        'Better Opportunity', 'Personal Reasons', 'Health Reasons', 'Higher Studies',
        'Relocation', 'Salary Issue', 'Performance Issue', 'Absconding', 'Terminated', 'Other',
    ];

    protected $fillable = [
        'employee_id',
        'employee_type',
        'pay_type',
        'salary_commission',
        'salary',
        'commission',
        'firm_name',
        'finance_name',
        'manager_name',
        'team_leader_name',
        'product_manager_name',
        'telecaller_name',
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
