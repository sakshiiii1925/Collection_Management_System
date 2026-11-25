@extends('layouts.app')

@section('content')

@php
    $permanentAddress = $employee->addresses->firstWhere('address_type', 'permanent');
    $presentAddress = $employee->addresses->firstWhere('address_type', 'present');
    $bank = $employee->bankKycDetails;
    $nominee = $employee->nominee;
    $office = $employee->officeDetails;
    $reference1 = $employee->references->firstWhere('reference_type', 'Reference 1');
    $reference2 = $employee->references->firstWhere('reference_type', 'Reference 2');
@endphp


    <div class="container-fluid">

        {{-- Page Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Edit Employee</h4>
                <p class="text-muted mb-0">
                    Update employee information in Collection Pro
                </p>
            </div>

            <a href="{{ route('employees.index') }}" class="btn btn-light border">
                <i class="bi bi-arrow-left me-1"></i>
                Back to Employees
            </a>
        </div>

        {{-- Validation Errors --}}
        @if($errors->any())
            <div class="alert alert-danger">
                <strong>Please correct the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

       <form action="{{ route('employees.update', $employee->id) }}" method="POST" enctype="multipart/form-data">

            @csrf
            @method('PUT')

            {{-- Employee Identification --}}
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-person-badge me-2 text-primary"></i>
                        Employee Identification
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">
                                Employee ID <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="employee_id" class="form-control" value="{{ old('employee_id', $employee->employee_id) }}"
                                placeholder="Enter Employee ID" maxlength="50" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Product</label>
<<<<<<< HEAD
                            @include('employees.partials_select', ['name' => 'product', 'options' => \App\Models\EmployeeOfficeDetail::PRODUCTS, 'selected' => old('product', $employee->product), 'placeholder' => 'Select Product'])
=======
                            <input type="text" name="product" class="form-control" value="{{ old('product', $employee->product) }}"
                                placeholder="Enter Product">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Designation</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation', $employee->designation) }}"
                                placeholder="Enter Designation">
                        </div>

                    </div>
                </div>
            </div>

            {{-- Personal Information --}}
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-person me-2 text-primary"></i>
                        Personal Information
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-2">
                            <label class="form-label">Title</label>
                            <select name="title" class="form-select">
                                <option value="">Select</option>
                                @foreach(['Mr.', 'Mrs.', 'Ms.', 'Dr.'] as $title)
                                    <option value="{{ $title }}" {{ old('title', $employee->title) == $title ? 'selected' : '' }}>
                                        {{ $title }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">
                                Full Name as per Aadhaar
                                <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name_as_per_aadhaar" class="form-control"
                                value="{{ old('name_as_per_aadhaar', $employee->name_as_per_aadhaar) }}" placeholder="Enter Full Name" maxlength="150"
                                required>
                        </div>

                        <div class="col-md-5">
                            <label class="form-label">Father / Husband Name</label>
                            <input type="text" name="father_husband_name" class="form-control"
                                value="{{ old('father_husband_name', $employee->father_husband_name) }}" placeholder="Enter Father / Husband Name">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">Select Gender</option>
                                @foreach(['Male', 'Female', 'Other'] as $gender)
                                    <option value="{{ $gender }}" {{ old('gender', $employee->gender) == $gender ? 'selected' : '' }}>
                                        {{ $gender }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Marital Status</label>
                            <select name="marital_status" class="form-select">
                                <option value="">Select Status</option>
                                @foreach(['Single', 'Married', 'Divorced', 'Widowed'] as $status)
                                    <option value="{{ $status }}" {{ old('marital_status', $employee->marital_status) == $status ? 'selected' : '' }}>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="{{ old('date_of_birth', optional($employee->date_of_birth)->format('Y-m-d')) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Date of Joining</label>
                            <input type="date" name="date_of_joining" class="form-control"
                                value="{{ old('date_of_joining', optional($employee->date_of_joining)->format('Y-m-d')) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Highest Education</label>
<<<<<<< HEAD
                            @include('employees.partials_select', ['name' => 'highest_education', 'options' => \App\Models\EmployeeOfficeDetail::EDUCATIONS, 'selected' => old('highest_education', $employee->highest_education), 'placeholder' => 'Select Education'])
=======
                            <input type="text" name="highest_education" class="form-control"
                                value="{{ old('highest_education', $employee->highest_education) }}" placeholder="e.g. Graduate">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Blood Group</label>
                            <select name="blood_group" class="form-select">
                                <option value="">Select Blood Group</option>
                                @foreach(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $blood)
                                    <option value="{{ $blood }}" {{ old('blood_group', $employee->blood_group) == $blood ? 'selected' : '' }}>
                                        {{ $blood }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Height (CM)</label>
                            <input type="number" name="height" class="form-control" value="{{ old('height', $employee->height) }}" min="0"
                                max="300" step="0.01" placeholder="Height in CM">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Weight (KG)</label>
                            <input type="number" name="weight" class="form-control" value="{{ old('weight', $employee->weight) }}" min="0"
                                max="500" step="0.01" placeholder="Weight in KG">
                        </div>
<div class="col-md-4">
    <label class="form-label">Employee Photo</label>
    @if($employee->photo_path)
    <div class="mb-2">
        <img src="{{ route('employees.photo', $employee->id) }}"
             alt="Current Employee Photo"
             style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
        <div><small class="text-muted">Current Photo</small></div>
    </div>
@endif
<input
        type="file"
        name="photo"
        class="form-control"
        accept="image/jpeg,image/png,image/webp"
    >
    <small class="text-muted">
        JPG, PNG à¤•à¤¿à¤‚à¤µà¤¾ WEBP. Maximum size: 2 MB.
    </small>
</div>

                    </div>
                </div>
            </div>

            {{-- Contact Information --}}
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-telephone me-2 text-primary"></i>
                        Contact Information
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}"
                                placeholder="example@email.com">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Primary Mobile</label>
                            <input type="text" name="primary_mobile" class="form-control"
                                value="{{ old('primary_mobile', $employee->primary_mobile) }}" maxlength="20" placeholder="Primary Mobile Number">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Secondary Mobile</label>
                            <input type="text" name="secondary_mobile" class="form-control"
                                value="{{ old('secondary_mobile', $employee->secondary_mobile) }}" maxlength="20" placeholder="Secondary Mobile Number">
                        </div>

                    </div>
                </div>
            </div>

            {{-- Address Information --}}
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-geo-alt me-2 text-primary"></i>
                        Address Information
                    </h6>
                </div>

                <div class="card-body">

                    {{-- Permanent Address --}}
                    <h6 class="fw-semibold mb-3">Permanent Address</h6>

                    <div class="row g-3">

                        <div class="col-md-12">
                            <label class="form-label">Address</label>
                            <textarea name="permanent_address" class="form-control" rows="2"
                                placeholder="House No, Street, Area">{{ old('permanent_address', $permanentAddress?->address_line) }}</textarea>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Taluka</label>
                            <input type="text" name="permanent_taluka" class="form-control"
                                value="{{ old('permanent_taluka', $permanentAddress?->taluka) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">District</label>
                            <input type="text" name="permanent_district" class="form-control"
                                value="{{ old('permanent_district', $permanentAddress?->district) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">State</label>
                            <input type="text" name="permanent_state" class="form-control"
                                value="{{ old('permanent_state', $permanentAddress?->state) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">PIN Code</label>
                            <input type="text" name="permanent_pin_code" class="form-control" maxlength="10"
                                value="{{ old('permanent_pin_code', $permanentAddress?->pin_code) }}">
                        </div>

                    </div>

                    <hr class="my-4">

                    {{-- Present Address --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold mb-0">Present Address</h6>

                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="sameAddress">

                            <label class="form-check-label" for="sameAddress">
                                Same as Permanent Address
                            </label>
                        </div>
                    </div>

                    <div class="row g-3">

                        <div class="col-md-12">
                            <label class="form-label">Address</label>
                            <textarea name="present_address" id="present_address" class="form-control" rows="2"
                                placeholder="House No, Street, Area">{{ old('present_address', $presentAddress?->address_line) }}</textarea>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Taluka</label>
                            <input type="text" name="present_taluka" id="present_taluka" class="form-control"
                                value="{{ old('present_taluka', $presentAddress?->taluka) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">District</label>
                            <input type="text" name="present_district" id="present_district" class="form-control"
                                value="{{ old('present_district', $presentAddress?->district) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">State</label>
                            <input type="text" name="present_state" id="present_state" class="form-control"
                                value="{{ old('present_state', $presentAddress?->state) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">PIN Code</label>
                            <input type="text" name="present_pin_code" id="present_pin_code" class="form-control"
                                maxlength="10" value="{{ old('present_pin_code', $presentAddress?->pin_code) }}">
                        </div>

                    </div>

                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function () {

                    const sameAddress = document.getElementById('sameAddress');

                    const addressFields = [
                        ['permanent_address', 'present_address'],
                        ['permanent_taluka', 'present_taluka'],
                        ['permanent_district', 'present_district'],
                        ['permanent_state', 'present_state'],
                        ['permanent_pin_code', 'present_pin_code']
                    ];

                    sameAddress.addEventListener('change', function () {

                        if (this.checked) {
                            addressFields.forEach(function (fields) {
                                document.getElementById(fields[1]).value =
                                    document.querySelector('[name="' + fields[0] + '"]').value;
                            });
                        }

                    });

                });
            </script>

            {{-- Bank Details and KYC Information --}}
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-bank me-2 text-primary"></i>
                        Bank Details & KYC Information
                    </h6>
                </div>

                <div class="card-body">

                    {{-- Bank Details --}}
                    <h6 class="fw-semibold mb-3">Bank Account Details</h6>

                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Bank Name</label>
<<<<<<< HEAD
                            @include('employees.partials_select', ['name' => 'bank_name', 'options' => \App\Models\EmployeeOfficeDetail::BANKS, 'selected' => old('bank_name', $bank?->bank_name), 'placeholder' => 'Select Bank'])
=======
                            <input type="text" name="bank_name" class="form-control" value="{{ old('bank_name', $bank?->bank_name) }}"
                                placeholder="Enter Bank Name">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Account Holder Name</label>
                            <input type="text" name="account_holder_name" class="form-control"
                                value="{{ old('account_holder_name', $bank?->account_holder_name) }}" placeholder="Enter Account Holder Name">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Account Number</label>
                            <input type="password" name="account_number" class="form-control" autocomplete="new-password"
                                placeholder="Enter Account Number">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">IFSC Code</label>
                            <input type="text" name="ifsc_code" class="form-control" value="{{ old('ifsc_code', $bank?->ifsc_code) }}"
                                maxlength="11" placeholder="Enter IFSC Code">
                        </div>

                    </div>

                    <hr class="my-4">

                    {{-- KYC Details --}}
                    <h6 class="fw-semibold mb-3">Identity & KYC Documents</h6>

                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Aadhaar Number</label>
                            <input type="password" name="aadhaar_number" class="form-control" autocomplete="new-password"
                                maxlength="12" placeholder="Enter Aadhaar Number">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">PAN Number</label>
                            <input type="password" name="pan_number" class="form-control" autocomplete="new-password"
                                maxlength="10" placeholder="Enter PAN Number">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Ration Card Number</label>
                            <input type="password" name="ration_card_number" class="form-control"
                                autocomplete="new-password" placeholder="Enter Ration Card Number">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Voter ID</label>
                            <input type="password" name="voter_id" class="form-control" autocomplete="new-password"
                                placeholder="Enter Voter ID">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Driving Licence Number</label>
                            <input type="password" name="driving_license_number" class="form-control"
                                autocomplete="new-password" placeholder="Enter Driving Licence Number">
                        </div>

                    </div>

                    <div class="alert alert-info mt-4 mb-0">
                        <i class="bi bi-shield-lock me-2"></i>
                        Leave sensitive fields blank to keep their existing values. Bank and KYC information will be stored using
                        Laravel encrypted fields.
                    </div>

                </div>
            </div>

            {{-- Nominee Information --}}
            <div class="form-section">
                <div class="section-heading">
                    <h5>
                        <i class="bi bi-person-heart me-2"></i>
                        Nominee Information
                    </h5>
                    <p>Employee nominee details</p>
                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Nominee Name</label>
                        <input type="text" name="nominee_name" class="form-control" value="{{ old('nominee_name', $nominee?->nominee_name) }}"
                            placeholder="Enter nominee full name">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Relationship</label>
                        <select name="relationship" class="form-select">
                            <option value="">Select Relationship</option>
                            <option value="Father" {{ old('relationship', $nominee?->relationship) == 'Father' ? 'selected' : '' }}>Father</option>
                            <option value="Mother" {{ old('relationship', $nominee?->relationship) == 'Mother' ? 'selected' : '' }}>Mother</option>
                            <option value="Wife" {{ old('relationship', $nominee?->relationship) == 'Wife' ? 'selected' : '' }}>Wife</option>
                            <option value="Husband" {{ old('relationship', $nominee?->relationship) == 'Husband' ? 'selected' : '' }}>Husband</option>
                            <option value="Son">Son</option>
                            <option value="Daughter">Daughter</option>
                            <option value="Brother">Brother</option>
                            <option value="Sister">Sister</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Date of Birth</label>
                        <input type="date" name="nominee_date_of_birth" class="form-control"
                            value="{{ old('nominee_date_of_birth', optional($nominee?->date_of_birth)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Nominee Aadhaar Number</label>
                        <input type="password" name="nominee_aadhaar_number" class="form-control" maxlength="12"
                            inputmode="numeric" autocomplete="off" placeholder="Enter nominee Aadhaar">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Occupation</label>
                        <input type="text" name="nominee_occupation" class="form-control"
                            value="{{ old('nominee_occupation', $nominee?->occupation) }}" placeholder="Enter occupation">
                    </div>

                </div>
            </div>

            {{-- Employee Reference Information --}}
            <div class="form-section">

                <div class="section-heading">
                    <h5>
                        <i class="bi bi-people me-2"></i>
                        Reference Information
                    </h5>
                    <p>Employee reference details</p>
                </div>

                {{-- Reference 1 --}}
                <h6 class="mb-3">Reference 1</h6>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Reference Name</label>
                        <input type="text" name="reference1_name" class="form-control" value="{{ old('reference1_name', $reference1?->reference_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Designation</label>
                        <input type="text" name="reference1_designation" class="form-control"
                            value="{{ old('reference1_designation', $reference1?->designation) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Mobile Number</label>
                        <input type="text" name="reference1_mobile" class="form-control"
                            value="{{ old('reference1_mobile', $reference1?->mobile) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <textarea name="reference1_address" class="form-control"
                            rows="2">{{ old('reference1_address', $reference1?->address) }}</textarea>
                    </div>

                </div>

                <hr class="my-4">

                {{-- Reference 2 --}}
                <h6 class="mb-3">Reference 2</h6>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="form-label">Reference Name</label>
                        <input type="text" name="reference2_name" class="form-control" value="{{ old('reference2_name', $reference2?->reference_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Designation</label>
                        <input type="text" name="reference2_designation" class="form-control"
                            value="{{ old('reference2_designation', $reference2?->designation) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Mobile Number</label>
                        <input type="text" name="reference2_mobile" class="form-control"
                            value="{{ old('reference2_mobile', $reference2?->mobile) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Address</label>
                        <textarea name="reference2_address" class="form-control"
                            rows="2">{{ old('reference2_address', $reference2?->address) }}</textarea>
                    </div>

                </div>

            </div>

            {{-- Office Details --}}
            <div class="form-section">

                <div class="section-heading">
                    <h5>
                        <i class="bi bi-building me-2"></i>
                        Office & Employment Details
                    </h5>
                    <p>Official employee and company information</p>
                </div>

                <div class="row g-3">

                    <div class="col-md-4">
                        <label class="form-label">Employee Type</label>
                        <select name="employee_type" class="form-select">
                            <option value="">Select Employee Type</option>
<<<<<<< HEAD
                            @foreach(\App\Models\EmployeeOfficeDetail::TYPES as $type)
                                <option value="{{ $type }}" {{ old('employee_type', $office?->employee_type) == $type ? 'selected' : '' }}>{{ $type }}</option>
                            @endforeach
=======
                            <option value="Permanent" {{ old('employee_type', $office?->employee_type) == 'Permanent' ? 'selected' : '' }}>Permanent</option>
                            <option value="Contract" {{ old('employee_type', $office?->employee_type) == 'Contract' ? 'selected' : '' }}>Contract</option>
                            <option value="Temporary" {{ old('employee_type', $office?->employee_type) == 'Temporary' ? 'selected' : '' }}>Temporary</option>
                            <option value="Probation" {{ old('employee_type', $office?->employee_type) == 'Probation' ? 'selected' : '' }}>Probation</option>
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                        </select>
                    </div>

                    <div class="col-md-4">
<<<<<<< HEAD
                        <label class="form-label">Pay Type</label>
                        @include('employees.partials_select', ['name' => 'pay_type', 'options' => \App\Models\EmployeeOfficeDetail::PAY_TYPES, 'selected' => old('pay_type', $office?->pay_type), 'placeholder' => 'Select Pay Type'])
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Salary / Commission</label>
                        <input type="text" name="salary_commission" class="form-control" maxlength="100" value="{{ old('salary_commission', $office?->salary_commission) }}">
=======
                        <label class="form-label">Salary</label>
                        <input type="number" step="0.01" name="salary" class="form-control"" value="{{ old('salary', $office?->salary) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Commission</label>
                        <input type="number" step="0.01" name="commission" class="form-control"" value="{{ old('commission', $office?->commission) }}">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Firm Name</label>
<<<<<<< HEAD
                        @include('employees.partials_select', ['name' => 'firm_name', 'options' => \App\Models\EmployeeOfficeDetail::FIRMS, 'selected' => old('firm_name', $office?->firm_name), 'placeholder' => 'Select Firm'])
=======
                        <input type="text" name="firm_name" class="form-control"" value="{{ old('firm_name', $office?->firm_name) }}">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Branch Name</label>
<<<<<<< HEAD
                        @include('employees.partials_select', ['name' => 'branch_name', 'options' => \App\Models\EmployeeOfficeDetail::BRANCHES, 'selected' => old('branch_name', $office?->branch_name), 'placeholder' => 'Select Branch'])
=======
                        <input type="text" name="branch_name" class="form-control"" value="{{ old('branch_name', $office?->branch_name) }}">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Area Name</label>
<<<<<<< HEAD
                        @include('employees.partials_select', ['name' => 'area_name', 'options' => \App\Models\EmployeeOfficeDetail::AREAS, 'selected' => old('area_name', $office?->area_name), 'placeholder' => 'Select Area'])
                    </div>


                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        @include('employees.partials_select', ['name' => 'department', 'options' => \App\Models\EmployeeOfficeDetail::DEPARTMENTS, 'selected' => old('department', $office?->department), 'placeholder' => 'Select Department'])
=======
                        <input type="text" name="area_name" class="form-control"" value="{{ old('area_name', $office?->area_name) }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <input type="text" name="department" class="form-control"" value="{{ old('department', $office?->department) }}">
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Office Designation</label>
                        <input type="text" name="office_designation" class="form-control"" value="{{ old('office_designation', $office?->office_designation) }}">
                    </div>

<<<<<<< HEAD
                    {{-- FOS mapping: shown only when Employee Type = FOS --}}
                    <div class="col-12 fos-mapping" style="display:none">
                        <div class="fos-box">
                            <div class="fos-title"><i class="bi bi-diagram-3 me-2"></i>FOS Mapping</div>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label">Finance Name</label>
                                    @include('employees.partials_select', ['name' => 'finance_name', 'options' => \App\Models\EmployeeOfficeDetail::FINANCES, 'selected' => old('finance_name', $office?->finance_name), 'placeholder' => 'Select Finance'])</div>
                                <div class="col-md-4"><label class="form-label">Team Leader Name</label>
                                    @include('employees.partials_select', ['name' => 'team_leader_name', 'options' => \App\Models\EmployeeOfficeDetail::namesByType('TLD'), 'selected' => old('team_leader_name', $office?->team_leader_name), 'placeholder' => 'Select Team Leader'])</div>
                                <div class="col-md-4"><label class="form-label">Product Manager Name</label>
                                    @include('employees.partials_select', ['name' => 'product_manager_name', 'options' => \App\Models\EmployeeOfficeDetail::productManagerNames(), 'selected' => old('product_manager_name', $office?->product_manager_name), 'placeholder' => 'Select Product Manager'])</div>
                                <div class="col-md-4"><label class="form-label">Telecaller Name</label>
                                    @include('employees.partials_select', ['name' => 'telecaller_name', 'options' => \App\Models\EmployeeOfficeDetail::namesByType('TCO'), 'selected' => old('telecaller_name', $office?->telecaller_name), 'placeholder' => 'Select Telecaller'])</div>
                            </div>
                        </div>
                    </div>


=======
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                    <div class="col-md-4">
                        <label class="form-label">PF Number</label>
                        <input type="text" name="pf_number" class="form-control"" value="{{ old('pf_number', $office?->pf_number) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">UAN Number</label>
                        <input type="text" name="uan_number" class="form-control"" value="{{ old('uan_number', $office?->uan_number) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">ESIC Number</label>
                        <input type="text" name="esic_number" class="form-control"" value="{{ old('esic_number', $office?->esic_number) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Insurance Policy Number</label>
                        <input type="text" name="insurance_policy_number" class="form-control"" value="{{ old('insurance_policy_number', $office?->insurance_policy_number) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Insurance Start Date</label>
                        <input type="date" name="insurance_start_date" class="form-control"" value="{{ old('insurance_start_date', optional($office?->insurance_start_date)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Insurance Expiry Date</label>
                        <input type="date" name="insurance_expiry_date" class="form-control"" value="{{ old('insurance_expiry_date', optional($office?->insurance_expiry_date)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-4"><label class="form-label">Document Status</label><div class="form-control bg-light">{{ ucfirst($office?->document_status ?? 'pending') }}</div><small class="text-muted">Managed through document approval.</small></div><div class="col-md-4">
                        <label class="form-label">Resignation Date</label>
                        <input type="date" name="resignation_date" class="form-control"" value="{{ old('resignation_date', optional($office?->resignation_date)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">DRA Registration Date</label>
                        <input type="date" name="dra_registration_date" class="form-control"" value="{{ old('dra_registration_date', optional($office?->dra_registration_date)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">DRA Training Date</label>
                        <input type="date" name="dra_training_date" class="form-control"" value="{{ old('dra_training_date', optional($office?->dra_training_date)->format('Y-m-d')) }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Resignation Reason</label>
<<<<<<< HEAD
                        @include('employees.partials_select', ['name' => 'resignation_reason', 'options' => \App\Models\EmployeeOfficeDetail::RESIGNATION_REASONS, 'selected' => old('resignation_reason', $office?->resignation_reason), 'placeholder' => 'Select Reason'])
=======
                        <textarea name="resignation_reason" class="form-control" rows="2">{{ old('resignation_reason', $office?->resignation_reason) }}</textarea>
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                    </div>

                </div>
            </div>


            {{-- Employment Information --}}
            <div class="card border-0 shadow-sm mb-4">

                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0">
                        <i class="bi bi-briefcase me-2 text-primary"></i>
                        Employment Information
                    </h6>
                </div>

                <div class="card-body">
                    <div class="row g-3">

                        <div class="col-md-4">
                            <label class="form-label">Employee Status</label>
                            <select name="employee_status" class="form-select">
                                <option value="active" {{ old('employee_status', 'active') == 'active' ? 'selected' : '' }}>
                                    Active
                                </option>
                                <option value="inactive" {{ old('employee_status', $employee->employee_status) == 'inactive' ? 'selected' : '' }}>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3"
                                placeholder="Enter additional information">{{ old('remarks', $employee->remarks) }}</textarea>
                        </div>

                    </div>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="d-flex justify-content-end gap-2 mb-4">

                <a href="{{ route('employees.index') }}" class="btn btn-light border px-4">
                    Cancel
                </a>

                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-circle me-1"></i>
                    Update Employee
                </button>

            </div>

        </form>

    </div>

<<<<<<< HEAD

<script>
document.addEventListener('DOMContentLoaded', function () {
    var type = document.querySelector('select[name="employee_type"]');
    var box = document.querySelector('.fos-mapping');
    if (!type || !box) return;
    function toggle() { box.style.display = type.value === 'FOS' ? '' : 'none'; }
    type.addEventListener('change', toggle); toggle();
});
</script>

@endsection
=======
@endsection
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
