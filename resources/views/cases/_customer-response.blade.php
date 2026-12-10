{{-- Case-wise customer response: what the customer said on each call (TCO) / visit (FOS), PTP Master code based --}}
<div class="content-card mb-3">
    <h6 class="fw-bold mb-3">Customer Response</h6>

    @if($canRespond)
    <form method="POST" action="{{ route('follow-ups.feedback.store', $case) }}" class="row g-2 mb-3 bg-light rounded p-2" id="crForm">
        @csrf
        @if($responseRole)
            <input type="hidden" name="role" value="{{ $responseRole }}">
        @else
            <div class="col-md-3"><label class="form-label small mb-0">Entered for</label>
                <select name="role" class="form-select form-select-sm" id="crRole" required>
                    <option value="TCO">TCO (call)</option><option value="FOS">FOS (visit)</option></select></div>
        @endif
        <div class="col-md-{{ $responseRole ? 5 : 4 }}"><label class="form-label small mb-0">Customer response ({{ $responseRole === 'FOS' ? 'visit' : ($responseRole === 'TCO' ? 'call' : 'call / visit') }})</label>
            <select name="ptp_master_id" class="form-select form-select-sm" id="crCode" required>
                <option value="">-- Select code --</option>
                @foreach($ptpOptions as $code => $items)
                    <optgroup label="{{ $code }}">@foreach($items as $p)<option value="{{ $p->id }}" data-type="{{ $p->type }}" data-ptp="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'promise_to_pay' ? 1 : 0 }}" data-paid="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'paid' ? 1 : 0 }}">{{ $p->sub_code }} - {{ $p->remarks }}</option>@endforeach</optgroup>
                @endforeach
            </select></div>
        <div class="col-md-5 cr-ptp d-none"><div class="row g-2">
            <div class="col-6"><label class="form-label small mb-0">Promise date</label><input type="date" name="promise_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
            <div class="col-6"><label class="form-label small mb-0">Promise amount (₹)</label><input type="number" step="0.01" min="1" name="promise_amount" class="form-control form-control-sm"></div>
        </div></div>
        @include('followups._paid-fields')
        <div class="col-md-6"><label class="form-label small mb-0">What the customer said</label><input type="text" name="remarks" maxlength="1000" class="form-control form-control-sm"></div>
        <div class="col-md-4"><label class="form-label small mb-0">Next follow-up (optional)</label><input type="date" name="next_due_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Save</button></div>
    </form>
    <script>
    (function () {
        var f = document.getElementById('crForm'), code = document.getElementById('crCode'), role = document.getElementById('crRole');
        var types = {TCO: ['TC', 'CF'], FOS: ['FV', 'CF']};
        function sync() {
            var o = code.options[code.selectedIndex];
            f.querySelector('.cr-ptp').classList.toggle('d-none', !o || o.dataset.ptp !== '1');
            f.querySelector('.paid').classList.toggle('d-none', !o || o.dataset.paid !== '1');
        }
        function filter() {
            if (!role) return;
            Array.prototype.forEach.call(code.querySelectorAll('option[data-type]'), function (op) {
                var ok = types[role.value].indexOf(op.dataset.type) !== -1;
                op.hidden = op.disabled = !ok;
            });
            Array.prototype.forEach.call(code.querySelectorAll('optgroup'), function (g) {
                g.hidden = !g.querySelector('option:not([disabled])');
            });
            if (code.selectedOptions[0] && code.selectedOptions[0].disabled) code.value = '';
            sync();
        }
        code.addEventListener('change', sync);
        if (role) { role.addEventListener('change', filter); filter(); }
    })();
    </script>
    @endif

    @forelse($responses as $r)
        <div class="border-bottom py-2">
            <span class="badge bg-secondary">{{ $r->ptp_sub_code ?: '-' }}</span>
            <strong class="ms-1">{{ $r->ptpMaster?->remarks ?: (\App\Models\FollowUp::OUTCOMES[$r->outcome] ?? '-') }}</strong>
            <span class="text-muted small">· {{ \App\Models\FollowUp::MODES[$r->mode] ?? $r->mode }} · {{ ($r->completed_at ?? $r->due_date)->format('d M Y H:i') }}</span>
            @if($r->promise_date)<span class="small">· promised ₹{{ number_format($r->promise_amount, 2) }} on {{ $r->promise_date->format('d M Y') }}</span>@endif
            <div class="small text-muted">{{ $r->employee?->name_as_per_aadhaar ?: '-' }}@if($r->remarks) · {{ $r->remarks }}@endif</div>
        </div>
    @empty
        <p class="text-muted small mb-0">No customer response recorded yet.</p>
    @endforelse
</div>
