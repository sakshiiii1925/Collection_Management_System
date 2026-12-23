{{-- Shared by the Collection Approval and Pending screens: who approved (free text) (the case status is set automatically from the collections) --}}
<input type="text" name="approved_by_name" id="apprName" class="form-control form-control-sm" style="max-width:200px"
       maxlength="120" value="{{ auth()->user()->name }}" placeholder="Approved by (name)" title="Who is approving">
