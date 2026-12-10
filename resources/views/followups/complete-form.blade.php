@php
    // TCO sees the calling (TC) codes, FOS the field-visit (FV) codes; anyone else (admin / manager) sees both
    $type = strtoupper((string) ($f->employee?->officeDetails?->employee_type));
    $ptpOptions = \App\Models\PtpMaster::optionsFor(isset(\App\Models\PtpMaster::TYPES_BY_ROLE[$type]) ? $type : null);
@endphp
<form method="POST" action="{{ route('follow-ups.complete', $f) }}" class="row g-2 bg-light rounded p-2">
    @csrf @method('PUT')
    <div class="col-md-5">
        <label class="form-label small mb-0">Result (PTP Master)</label>
        <select name="ptp_master_id" class="form-select form-select-sm" required
                onchange="var o=this.options[this.selectedIndex];this.closest('form').querySelector('.ptp').classList.toggle('d-none', o.dataset.ptp !== '1');this.closest('form').querySelector('.paid').classList.toggle('d-none', o.dataset.paid !== '1')">
            <option value="">-- Select code --</option>
            @foreach($ptpOptions as $code => $items)
                <optgroup label="{{ $code }}">
                    @foreach($items as $p)<option value="{{ $p->id }}" data-ptp="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'promise_to_pay' ? 1 : 0 }}" data-paid="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'paid' ? 1 : 0 }}">{{ $p->sub_code }} - {{ $p->remarks }}</option>@endforeach
                </optgroup>
            @endforeach
        </select>
    </div>
    <div class="col-md-7 ptp d-none">
        <div class="row g-2">
            <div class="col-6"><label class="form-label small mb-0">Promise date</label><input type="date" name="promise_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
            <div class="col-6"><label class="form-label small mb-0">Promise amount (₹)</label><input type="number" step="0.01" min="1" name="promise_amount" class="form-control form-control-sm"></div>
        </div>
    </div>
    @include('followups._paid-fields')
    <div class="col-md-6"><label class="form-label small mb-0">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small mb-0">Next follow-up (optional)</label><input type="date" name="next_due_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Save</button></div>
</form>
