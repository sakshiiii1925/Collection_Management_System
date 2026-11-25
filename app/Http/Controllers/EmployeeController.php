<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class EmployeeController extends Controller implements HasMiddleware
{
    /**
     * Role-based access. Super Admin passes every check via Gate::before.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:employees.view', only: ['index', 'show', 'photo']),
            new Middleware('permission:employees.create', only: ['create', 'store']),
            new Middleware('permission:employees.edit', only: ['edit', 'update']),
            new Middleware('permission:employees.delete', only: ['destroy']),
        ];
    }

    /**
     * Display employee listing.
     */
    public function index(Request $request)
    {
        $query = Employee::query()
<<<<<<< HEAD
            ->with(['addresses', 'officeDetails', 'user.roles']);
=======
            ->with(['addresses', 'officeDetails', 'user']);
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636

        // Employee search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('employee_id', 'like', "%{$search}%")
                    ->orWhere('name_as_per_aadhaar', 'like', "%{$search}%")
                    ->orWhere('primary_mobile', 'like', "%{$search}%");
            });
        }

        // Employee status filter
        if ($request->filled('status')) {
            $query->where('employee_status', $request->status);
        }

        $employees = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', compact('employees'));
    }

    /**
     * Show employee creation form.
     */
    public function create()
    {
        return view('employees.create');
    }

    /**
     * Store new employee.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([

            // Employee Identification
            'employee_id' => [
                'required',
                'string',
                'max:50',
                'unique:employees,employee_id',
            ],

<<<<<<< HEAD
            'product' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::PRODUCTS)],
=======
            'product' => ['nullable', 'string', 'max:255'],
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            'designation' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:10'],

            // Personal Information
            'name_as_per_aadhaar' => [
                'required',
                'string',
                'max:150',
            ],

            'gender' => ['nullable', 'string', 'max:20'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'father_husband_name' => ['nullable', 'string', 'max:150'],

            'date_of_joining' => ['nullable', 'date'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],

<<<<<<< HEAD
            'highest_education' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::EDUCATIONS)],
=======
            'highest_education' => ['nullable', 'string', 'max:255'],
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            'blood_group' => ['nullable', 'string', 'max:10'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:500'],
            // Employee Photo
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],

            // Contact Information
            'email' => ['nullable', 'email', 'max:255'],
            'primary_mobile' => ['nullable', 'string', 'max:20'],
            'secondary_mobile' => ['nullable', 'string', 'max:20'],

            'employee_status' => ['nullable', 'in:active,inactive'],
            'remarks' => ['nullable', 'string'],

            // Permanent Address
            'permanent_address' => ['nullable', 'string', 'max:2000'],
            'permanent_taluka' => ['nullable', 'string', 'max:100'],
            'permanent_district' => ['nullable', 'string', 'max:100'],
            'permanent_state' => ['nullable', 'string', 'max:100'],
            'permanent_pin_code' => ['nullable', 'string', 'max:10'],

            // Present Address
            'present_address' => ['nullable', 'string', 'max:2000'],
            'present_taluka' => ['nullable', 'string', 'max:100'],
            'present_district' => ['nullable', 'string', 'max:100'],
            'present_state' => ['nullable', 'string', 'max:100'],
            'present_pin_code' => ['nullable', 'string', 'max:10'],

            // Bank Details
<<<<<<< HEAD
            'bank_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::BANKS)],
=======
            'bank_name' => ['nullable', 'string', 'max:255'],
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            'account_holder_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'ifsc_code' => ['nullable', 'string', 'max:11'],

            // KYC Details
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'ration_card_number' => ['nullable', 'string', 'max:50'],
            'voter_id' => ['nullable', 'string', 'max:50'],
            'driving_license_number' => ['nullable', 'string', 'max:50'],

            // Nominee Information
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'nominee_date_of_birth' => ['nullable', 'date'],
            'nominee_aadhaar_number' => ['nullable', 'digits:12'],
            'nominee_occupation' => ['nullable', 'string', 'max:150'],

            // Reference 1
            'reference1_name' => ['nullable', 'string', 'max:150'],
            'reference1_designation' => ['nullable', 'string', 'max:150'],
            'reference1_mobile' => ['nullable', 'string', 'max:20'],
            'reference1_address' => ['nullable', 'string', 'max:2000'],

            // Reference 2
            'reference2_name' => ['nullable', 'string', 'max:150'],
            'reference2_designation' => ['nullable', 'string', 'max:150'],
            'reference2_mobile' => ['nullable', 'string', 'max:20'],
            'reference2_address' => ['nullable', 'string', 'max:2000'],
            // Office and Employment Details
<<<<<<< HEAD
            'employee_type' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::TYPES)],
            'pay_type' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::PAY_TYPES)],
            'salary_commission' => ['nullable', 'string', 'max:100'],

            'firm_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::FIRMS)],
            'finance_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::FINANCES)],
            'team_leader_name' => ['nullable', 'string', 'max:150'],
            'product_manager_name' => ['nullable', 'string', 'max:150'],
            'telecaller_name' => ['nullable', 'string', 'max:150'],
            'branch_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::BRANCHES)],
            'area_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::AREAS)],
            'department' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::DEPARTMENTS)],
=======
            'employee_type' => ['nullable', 'string', 'max:50'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'commission' => ['nullable', 'numeric', 'min:0'],

            'firm_name' => ['nullable', 'string', 'max:255'],
            'branch_name' => ['nullable', 'string', 'max:255'],
            'area_name' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            'office_designation' => ['nullable', 'string', 'max:255'],

            'pf_number' => ['nullable', 'string', 'max:100'],
            'uan_number' => ['nullable', 'string', 'max:100'],
            'esic_number' => ['nullable', 'string', 'max:100'],

            'insurance_policy_number' => ['nullable', 'string', 'max:150'],
            'insurance_start_date' => ['nullable', 'date'],
            'insurance_expiry_date' => [
                'nullable',
                'date',
                'after_or_equal:insurance_start_date',
            ],

            'document_status' => [
                'nullable',
                'in:pending,submitted,approved,rejected',
            ],

            'resignation_date' => ['nullable', 'date'],
<<<<<<< HEAD
            'resignation_reason' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::RESIGNATION_REASONS)],
=======
            'resignation_reason' => ['nullable', 'string', 'max:2000'],
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636

            'dra_registration_date' => ['nullable', 'date'],
            'dra_training_date' => ['nullable', 'date'],
        ]);

        $validated['employee_status'] =
            $validated['employee_status'] ?? 'active';

        DB::transaction(function () use ($validated, $request) {
            // Employee information
            $employeeData = collect($validated)
                ->except([


                    'photo',

                    // Permanent Address
                    'permanent_address',
                    'permanent_taluka',
                    'permanent_district',
                    'permanent_state',
                    'permanent_pin_code',

                    // Present Address
                    'present_address',
                    'present_taluka',
                    'present_district',
                    'present_state',
                    'present_pin_code',

                    // Bank and KYC
                    'bank_name',
                    'account_holder_name',
                    'account_number',
                    'ifsc_code',
                    'aadhaar_number',
                    'pan_number',
                    'ration_card_number',
                    'voter_id',
                    'driving_license_number',

                    // Nominee
                    'nominee_name',
                    'relationship',
                    'nominee_date_of_birth',
                    'nominee_aadhaar_number',
                    'nominee_occupation',

                    // Office Details
                    'employee_type',
<<<<<<< HEAD
                    'pay_type',
                    'salary_commission',
                    'firm_name',
                    'finance_name',
                    'team_leader_name',
                    'product_manager_name',
                    'telecaller_name',
=======
                    'salary',
                    'commission',
                    'firm_name',
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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
                    'resignation_date',
                    'resignation_reason',
                    'dra_registration_date',
                    'dra_training_date',
                ])
                ->all();

            // Store Employee Photo in private local storage
            if ($request->hasFile('photo')) {
                $employeeData['photo_path'] = $request->file('photo')
                    ->store('employee-photos', 'local');
            }

            $employee = Employee::create($employeeData);

            // Permanent and Present Addresses
            $addressTypes = [
                'permanent',
                'present',
            ];

            foreach ($addressTypes as $type) {

                $address = [
                    'address_line' => $validated[$type . '_address'] ?? null,
                    'taluka' => $validated[$type . '_taluka'] ?? null,
                    'district' => $validated[$type . '_district'] ?? null,
                    'state' => $validated[$type . '_state'] ?? null,
                    'pin_code' => $validated[$type . '_pin_code'] ?? null,
                ];

                if (
                    collect($address)->filter(
                        fn($value) => filled($value)
                    )->isNotEmpty()
                ) {
                    $employee->addresses()->create([
                        'address_type' => $type,
                        ...$address,
                    ]);
                }
            }

            // Bank and KYC Details
            $bankKycData = [
                'bank_name' => $validated['bank_name'] ?? null,
                'account_holder_name' => $validated['account_holder_name'] ?? null,
                'account_number' => $validated['account_number'] ?? null,
                'ifsc_code' => $validated['ifsc_code'] ?? null,
                'aadhaar_number' => $validated['aadhaar_number'] ?? null,
                'pan_number' => $validated['pan_number'] ?? null,
                'ration_card_number' => $validated['ration_card_number'] ?? null,
                'voter_id' => $validated['voter_id'] ?? null,
                'driving_license_number' => $validated['driving_license_number'] ?? null,
            ];

            if (
                collect($bankKycData)->filter(
                    fn($value) => filled($value)
                )->isNotEmpty()
            ) {
                $employee->bankKycDetails()->create($bankKycData);
            }

            // Save Nominee Information
            $nomineeData = [
                'nominee_name' => $validated['nominee_name'] ?? null,
                'relationship' => $validated['relationship'] ?? null,
                'date_of_birth' => $validated['nominee_date_of_birth'] ?? null,
                'aadhaar_number' => $validated['nominee_aadhaar_number'] ?? null,
                'occupation' => $validated['nominee_occupation'] ?? null,
            ];

            if (
                collect($nomineeData)->filter(
                    fn($value) => filled($value)
                )->isNotEmpty()
            ) {
                $employee->nominee()->create($nomineeData);
            }
            // Save Employee References

            $referenceTypes = [
                'reference1' => 'Reference 1',
                'reference2' => 'Reference 2',
            ];

            foreach ($referenceTypes as $prefix => $type) {

                $referenceData = [
                    'reference_type' => $type,
                    'reference_name' => $validated[$prefix . '_name'] ?? null,
                    'designation' => $validated[$prefix . '_designation'] ?? null,
                    'mobile' => $validated[$prefix . '_mobile'] ?? null,
                    'address' => $validated[$prefix . '_address'] ?? null,
                ];

                $referenceFields = collect($referenceData)->except([
                    'reference_type',
                ]);

                if (
                    $referenceFields->filter(
                        fn($value) => filled($value)
                    )->isNotEmpty()
                ) {
                    $employee->references()->create($referenceData);
                }
            }
            // Save Office and Employment Details

            $officeData = [
                'employee_type' => $validated['employee_type'] ?? null,
<<<<<<< HEAD
                'pay_type' => $validated['pay_type'] ?? null,
                'salary_commission' => $validated['salary_commission'] ?? null,

                'firm_name' => $validated['firm_name'] ?? null,
                'finance_name' => $validated['finance_name'] ?? null,
                'team_leader_name' => $validated['team_leader_name'] ?? null,
                'product_manager_name' => $validated['product_manager_name'] ?? null,
                'telecaller_name' => $validated['telecaller_name'] ?? null,
=======
                'salary' => $validated['salary'] ?? null,
                'commission' => $validated['commission'] ?? null,

                'firm_name' => $validated['firm_name'] ?? null,
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                'branch_name' => $validated['branch_name'] ?? null,
                'area_name' => $validated['area_name'] ?? null,
                'department' => $validated['department'] ?? null,
                'office_designation' => $validated['office_designation'] ?? null,

                'pf_number' => $validated['pf_number'] ?? null,
                'uan_number' => $validated['uan_number'] ?? null,
                'esic_number' => $validated['esic_number'] ?? null,

                'insurance_policy_number' => $validated['insurance_policy_number'] ?? null,
                'insurance_start_date' => $validated['insurance_start_date'] ?? null,
                'insurance_expiry_date' => $validated['insurance_expiry_date'] ?? null,

                'document_status' => $validated['document_status'] ?? 'pending',

                'resignation_date' => $validated['resignation_date'] ?? null,
                'resignation_reason' => $validated['resignation_reason'] ?? null,

                'dra_registration_date' => $validated['dra_registration_date'] ?? null,
                'dra_training_date' => $validated['dra_training_date'] ?? null,
            ];

            if (
                collect($officeData)->except(['document_status'])->filter(
                    fn($value) => filled($value)
                )->isNotEmpty()
            ) {
                $employee->officeDetails()->create($officeData);
            }

        });

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee and related details saved successfully.');
    }

    /**
     * Display employee details.
     */
    public function show(string $id)
    {
        $employee = Employee::with([
            'addresses',
            'bankKycDetails',
            'nominee',
            'references',
            'officeDetails',
            'documents',
            'user',
        ])->findOrFail($id);

        return view('employees.show', compact('employee'));
    }

    /**
     * Show employee edit form.
     */

    public function edit(string $id)
    {
        $employee = Employee::with([
            'addresses',
            'bankKycDetails',
            'nominee',
            'references',
            'officeDetails',
            'documents',
            'user',
        ])->findOrFail($id);

        $permanentAddress = $employee->addresses
            ->firstWhere('address_type', 'permanent');

        $presentAddress = $employee->addresses
            ->firstWhere('address_type', 'present');

        $office = $employee->officeDetails;
        $nominee = $employee->nominee;

        $reference1 = $employee->references
            ->firstWhere('reference_type', 'Reference 1');

        $reference2 = $employee->references
            ->firstWhere('reference_type', 'Reference 2');

        return view('employees.edit', compact(
            'employee',
            'permanentAddress',
            'presentAddress',
            'office',
            'nominee',
            'reference1',
            'reference2'
        ));
    }



    /**
     * Update employee and all related details.
     */
    public function update(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);

        $validated = $request->validate([

            // Employee Identification
            'employee_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_id')->ignore($employee->id),
            ],

            'product' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:10'],

            // Personal Information
            'name_as_per_aadhaar' => ['required', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'max:20'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'father_husband_name' => ['nullable', 'string', 'max:150'],
            'date_of_joining' => ['nullable', 'date'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'highest_education' => ['nullable', 'string', 'max:255'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'height' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:500'],

            // Photo
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],

            // Contact
            'email' => ['nullable', 'email', 'max:255'],
            'primary_mobile' => ['nullable', 'string', 'max:20'],
            'secondary_mobile' => ['nullable', 'string', 'max:20'],

            'employee_status' => ['required', 'in:active,inactive,resigned,terminated'],
            'remarks' => ['nullable', 'string'],

            // Permanent Address
            'permanent_address' => ['nullable', 'string', 'max:2000'],
            'permanent_taluka' => ['nullable', 'string', 'max:100'],
            'permanent_district' => ['nullable', 'string', 'max:100'],
            'permanent_state' => ['nullable', 'string', 'max:100'],
            'permanent_pin_code' => ['nullable', 'string', 'max:10'],

            // Present Address
            'present_address' => ['nullable', 'string', 'max:2000'],
            'present_taluka' => ['nullable', 'string', 'max:100'],
            'present_district' => ['nullable', 'string', 'max:100'],
            'present_state' => ['nullable', 'string', 'max:100'],
            'present_pin_code' => ['nullable', 'string', 'max:10'],

            // Bank and KYC
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_holder_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'ifsc_code' => ['nullable', 'string', 'max:11'],
            'aadhaar_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:20'],
            'ration_card_number' => ['nullable', 'string', 'max:50'],
            'voter_id' => ['nullable', 'string', 'max:50'],
            'driving_license_number' => ['nullable', 'string', 'max:50'],

            // Nominee
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:100'],
            'nominee_date_of_birth' => ['nullable', 'date'],
            'nominee_aadhaar_number' => ['nullable', 'digits:12'],
            'nominee_occupation' => ['nullable', 'string', 'max:150'],

            // References
            'reference1_name' => ['nullable', 'string', 'max:150'],
            'reference1_designation' => ['nullable', 'string', 'max:150'],
            'reference1_mobile' => ['nullable', 'string', 'max:20'],
            'reference1_address' => ['nullable', 'string', 'max:2000'],

            'reference2_name' => ['nullable', 'string', 'max:150'],
            'reference2_designation' => ['nullable', 'string', 'max:150'],
            'reference2_mobile' => ['nullable', 'string', 'max:20'],
            'reference2_address' => ['nullable', 'string', 'max:2000'],

            // Office Details
<<<<<<< HEAD
            'employee_type' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::TYPES)],
            'pay_type' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::PAY_TYPES)],
            'salary_commission' => ['nullable', 'string', 'max:100'],
            'finance_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::FINANCES)],
            'team_leader_name' => ['nullable', 'string', 'max:150'],
            'product_manager_name' => ['nullable', 'string', 'max:150'],
            'telecaller_name' => ['nullable', 'string', 'max:150'],
            'firm_name' => ['nullable', 'in:' . implode(',', \App\Models\EmployeeOfficeDetail::FIRMS)],
