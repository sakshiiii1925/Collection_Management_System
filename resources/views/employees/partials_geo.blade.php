{{-- Maharashtra district / taluka dropdowns.
     $kind = 'district' | 'taluka'; $name; $id; $selected; $target (taluka id, for district) --}}
@once
<script>
    window.GEO = @json(['talukas' => \App\Support\MaharashtraLocations::TALUKAS]);

    function geoOpt(v, sel) { var o = document.createElement('option'); o.value = v; o.textContent = v || 'Select Taluka'; if (sel) o.selected = true; return o; }

    function geoRefresh(dEl, preset) {
        var sel = document.getElementById(dEl.dataset.target);
        var txt = document.getElementById(dEl.dataset.target + '_text');
        if (!sel || !txt) return;
        var name = sel.dataset.name;
        var cur = (preset !== undefined && preset !== null) ? preset : (sel.disabled ? txt.value : sel.value);
        var list = window.GEO.talukas[dEl.value];

        if (dEl.value && !list) {            // district without a taluka list -> free text
            sel.classList.add('d-none'); sel.disabled = true; sel.removeAttribute('name');
            txt.classList.remove('d-none'); txt.disabled = false; txt.name = name; txt.value = cur || '';
            return;
        }
        txt.classList.add('d-none'); txt.disabled = true; txt.removeAttribute('name');
        sel.classList.remove('d-none'); sel.disabled = false; sel.name = name;
        sel.innerHTML = '';
        sel.appendChild(geoOpt('', false)).textContent = dEl.value ? 'Select Taluka' : 'Select District first';
        (list || []).forEach(function (t) { sel.appendChild(geoOpt(t, t === cur)); });
        if (cur && (list || []).indexOf(cur) === -1) sel.appendChild(geoOpt(cur, true));
    }

    function geoValue(id) {
        var sel = document.getElementById(id), txt = document.getElementById(id + '_text');
        return sel.disabled ? txt.value : sel.value;
    }

    function geoCopy(from, to) {
        var d = document.getElementById(to + '_district');
        d.value = document.getElementById(from + '_district').value;
        geoRefresh(d, geoValue(from + '_taluka'));
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.geo-district').forEach(function (d) {
            var sel = document.getElementById(d.dataset.target);
            geoRefresh(d, sel ? sel.dataset.current : '');
            d.addEventListener('change', function () { geoRefresh(d, ''); });
        });
    });
</script>
@endonce

@if($kind === 'district')
    <select name="{{ $name }}" id="{{ $id }}" class="form-select geo-district" data-target="{{ $target }}">
        <option value="">Select District</option>
        @foreach(\App\Support\MaharashtraLocations::DISTRICTS as $d)
            <option value="{{ $d }}" {{ (string) $selected === $d ? 'selected' : '' }}>{{ $d }}</option>
        @endforeach
        @if(filled($selected) && !in_array($selected, \App\Support\MaharashtraLocations::DISTRICTS, true))
            <option value="{{ $selected }}" selected>{{ $selected }}</option>
        @endif
    </select>
@else
    <select id="{{ $id }}" class="form-select" data-name="{{ $name }}" data-current="{{ $selected }}" name="{{ $name }}">
        <option value="">Select Taluka</option>
    </select>
    <input type="text" id="{{ $id }}_text" class="form-control d-none" disabled placeholder="Enter Taluka" value="{{ $selected }}">
@endif
