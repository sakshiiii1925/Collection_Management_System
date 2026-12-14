{{--
    Confirmation dialog for approve / reject. Lists the loan numbers being acted on.
    Rows opt in with data attributes on the checkbox / button:  data-loan  data-customer  data-amount
    JS:  cxConfirm({ action:'approve'|'reject', items:[{loan, customer, amount}], reason, approver, caseStatus }).then(ok => ...)
--}}
<div class="modal fade cx-confirm" id="cxConfirm" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-body p-0">
                <div class="cxc-top text-center px-4 pt-4 pb-3">
                    <span class="cxc-ic" id="cxcIcon"><i class="bi bi-patch-check-fill"></i></span>
                    <h5 class="fw-bold mt-3 mb-1" id="cxcTitle">Are you sure?</h5>
                    <p class="text-muted mb-0" id="cxcSub"></p>
                </div>
                <div class="px-4">
                    <div class="cxc-meta" id="cxcMeta"></div>
                    <div class="cxc-list" id="cxcList"></div>
                    <div class="cxc-total d-flex justify-content-between align-items-center">
                        <span class="text-muted">Total amount</span><span class="fw-bold" id="cxcTotal"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-3 pb-4 px-4 d-flex gap-2">
                <button type="button" class="btn btn-light border flex-fill" data-bs-dismiss="modal" id="cxcNo">Cancel</button>
                <button type="button" class="btn flex-fill fw-semibold" id="cxcYes">Yes, approve</button>
            </div>
        </div>
    </div>