=======
            'employee_type' => ['nullable', 'string', 'max:50'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'commission' => ['nullable', 'numeric', 'min:0'],
            'firm_name' => ['nullable', 'string', 'max:255'],
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            'branch_name' => ['nullable', 'string', 'max:255'],
            'area_name' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'office_designation' => ['nullable', 'string', 'max:255'],
            'pf_number' => ['nullable', 'string', 'max:100'],
            'uan_number' => ['nullable', 'string', 'max:100'],
            'esic_number' => ['nullable', 'string', 'max:100'],
            'insurance_policy_number' => ['nullable', 'string', 'max:150'],
            'insurance_start_date' => ['nullable', 'date'],
            'insurance_expiry_date' => [
                'nullable',
                'date',
                'after_or_equal:insurance_start_date',
            ],
            'resignation_date' => ['nullable', 'date'],
            'resignation_reason' => ['nullable', 'string', 'max:2000'],
            'dra_registration_date' => ['nullable', 'date'],
            'dra_training_date' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($validated, $request, $employee) {

            // 1. Update main employee information
            $employeeData = collect($validated)->only([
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
                'email',
                'primary_mobile',
                'secondary_mobile',
                'employee_status',
                'remarks',
            ])->all();

            // 2. Update employee photo
            if ($request->hasFile('photo')) {
                $disk = \Illuminate\Support\Facades\Storage::disk('local');

                $newPhotoPath = $request->file('photo')->store('employee-photos', 'local');

                $oldPhotoPath = $employee->photo_path;

                $employeeData['photo_path'] = $newPhotoPath;

                if ($oldPhotoPath && $disk->exists($oldPhotoPath)) {
                    $disk->delete($oldPhotoPath);
                }
            }

            $employee->update($employeeData);

            // 3. Update Permanent and Present Addresses
            foreach (['permanent', 'present'] as $type) {

                $addressData = [
                    'address_line' => $validated[$type . '_address'] ?? null,
                    'taluka' => $validated[$type . '_taluka'] ?? null,
                    'district' => $validated[$type . '_district'] ?? null,
                    'state' => $validated[$type . '_state'] ?? null,
                    'pin_code' => $validated[$type . '_pin_code'] ?? null,
                ];

                $employee->addresses()->updateOrCreate(
                    ['address_type' => $type],
                    $addressData
                );
            }

            // 4. Update Bank and KYC Details
            $bankKycData = [
                'bank_name' => $validated['bank_name'] ?? null,
                'account_holder_name' => $validated['account_holder_name'] ?? null,
                'account_number' => $validated['account_number'] ?? null,
                'ifsc_code' => $validated['ifsc_code'] ?? null,
                'aadhaar_number' => $validated['aadhaar_number'] ?? null,
                'pan_number' => $validated['pan_number'] ?? null,
                'ration_card_number' => $validated['ration_card_number'] ?? null,
                'voter_id' => $validated['voter_id'] ?? null,
                'driving_license_number' => $validated['driving_license_number'] ?? null,
            ];

            $bankKycData = collect($bankKycData)
                ->filter(fn($value) => filled($value))
                ->all();

            if (!empty($bankKycData)) {
                $employee->bankKycDetails()->updateOrCreate(
                    [],
                    $bankKycData
                );
            }

            // 5. Update Nominee
            $nomineeData = [
                'nominee_name' => $validated['nominee_name'] ?? null,
                'relationship' => $validated['relationship'] ?? null,
                'date_of_birth' => $validated['nominee_date_of_birth'] ?? null,
                'aadhaar_number' => $validated['nominee_aadhaar_number'] ?? null,
                'occupation' => $validated['nominee_occupation'] ?? null,
            ];

            if (
                $employee->nominee()->exists() ||
                collect($nomineeData)->filter(fn($value) => filled($value))->isNotEmpty()
            ) {
                $employee->nominee()->updateOrCreate([], $nomineeData);
            }

            // 6. Update References
            foreach ([
                'reference1' => 'Reference 1',
                'reference2' => 'Reference 2',
            ] as $prefix => $type) {

                $referenceData = [
                    'reference_name' => $validated[$prefix . '_name'] ?? null,
                    'designation' => $validated[$prefix . '_designation'] ?? null,
                    'mobile' => $validated[$prefix . '_mobile'] ?? null,
                    'address' => $validated[$prefix . '_address'] ?? null,
                ];

                if (
                    $employee->references()->where('reference_type', $type)->exists() ||
                    collect($referenceData)->filter(fn($value) => filled($value))->isNotEmpty()
                ) {
                    $employee->references()->updateOrCreate(
                        ['reference_type' => $type],
                        $referenceData
                    );
                }
            }

            // 7. Update Office Details
            $officeData = [
                'employee_type' => $validated['employee_type'] ?? null,
<<<<<<< HEAD
                'pay_type' => $validated['pay_type'] ?? null,
                'salary_commission' => $validated['salary_commission'] ?? null,
                'firm_name' => $validated['firm_name'] ?? null,
                'finance_name' => $validated['finance_name'] ?? null,
                'team_leader_name' => $validated['team_leader_name'] ?? null,
                'product_manager_name' => $validated['product_manager_name'] ?? null,
                'telecaller_name' => $validated['telecaller_name'] ?? null,
=======
                'salary' => $validated['salary'] ?? null,
                'commission' => $validated['commission'] ?? null,
                'firm_name' => $validated['firm_name'] ?? null,
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                'branch_name' => $validated['branch_name'] ?? null,
                'area_name' => $validated['area_name'] ?? null,
                'department' => $validated['department'] ?? null,
                'office_designation' => $validated['office_designation'] ?? null,
                'pf_number' => $validated['pf_number'] ?? null,
                'uan_number' => $validated['uan_number'] ?? null,
                'esic_number' => $validated['esic_number'] ?? null,
                'insurance_policy_number' => $validated['insurance_policy_number'] ?? null,
                'insurance_start_date' => $validated['insurance_start_date'] ?? null,
                'insurance_expiry_date' => $validated['insurance_expiry_date'] ?? null,
                'resignation_date' => $validated['resignation_date'] ?? null,
                'resignation_reason' => $validated['resignation_reason'] ?? null,
                'dra_registration_date' => $validated['dra_registration_date'] ?? null,
                'dra_training_date' => $validated['dra_training_date'] ?? null,
            ];

            if (
                $employee->officeDetails()->exists() ||
                collect($officeData)->filter(fn($value) => filled($value))->isNotEmpty()
            ) {
                $employee->officeDetails()->updateOrCreate([], $officeData);
            }
        });

        return redirect()
            ->route('employees.show', $employee->id)
            ->with('success', 'Employee and all related details updated successfully.');
    }


    /**
     * Soft delete employee.
     */
    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);

        $employee->delete();

        return redirect()
            ->route('employees.index')
            ->with('success', 'Employee deactivated successfully.');

    }
    /**
     * Display employee photo securely.
     */
    public function photo(string $id)
    {
        $employee = Employee::findOrFail($id);

        if (!$employee->photo_path) {
            abort(404, 'Employee photo not found.');
        }

        $disk = \Illuminate\Support\Facades\Storage::disk('local');

        if (!$disk->exists($employee->photo_path)) {
            abort(404, 'Employee photo file not found.');
        }

        $filePath = $disk->path($employee->photo_path);

        $mimeType = mime_content_type($filePath);

        if (
            !in_array($mimeType, [
                'image/jpeg',
                'image/png',
                'image/webp',
            ])
        ) {
            abort(404, 'Invalid photo format.');
        }

        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

<<<<<<< HEAD
}
=======
}
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
