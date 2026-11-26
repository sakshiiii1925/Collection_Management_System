<form method="POST" action="{{ route('follow-ups.complete', $f) }}" class="row g-2 bg-light rounded p-2">
    @csrf @method('PUT')
    <div class="col-md-4">
        <label class="form-label small mb-0">Outcome</label>
        <select name="outcome" class="form-select form-select-sm" required onchange="this.closest('form').querySelector('.ptp').classList.toggle('d-none', this.value !== 'promise_to_pay')">
            <option value="">-- Select --</option>
            @foreach(\App\Models\FollowUp::OUTCOMES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-8 ptp d-none">
        <div class="row g-2">
            <div class="col-6"><label class="form-label small mb-0">Promise date</label><input type="date" name="promise_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
            <div class="col-6"><label class="form-label small mb-0">Promise amount (₹)</label><input type="number" step="0.01" min="1" name="promise_amount" class="form-control form-control-sm"></div>
        </div>
    </div>
    <div class="col-md-6"><label class="form-label small mb-0">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm"></div>
    <div class="col-md-4"><label class="form-label small mb-0">Next follow-up (optional)</label><input type="date" name="next_due_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Save</button></div>
</form>
