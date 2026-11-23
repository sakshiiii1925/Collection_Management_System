                    <div class="col-md-4">
                        <label class="form-label">Employee Type</label>
                        <select name="employee_type" class="form-select">
                            <option value="">Select Employee Type</option>
                            @foreach(['Permanent','Contract','Temporary','Probation'] as $type)
                                <option value="{{ $type }}" @selected(old('employee_type', $office?->employee_type) == $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Salary</label>
                        <input type="number" step="0.01" name="salary" class="form-control" value="{{ old('salary', $office?->salary) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Commission</label>
                        <input type="number" step="0.01" name="commission" class="form-control" value="{{ old('commission', $office?->commission) }}">
                    </div>
                    @foreach([
                        'firm_name' => 'Firm Name',
                        'branch_name' => 'Branch Name',
                        'area_name' => 'Area Name',
                        'department' => 'Department',
                        'office_designation' => 'Office Designation',
                        'pf_number' => 'PF Number',
                        'uan_number' => 'UAN Number',
                        'esic_number' => 'ESIC Number',
                        'insurance_policy_number' => 'Insurance Policy Number'
                    ] as $field => $label)
                        <div class="col-md-4">
                            <label class="form-label">{{ $label }}</label>
                            <input type="text" name="{{ $field }}" class="form-control" value="{{ old($field, $office?->{$field}) }}">
                        </div>
                    @endforeach
                    <div class="col-md-4">
                        <label class="form-label">Insurance Start Date</label>
                        <input type="date" name="insurance_start_date" class="form-control"
                               value="{{ old('insurance_start_date', $office?->insurance_start_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Insurance Expiry Date</label>
                        <input type="date" name="insurance_expiry_date" class="form-control"
                               value="{{ old('insurance_expiry_date', $office?->insurance_expiry_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Document Status</label>
                        <div class="form-control bg-light">{{ ucfirst($office?->document_status ?? 'pending') }}</div>
                        <small class="text-muted">Changed only through authorized approval process.</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Resignation Date</label>
                        <input type="date" name="resignation_date" class="form-control"
                               value="{{ old('resignation_date', $office?->resignation_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">DRA Registration Date</label>
                        <input type="date" name="dra_registration_date" class="form-control"
                               value="{{ old('dra_registration_date', $office?->dra_registration_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">DRA Training Date</label>
                        <input type="date" name="dra_training_date" class="form-control"
                               value="{{ old('dra_training_date', $office?->dra_training_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Resignation Reason</label>
                        <textarea name="resignation_reason" class="form-control" rows="2">{{ old('resignation_reason', $office?->resignation_reason) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Employment Status and Remarks --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-briefcase me-2 text-primary"></i>Employment Information</h6>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Employee Status</label>
                        <select name="employee_status" class="form-select">
                            @foreach(['active','inactive','resigned','terminated'] as $status)
                                <option value="{{ $status }}" @selected(old('employee_status', $employee->employee_status) == $status)>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3">{{ old('remarks', $employee->remarks) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="d-flex justify-content-end gap-2 mb-4">
            <a href="{{ route('employees.show', $employee->id) }}" class="btn btn-light border px-4">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">
                <i class="bi bi-check-circle me-1"></i> Update Employee
            </button>
        </div>
    </form>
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

    sameAddress?.addEventListener('change', function () {
        if (this.checked) {
            addressFields.forEach(function (fields) {
                const source = document.querySelector('[name="' + fields[0] + '"]');
                const target = document.getElementById(fields[1]);
                if (source && target) target.value = source.value;
            });
        }
    });
});
</script>
@endsection
