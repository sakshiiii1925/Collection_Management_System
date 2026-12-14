{{-- One-click approve buttons live outside the bulk form, so copy the "Approved by" / "Case status" values into them on click --}}
<script>
    document.querySelectorAll('button[form^="one"]').forEach(btn => btn.addEventListener('click', () => {
        const f = document.getElementById(btn.getAttribute('form'));
        if (!f) return;
        f.querySelector('[name=approved_by_name]').value = document.getElementById('apprName').value;
        f.querySelector('[name=case_status]').value = document.getElementById('apprCaseStatus').value;
    }));
</script>