</div>
<style>
    .cx-confirm .modal-content { border:0; border-radius:18px; box-shadow:0 24px 60px rgba(16,24,40,.25); overflow:hidden; }
    .cx-confirm .cxc-ic { width:60px; height:60px; border-radius:50%; display:inline-grid; place-items:center; font-size:1.8rem; }
    .cx-confirm.is-approve .cxc-ic { background:#e7f6ec; color:#157347; }
    .cx-confirm.is-reject .cxc-ic { background:#fde8e8; color:#b42318; }
    .cx-confirm.is-approve #cxcYes { background:#198754; border-color:#198754; color:#fff; }
    .cx-confirm.is-reject #cxcYes { background:#dc3545; border-color:#dc3545; color:#fff; }
    .cx-confirm .cxc-meta { display:flex; flex-wrap:wrap; gap:6px; justify-content:center; margin-bottom:12px; }
    .cx-confirm .cxc-meta span { background:#f3f5f9; border-radius:999px; padding:3px 11px; font-size:.76rem; color:#475467; }
    .cx-confirm .cxc-meta b { color:#101828; font-weight:600; }
    .cx-confirm .cxc-list { border:1px solid #e9edf3; border-radius:12px; max-height:240px; overflow:auto; }
    .cx-confirm .cxc-row { display:flex; align-items:center; gap:10px; padding:9px 12px; border-bottom:1px solid #f0f2f6; font-size:.85rem; }
    .cx-confirm .cxc-row:last-child { border-bottom:0; }
    .cx-confirm .cxc-loan { font-weight:700; font-variant-numeric:tabular-nums; }
    .cx-confirm .cxc-cust { color:#6b7686; flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .cx-confirm .cxc-amt { font-weight:600; font-variant-numeric:tabular-nums; }
    .cx-confirm .cxc-total { padding:12px 4px 0; font-size:.9rem; }
</style>
<script>
    (function () {
        const el = document.getElementById('cxConfirm');
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const inr = n => '₹' + Number(n || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});

        window.cxConfirm = function (o) {
            const approve = o.action === 'approve', n = o.items.length;
            const total = o.items.reduce((t, i) => t + (parseFloat(String(i.amount).replace(/,/g, '')) || 0), 0);
            el.classList.toggle('is-approve', approve);
            el.classList.toggle('is-reject', !approve);
            el.querySelector('#cxcIcon').innerHTML = '<i class="bi ' + (approve ? 'bi-patch-check-fill' : 'bi-x-octagon-fill') + '"></i>';
            el.querySelector('#cxcTitle').textContent = 'Are you sure you want to ' + (approve ? 'approve' : 'reject') + (n === 1 ? ' this receipt?' : ' these ' + n + ' receipts?');
            el.querySelector('#cxcSub').textContent = approve
                ? 'Approved receipts count towards the loan balance and cannot be changed afterwards.'
                : 'Rejected receipts do not count towards the loan balance.';
            const meta = [];
            if (approve && o.approver) meta.push('Approved by <b>' + esc(o.approver) + '</b>');
            if (approve && o.caseStatus) meta.push('Case status <b>' + esc(o.caseStatus) + '</b>');
            if (!approve && o.reason) meta.push('Reason <b>' + esc(o.reason) + '</b>');
            el.querySelector('#cxcMeta').innerHTML = meta.map(m => '<span>' + m + '</span>').join('');
            el.querySelector('#cxcList').innerHTML = o.items.map(i =>
                '<div class="cxc-row"><i class="bi bi-file-earmark-text text-muted"></i><span class="cxc-loan">' + esc(i.loan || '-') + '</span>'
                + '<span class="cxc-cust">' + esc(i.customer || '') + '</span><span class="cxc-amt">' + inr(i.amount) + '</span></div>').join('');
            el.querySelector('#cxcTotal').textContent = inr(total);
            el.querySelector('#cxcYes').textContent = 'Yes, ' + (approve ? 'approve' : 'reject') + (n > 1 ? ' ' + n : '');

            return new Promise(resolve => {
                const modal = bootstrap.Modal.getOrCreateInstance(el);
                let ok = false;
                const yes = el.querySelector('#cxcYes');
                const onYes = () => { ok = true; modal.hide(); };
                const onHidden = () => { yes.removeEventListener('click', onYes); el.removeEventListener('hidden.bs.modal', onHidden); resolve(ok); };
                yes.addEventListener('click', onYes);
                el.addEventListener('hidden.bs.modal', onHidden);
                modal.show();
            });
        };

        /**
         * Wire an approval screen: checkboxes (.row-check), select-all (#checkAll), count chips, bulk buttons ([data-act])
         * and the per-row approve buttons (button[form^="one"]).
         */
        window.cxApprovalScreen = function () {
            const form = document.getElementById('bulkForm');
            const all = document.getElementById('checkAll');
            const checks = () => [...document.querySelectorAll('.row-check')];
            const picked = () => checks().filter(c => c.checked);
            const item = c => ({loan: c.dataset.loan, customer: c.dataset.customer, amount: c.dataset.amount});
            const ctx = () => {
                const sel = document.getElementById('apprCaseStatus');
                return {approver: (document.getElementById('apprName') || {}).value, caseStatus: sel && sel.value ? sel.options[sel.selectedIndex].text : ''};
            };
            const upd = () => {
                const n = picked().length;
                document.querySelectorAll('[data-count]').forEach(e => e.textContent = n);
                document.querySelectorAll('[data-act]').forEach(b => b.disabled = n === 0);
                document.getElementById('selChip')?.classList.toggle('on', n > 0);
                if (all) all.checked = n > 0 && n === checks().length;
            };
            all?.addEventListener('change', () => { checks().forEach(c => c.checked = all.checked); upd(); });
            checks().forEach(c => c.addEventListener('change', upd));
            upd();

            document.querySelectorAll('[data-act]').forEach(btn => btn.addEventListener('click', async () => {
                const act = btn.dataset.act, items = picked().map(item);
                if (!items.length) return;
                const remarks = document.getElementById('bulkRemarks');
                if (act === 'reject' && !remarks.value.trim()) {
                    remarks.classList.add('is-invalid'); remarks.focus();
                    remarks.addEventListener('input', () => remarks.classList.remove('is-invalid'), {once: true});
                    return;
                }
                if (await cxConfirm(Object.assign({action: act, items, reason: remarks.value.trim()}, ctx()))) {
                    document.getElementById('bulkAction').value = act;
                    form.submit();
                }
            }));

            // one-click approve on a row: ask first, showing that loan number
            document.querySelectorAll('button[form^="one"]').forEach(btn => btn.addEventListener('click', async e => {
                e.preventDefault();
                const f = document.getElementById(btn.getAttribute('form'));
                if (!f) return;
                const ok = await cxConfirm(Object.assign({action: 'approve', items: [{loan: btn.dataset.loan, customer: btn.dataset.customer, amount: btn.dataset.amount}]}, ctx()));
                if (ok) f.submit();
            }));
        };
    })();
</script>
