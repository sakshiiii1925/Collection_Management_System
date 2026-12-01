{{-- Multi-product picker. Vars: $selected (array|string|null). Posts product[]. Keeps legacy values not in the list. --}}
@php
    $sel = is_array($selected ?? null) ? $selected : array_filter(array_map('trim', explode(',', (string) ($selected ?? ''))), 'strlen');
    $opts = array_values(array_unique(array_merge(\App\Models\EmployeeOfficeDetail::PRODUCTS, $sel)));
@endphp
<div class="border rounded p-2 bg-white" style="max-height:170px;overflow:auto">
    <div class="row g-1">
        @foreach($opts as $opt)
            <div class="col-6 col-md-4">
                <label class="form-check d-flex align-items-center gap-2 mb-0 small">
                    <input type="checkbox" class="form-check-input mt-0" name="product[]" value="{{ $opt }}" @checked(in_array($opt, $sel, true))>
                    <span>{{ $opt }}</span>
                </label>
            </div>
        @endforeach
    </div>
</div>
<small class="text-muted">Tick every product this FOS handles.</small>
