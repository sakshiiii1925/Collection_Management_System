@extends('layouts.app')

@section('content')



    <div class="container-fluid">

        {{-- Page Header --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Employee Master</h4>
                <p class="text-muted mb-0">Manage employee information and records</p>
            </div>

            <div class="d-flex flex-wrap gap-2">
               @can('employees.view')
    @include('partials.download-button', [
        'url' => route('employees.index'),
        'pdf' => true
    ])
@endcan
                @can('employees.import')
                <a href="{{ route('employees.import') }}" class="btn btn-outline-primary">
                    <i class="bi bi-cloud-upload me-1"></i> Upload Employees
                </a>
                @endcan
                @can('employees.create')
                <a href="{{ route('employees.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Add Employee
                </a>
                @endcan
            </div>
        </div>

        {{-- Bulk Upload Result --}}
        @if(session('import_summary'))
            @php $summary = session('import_summary'); @endphp
            <div class="alert {{ count($summary['errors']) ? 'alert-warning' : 'alert-success' }} alert-dismissible fade show">
                <strong>Upload finished:</strong>
                {{ $summary['created'] }} employee(s) created{{ $summary['logins'] ? ', ' . $summary['logins'] . ' login(s) created' : '' }}{{ count($summary['errors']) ? ', ' . count($summary['errors']) . ' row(s) skipped:' : '' }}
                @if(count($summary['errors']))
                    <ul class="mb-0 mt-2">
                        @foreach($summary['errors'] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
                @if($summary['logins'] && session()->has('bulk_login_credentials'))
                    <a href="{{ route('employees.import.credentials') }}" class="btn btn-sm btn-dark mt-2">Download temporary passwords (one time only)</a>
                @endif
                @if($summary['created'] > 0 && session()->has('last_import'))
                    @can('employees.import')
                    <form action="{{ route('employees.import.undo') }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Permanently delete the {{ $summary['created'] }} employee(s) from this upload{{ $summary['logins'] ? ' and their ' . $summary['logins'] . ' login(s)' : '' }}? This cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger mt-2"><i class="bi bi-trash me-1"></i> Delete this upload</button>
                    </form>
                    @endcan
                @endif
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Success Message --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Validation Errors --}}
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show">
                <strong>Please correct the following errors:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- Employee Statistics --}}
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Employees</p>
                        <h3 class="fw-bold mb-0">{{ $employees->total() }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Current Page Records</p>
                        <h3 class="fw-bold mb-0">{{ $employees->count() }}</h3>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Showing Page</p>
                        <h3 class="fw-bold mb-0">{{ $employees->currentPage() }}</h3>
                    </div>
                </div>
            </div>

        </div>

        {{-- Search and Filter --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">

                <form method="GET" action="{{ route('employees.index') }}">

                    <div class="row g-3 align-items-end">

                        <div class="col-md-6">
                            <label class="form-label">Search Employee</label>

                            <input type="text" name="search" class="form-control" placeholder="Employee ID, Name or Mobile"
                                value="{{ request('search') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label">Employee Status</label>

                            <select name="status" class="form-select">

                                <option value="">All Status</option>

                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>
                                    Active
                                </option>

                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>
                                    Inactive
                                </option>

                            </select>
                        </div>

                        <div class="col-md-3">

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-1"></i> Search
                            </button>

                            <a href="{{ route('employees.index') }}" class="btn btn-light border">
                                Reset
                            </a>

                        </div>

                    </div>

                </form>

            </div>
        </div>

        {{-- Employee Table --}}
        <div class="card border-0 shadow-sm">

            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Employee Records</h6>
            </div>

            <div class="card-body p-0">

                <div class="table-responsive">

                    <table class="table table-hover align-middle mb-0">

                        


<thead class="table-light">
    <tr>
        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_employee_id',
                'label' => 'Employee ID'
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_employee_name',
                'label' => 'Employee Name'
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_mobile',
                'label' => 'Mobile'
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_area',
                'label' => 'Area'
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_designation',
                'label' => 'Designation'
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_joining_date',
                'label' => 'Joining Date',
                'type' => 'date'
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_status',
                'label' => 'Status',
                'options' => [
                    'active' => 'Active',
                    'inactive' => 'Inactive'
                ]
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_login',
                'label' => 'Login Account',
                'options' => [
                    'created' => 'Login Created',
                    'not_created' => 'Not Created'
                ]
            ])
        </th>

        <th>
            @include('partials.employee-column-filter', [
                'name' => 'filter_role',
                'label' => 'Login Role'
            ])
        </th>

        <th class="text-center">Actions</th>
    </tr>
</thead>


                        <tbody>

                            @forelse($employees as $employee)

                                                <tr>

                                                    <td class="fw-semibold">
                                                        {{ $employee->employee_id }}
                                                    </td>

                                                    <td>
                                                        {{ $employee->name_as_per_aadhaar }}
                                                    </td>

                                                    <td>
                                                        {{ $employee->primary_mobile ?? '-' }}
                                                    </td>

                                                    <td>
                                                        {{ $employee->officeDetails?->area_name ?: '-' }}
                                                    </td>

                                                    <td>
                                                        {{ $employee->designation ?? '-' }}
                                                    </td>

                                                    <td>
                                                        {{ $employee->date_of_joining
                                ? $employee->date_of_joining->format('d-m-Y')
                                : '-' }}
                                                    </td>

                                                    {{-- Employee Status --}}
                                                    <td>
                                                        @if($employee->employee_status == 'active')

                                                            <span class="badge bg-success-subtle text-success">
                                                                Active
                                                            </span>

                                                        @else

                                                            <span class="badge bg-secondary-subtle text-secondary">
                                                                Inactive
                                                            </span>

                                                        @endif
                                                    </td>

                                                   {{-- Login Account Status --}}
<td>
    @if($employee->user_id)
        <span class="badge bg-success">Login Created</span>
    @else
        <span class="badge bg-warning text-dark">Not Created</span>
    @endif
</td>

{{-- Login Role --}}
<td>
    {{ $employee->user?->roles?->first()?->name ?? '-' }}
</td>

{{-- Actions --}}
<td class="text-center">

                                                        {{-- Create Login Button --}}
                                                        @if(
                                                                !$employee->user_id
                                                                && $employee->employee_status == 'active'
                                                                && ($employee->email || $employee->primary_mobile)
                                                                && auth()->user()->can('employee_logins.create')
                                                            )

                                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                                                                data-bs-target="#createLogin{{ $employee->id }}" title="Create Login">

                                                                <i class="bi bi-person-plus"></i>
                                                                Create Login

                                                            </button>

                                                        @endif

                                                        {{-- Edit Login Button --}}
                                                        @if(
                                                            $employee->user_id
                                                            && $employee->user
                                                            && !$employee->user->hasAnyRole(['Super Admin', 'Agency Owner'])
                                                            && auth()->user()->can('employee_logins.create')
                                                        )
                                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                                                data-bs-target="#editLogin{{ $employee->id }}" title="Edit Login / Password">
                                                                <i class="bi bi-key"></i>
                                                            </button>
                                                        @endif

                                                        {{-- Change Password Button (every employee with a login) --}}
                                                        @if(
                                                            $employee->user_id
                                                            && $employee->user
                                                            && auth()->user()->can('employee_logins.create')
                                                            && (!$employee->user->hasAnyRole(['Super Admin', 'Agency Owner']) || auth()->user()->hasRole('Super Admin'))
                                                        )
                                                            <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal"
                                                                data-bs-target="#changePassword{{ $employee->id }}" title="Change Password">
                                                                <i class="bi bi-shield-lock"></i>
                                                            </button>
                                                        @endif

                                                        {{-- View --}}
                                                        <a href="{{ route('employees.show', $employee->id) }}"
                                                            class="btn btn-sm btn-light border" title="View">

                                                            <i class="bi bi-eye"></i>

                                                        </a>

                                                        @can('employees.edit')
                                                        {{-- Edit --}}
                                                        <a href="{{ route('employees.edit', $employee->id) }}"
                                                            class="btn btn-sm btn-light border" title="Edit">

                                                            <i class="bi bi-pencil"></i>

                                                        </a>
                                                        @endcan

                                                        @can('employees.delete')
                                                        {{-- Deactivate --}}
                                                        <form action="{{ route('employees.destroy', $employee->id) }}" method="POST"
                                                            class="d-inline"
                                                            onsubmit="return confirm('Are you sure you want to deactivate this employee?')">

                                                            @csrf
                                                            @method('DELETE')

                                                            <button type="submit" class="btn btn-sm btn-light border text-danger"
                                                                title="Deactivate">

                                                                <i class="bi bi-person-x"></i>

                                                            </button>

                                                        </form>
                                                        @endcan

                                                    </td>

                                                </tr>

                            @empty

                                <tr>
                                <td colspan="10" class="text-center py-5">

                                        <i class="bi bi-people display-5 text-muted"></i>

                                        <h6 class="mt-3 fw-semibold">
                                            No Employees Found
                                        </h6>

                                        <p class="text-muted mb-3">
                                            Start by adding your first employee.
                                        </p>

                                        @can('employees.create')
                                        <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm">

                                            <i class="bi bi-plus-lg me-1"></i>
                                            Add Employee

                                        </a>
                                        @endcan

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

            <div class="card-footer bg-white">
                {{ $employees->links() }}
            </div>

        </div>

        {{-- Create Login Modals: Outside the Table --}}
        @foreach($employees as $employee)
            @if(
                    !$employee->user_id
                    && $employee->employee_status == 'active'
                    && ($employee->email || $employee->primary_mobile)
                    && auth()->user()->can('employee_logins.create')
                )

                <div class="modal fade" id="createLogin{{ $employee->id }}" tabindex="-1" aria-hidden="true">

                    <div class="modal-dialog">

                        <div class="modal-content">

                            <form method="POST" action="{{ route('employee-logins.store', $employee->id) }}">

                                @csrf

                                <div class="modal-header">

                                    <h5 class="modal-title">
                                        Create Employee Login
                                    </h5>

                                    <button type="button" class="btn-close" data-bs-dismiss="modal">
                                    </button>

                                </div>

                                <div class="modal-body">

                                    <div class="mb-3">
                                        <label class="form-label">Employee</label>

                                        <input type="text" class="form-control" value="{{ $employee->name_as_per_aadhaar }}"
                                            readonly>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>

                                        <input type="text" class="form-control" value="{{ $employee->email ?? 'Not Provided' }}"
                                            readonly>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Mobile Number</label>

                                        <input type="text" class="form-control"
                                            value="{{ $employee->primary_mobile ?? 'Not Provided' }}" readonly>
                                    </div>

                                    {{-- Employee Role --}}
                                    <div class="mb-3">

                                        <label class="form-label">
                                            Select Employee Role
                                        </label>

                                        <select name="role" class="form-select" required>

                                            <option value="">Select Role</option>

                                            <option value="Manager">Manager</option>
                                            <option value="Branch Manager">Branch Manager</option>
                                            <option value="Product Manager">Product Manager</option>
                                            <option value="TCO Manager">TCO Manager</option>
                                            <option value="TCO">TCO</option>
                                            <option value="FOS">FOS</option>
                                            <option value="TEAM LEADER">TEAM LEADER</option>
                                            <option value="HR Executive">HR Executive</option>

                                        </select>

                                    </div>

                                    {{-- Temporary Password --}}
                                    <div class="mb-3">

                                        <label class="form-label">
                                            Temporary Password
                                        </label>

                                        <input type="password" name="password" class="form-control" minlength="6"
                                            autocomplete="new-password" required>

                                    </div>

                                    {{-- Confirm Password --}}
                                    <div class="mb-3">

                                        <label class="form-label">
                                            Confirm Password
                                        </label>

                                        <input type="password" name="password_confirmation" class="form-control" minlength="6"
                                            autocomplete="new-password" required>

                                    </div>
                                    <div class="alert alert-info mb-0">
                                        The employee can log in using their email address
                                        or mobile number and temporary password.
                                    </div>

                                </div>

                                <div class="modal-footer">

                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">

                                        Cancel

                                    </button>

                                    <button type="submit" class="btn btn-primary">

                                        <i class="bi bi-person-plus me-1"></i>
                                        Create Login

                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            @endif

        @endforeach

        {{-- Edit Login Modals: Outside the Table --}}
        @foreach($employees as $employee)
            @if(
                $employee->user_id
                && $employee->user
                && !$employee->user->hasAnyRole(['Super Admin', 'Agency Owner'])
                && auth()->user()->can('employee_logins.create')
            )
                @php $u = $employee->user; $currentRole = $u->roles->first()?->name; @endphp
                <div class="modal fade" id="editLogin{{ $employee->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('employee-logins.update', $employee->id) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Edit Login &mdash; {{ $employee->name_as_per_aadhaar }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Login Email</label>
                                        <input type="email" name="email" class="form-control" value="{{ $u->email }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Login Mobile (10 digits)</label>
                                        <input type="text" name="mobile_number" class="form-control" maxlength="10" value="{{ $u->mobile_number }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Role</label>
                                        <select name="role" class="form-select" required>
                                            @foreach(\App\Http\Controllers\EmployeeLoginController::LOGIN_ROLES as $roleName)
                                                <option value="{{ $roleName }}" {{ $currentRole === $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">New Password <span class="text-muted">(leave blank to keep the current password)</span></label>
                                        <input type="password" name="password" class="form-control" minlength="6" autocomplete="new-password">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password">
                                    </div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="loginActive{{ $employee->id }}" {{ $u->is_active ? 'checked' : '' }}>
                                        <label class="form-check-label" for="loginActive{{ $employee->id }}">Login enabled</label>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Login</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach

        {{-- Change Password Modals: Outside the Table --}}
        @foreach($employees as $employee)
            @if(
                $employee->user_id
                && $employee->user
                && auth()->user()->can('employee_logins.create')
                && (!$employee->user->hasAnyRole(['Super Admin', 'Agency Owner']) || auth()->user()->hasRole('Super Admin'))
            )
                <div class="modal fade" id="changePassword{{ $employee->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('employee-logins.password', $employee->id) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title">Change Password &mdash; {{ $employee->name_as_per_aadhaar }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">New Password <span class="text-muted">(min 6 characters)</span></label>
                                        <input type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required>
                                    </div>
                                    <div class="alert alert-warning mb-0">The employee will be signed out of all other sessions.</div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-warning"><i class="bi bi-shield-lock me-1"></i> Change Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach

    </div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    let filterTimers = new WeakMap();

    document.querySelectorAll('.employee-filter-input').forEach(function (input) {

        // Text filters: automatically apply after typing stops.
        input.addEventListener('input', function () {

            clearTimeout(filterTimers.get(input));

            filterTimers.set(input, setTimeout(function () {
                input.form.requestSubmit();
            }, 500));

        });

        // Date and select filters: apply immediately.
        input.addEventListener('change', function () {
            clearTimeout(filterTimers.get(input));
            input.form.requestSubmit();
        });

    });

});
</script>

@endsection