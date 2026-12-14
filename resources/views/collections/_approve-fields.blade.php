{{-- Shared by the Collection Approval and Pending screens: who approved (free text) + optional case status --}}
<input type="text" name="approved_by_name" id="apprName" class="form-control form-control-sm" style="max-width:200px"
       maxlength="120" value="{{ auth()->user()->name }}" placeholder="Approved by (name)" title="Who is approving">
<select name="case_status" id="apprCaseStatus" class="form-select form-select-sm" style="max-width:190px" title="Update the case status on approval">
    <option value="">Case status: auto</option>
    @foreach(\App\Models\CollectionCase::STATUSES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
</select>
