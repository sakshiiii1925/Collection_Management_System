{{-- Shown when the chosen PTP Master code is PAID: the money is sent to Collections as a receipt awaiting approval --}}
<div class="col-md-7 paid d-none"><div class="row g-2">
    <div class="col-4"><label class="form-label small mb-0">Paid amount (₹)</label><input type="number" step="0.01" min="1" name="paid_amount" class="form-control form-control-sm"></div>
    <div class="col-4"><label class="form-label small mb-0">Payment mode</label>
        <select name="paid_mode" class="form-select form-select-sm">@foreach(\App\Models\CollectionReceipt::MODES as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach</select></div>
    <div class="col-4"><label class="form-label small mb-0">Ref / UTR no (non-cash)</label><input type="text" name="paid_reference" maxlength="80" class="form-control form-control-sm"></div>
    <div class="col-12 small text-muted">This goes to Collections &rarr; Pending Approval for the manager to verify.</div>
</div></div>
