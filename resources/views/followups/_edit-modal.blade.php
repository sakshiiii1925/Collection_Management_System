{{-- Edit dialog for a follow-up response. Buttons (.cx-edit-btn) carry data-url, data-loan, data-customer, data-ptp, data-remarks, data-date, data-amount. --}}
@php $ptpOptions = \App\Models\PtpMaster::optionsFor(null); @endphp
<div class="modal fade" id="cxEdit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow" id="cxEditForm" style="border-radius:16px">
            @csrf @method('PUT')
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold">Edit response</h5>
                    <div class="text-muted small"><span class="fw-semibold" id="cxEditLoan"></span> &middot; <span id="cxEditCust"></span></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small mb-1">Response code</label>
                    <select name="ptp_master_id" id="cxEditPtp" class="form-select" required>
                        <option value="">-- Select code --</option>
                        @foreach($ptpOptions as $code => $items)
                            <optgroup label="{{ $code }}">
                                @foreach($items as $p)<option value="{{ $p->id }}" data-ptp="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'promise_to_pay' ? 1 : 0 }}">{{ $p->sub_code }} - {{ $p->remarks }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mb-3 d-none" id="cxEditPtpFields">
                    <div class="col-6"><label class="form-label small mb-1">Promise date</label><input type="date" name="promise_date" id="cxEditDate" class="form-control"></div>
                    <div class="col-6"><label class="form-label small mb-1">Promise amount (&#8377;)</label><input type="number" step="0.01" min="1" name="promise_amount" id="cxEditAmt" class="form-control"></div>
                </div>
                <div>
                    <label class="form-label small mb-1">Remarks</label>
                    <textarea name="remarks" id="cxEditRemarks" rows="3" maxlength="1000" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save changes</button>
            </div>
        </form>
    </div>
</div>
<script>
    (function () {
        const $ = id => document.getElementById(id);
        const sync = () => { const o = $('cxEditPtp').options[$('cxEditPtp').selectedIndex]; $('cxEditPtpFields').classList.toggle('d-none', !o || o.dataset.ptp !== '1'); };
        $('cxEditPtp').addEventListener('change', sync);
        document.querySelectorAll('.cx-edit-btn').forEach(b => b.addEventListener('click', () => {
            const d = b.dataset;
            $('cxEditForm').action = d.url;
            $('cxEditLoan').textContent = d.loan; $('cxEditCust').textContent = d.customer;
            $('cxEditPtp').value = d.ptp || ''; $('cxEditRemarks').value = d.remarks || '';
            $('cxEditDate').value = d.date || ''; $('cxEditAmt').value = d.amount || '';
            sync();
            bootstrap.Modal.getOrCreateInstance($('cxEdit')).show();
        }));
    })();
</script>
