
@extends('layouts.app')

@section('content')

<div class="container-fluid">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">Employee Profile</h4>
            <p class="text-muted mb-0">Complete employee information</p>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('employees.index') }}" class="btn btn-light border">
                Back
            </a>

            @can('employees.edit')
            <a href="{{ route('employees.edit', $employee->id) }}"
               class="btn btn-primary">
                Edit Employee
            </a>
            @endcan
        </div>
    </div>

    {{-- Employee Basic Card --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex align-items-center gap-4 flex-wrap">

                @if($employee->photo_path)
                    <img
                        src="{{ route('employees.photo', $employee->id) }}"
                        alt="Employee Photo"
                        style="width:110px;height:110px;object-fit:cover;border-radius:14px;"
                    >
                @else
                    <div class="bg-light rounded d-flex align-items-center justify-content-center"
                         style="width:110px;height:110px;">
                        <span class="text-muted fs-1">👤</span>
                    </div>
                @endif

                <div class="flex-grow-1">
                    <h4 class="fw-bold mb-1">
                        {{ $employee->name_as_per_aadhaar }}
                    </h4>

                    <div class="text-muted mb-2">
                        {{ $employee->employee_id }}
                    </div>

                    <div class="d-flex gap-2 flex-wrap">
                        <span class="badge bg-primary">
                            {{ $employee->designation ?? 'Designation Not Set' }}
                        </span>

                        <span class="badge bg-success">
                            {{ ucfirst($employee->employee_status) }}
                        </span>

                        @if($employee->product)
                            <span class="badge bg-light text-dark border">
                                {{ $employee->product }}
                            </span>
                        @endif
                    </div>
                </div>

                <div>
                    <div class="text-muted small">Date of Joining</div>
                    <strong>
                        {{ $employee->date_of_joining?->format('d M Y') ?? '—' }}
                    </strong>
                </div>

            </div>
        </div>
    </div>

    {{-- Personal Information --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Personal Information</h6>
        </div>

        <div class="card-body">
            <div class="row g-3">

                @php
                    $personal = [
                        'Title' => $employee->title,
                        'Full Name' => $employee->name_as_per_aadhaar,
                        'Gender' => $employee->gender,
                        'Marital Status' => $employee->marital_status,
                        'Father / Husband Name' => $employee->father_husband_name,
                        'Date of Birth' => $employee->date_of_birth?->format('d M Y'),
                        'Education' => $employee->highest_education,
                        'Blood Group' => $employee->blood_group,
                        'Height' => $employee->height,
                        'Weight' => $employee->weight,
                    ];
                @endphp

                @foreach($personal as $label => $value)
                    <div class="col-md-4 col-sm-6">
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="fw-semibold">{{ $value ?: '—' }}</div>
                    </div>
                @endforeach

            </div>
        </div>
    </div>

    {{-- Contact Information --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Contact Information</h6>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="text-muted small">Email</div>
                    <strong>{{ $employee->email ?: '—' }}</strong>
                </div>

                <div class="col-md-4">
                    <div class="text-muted small">Primary Mobile</div>
                    <strong>{{ $employee->primary_mobile ?: '—' }}</strong>
                </div>

                <div class="col-md-4">
                    <div class="text-muted small">Secondary Mobile</div>
                    <strong>{{ $employee->secondary_mobile ?: '—' }}</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- Address Information --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Address Information</h6>
        </div>

        <div class="card-body">
            <div class="row g-4">

                @foreach(['permanent' => 'Permanent Address', 'present' => 'Present Address'] as $type => $heading)

                    @php
                        $address = $employee->addresses->firstWhere('address_type', $type);
                    @endphp

                    <div class="col-md-6">
                        <h6 class="fw-bold mb-3">{{ $heading }}</h6>

                        @if($address)
                            <p class="mb-1">{{ $address->address_line }}</p>
                            <p class="text-muted small mb-0">
                                {{ $address->taluka }},
                                {{ $address->district }},
                                {{ $address->state }} -
                                {{ $address->pin_code }}
                            </p>
                        @else
                            <span class="text-muted">Address not available</span>
                        @endif
                    </div>

                @endforeach

            </div>
        </div>
    </div>

    {{-- Bank and KYC --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Bank Details & KYC Information</h6>
            <small class="text-muted">Sensitive information is masked.</small>
        </div>

        <div class="card-body">
            @php
                $kyc = $employee->bankKycDetails;

                $mask = function ($value) {
                    if (!$value) {
                        return '—';
                    }

                    $value = (string) $value;
                    return str_repeat('*', max(0, strlen($value) - 4))
                        . substr($value, -4);
                };
            @endphp

            @if($kyc)
                <div class="row g-3">

                    <div class="col-md-4">
                        <div class="text-muted small">Bank Name</div>
                        <strong>{{ $kyc->bank_name ?: '—' }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Account Holder</div>
                        <strong>{{ $kyc->account_holder_name ?: '—' }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Account Number</div>
                        <strong>{{ $mask($kyc->account_number) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">IFSC</div>
                        <strong>{{ $mask($kyc->ifsc_code) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Aadhaar Number</div>
                        <strong>{{ $mask($kyc->aadhaar_number) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">PAN Number</div>
                        <strong>{{ $mask($kyc->pan_number) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Ration Card</div>
                        <strong>{{ $mask($kyc->ration_card_number) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Voter ID</div>
                        <strong>{{ $mask($kyc->voter_id) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Driving Licence</div>
                        <strong>{{ $mask($kyc->driving_license_number) }}</strong>
                    </div>

                </div>
            @else
                <p class="text-muted mb-0">Bank and KYC details not available.</p>
            @endif
        </div>
    </div>

    {{-- Nominee --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Nominee Information</h6>
        </div>

        <div class="card-body">
            @if($employee->nominee)
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="text-muted small">Nominee Name</div>
                        <strong>{{ $employee->nominee->nominee_name }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Relationship</div>
                        <strong>{{ $employee->nominee->relationship }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Date of Birth</div>
                        <strong>{{ $employee->nominee->date_of_birth?->format('d M Y') ?? '—' }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Aadhaar Number</div>
                        <strong>{{ $mask($employee->nominee->aadhaar_number) }}</strong>
                    </div>

                    <div class="col-md-4">
                        <div class="text-muted small">Occupation</div>
                        <strong>{{ $employee->nominee->occupation ?: '—' }}</strong>
                    </div>
                </div>
            @else
                <p class="text-muted mb-0">Nominee information not available.</p>
            @endif
        </div>
    </div>

    {{-- References --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Reference Information</h6>
        </div>

        <div class="card-body">
            <div class="row g-4">
                @forelse($employee->references as $reference)
                    <div class="col-md-6">
                        <h6 class="fw-bold">{{ $reference->reference_type }}</h6>
                        <div>{{ $reference->reference_name }}</div>
                        <div class="text-muted small">{{ $reference->designation }}</div>
                        <div class="text-muted small">{{ $reference->address }}</div>
                        <div class="text-muted small">{{ $reference->mobile }}</div>
                    </div>
                @empty
                    <div class="col-12 text-muted">References not available.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Office Details --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Office & Employment Details</h6>
        </div>

        <div class="card-body">

            @if($employee->officeDetails)
                @php
                    $office = $employee->officeDetails;

                    $officeFields = [
                        'Employee Type' => $office->employee_type,
<<<<<<< HEAD
                        'Pay Type' => $office->pay_type,
                        'Salary / Commission' => $office->salary_commission,
                        'Firm Name' => $office->firm_name,
                        'Finance' => $office->finance_name,
                        'Team Leader' => $office->team_leader_name,
                        'Product Manager' => $office->product_manager_name,
                        'Telecaller' => $office->telecaller_name,
=======
                        'Salary' => $office->salary,
                        'Commission' => $office->commission,
                        'Firm Name' => $office->firm_name,
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
                        'Branch' => $office->branch_name,
                        'Area' => $office->area_name,
                        'Department' => $office->department,
                        'Office Designation' => $office->office_designation,
                        'PF Number' => $office->pf_number,
                        'UAN Number' => $office->uan_number,
                        'ESIC Number' => $office->esic_number,
                        'Insurance Policy' => $office->insurance_policy_number,
                        'Insurance Start' => $office->insurance_start_date?->format('d M Y'),
                        'Insurance Expiry' => $office->insurance_expiry_date?->format('d M Y'),
                        'Document Status' => $office->document_status,
                        'Resignation Date' => $office->resignation_date?->format('d M Y'),
                        'Resignation Reason' => $office->resignation_reason,
                        'DRA Registration' => $office->dra_registration_date?->format('d M Y'),
                        'DRA Training' => $office->dra_training_date?->format('d M Y'),
                    ];
                @endphp

                <div class="row g-3">
                    @foreach($officeFields as $label => $value)
                        <div class="col-md-4 col-sm-6">
                            <div class="text-muted small">{{ $label }}</div>
                            <strong>{{ $value ?: '—' }}</strong>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-muted mb-0">Office details not available.</p>
            @endif

        </div>
    </div>

    {{-- Documents --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0">Employee Documents</h6>
        </div>

        <div class="card-body">
            @if($employee->documents->count())
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead>
                            <tr>
                                <th>Document Name</th>
                                <th>Type</th>
                                <th>Verification Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($employee->documents as $document)
                                <tr>
                                    <td>{{ $document->document_name }}</td>
                                    <td>{{ $document->document_type }}</td>
                                    <td>{{ ucfirst($document->verification_status) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">No documents uploaded.</p>
            @endif
        </div>
    </div>

</div>

@endsection
