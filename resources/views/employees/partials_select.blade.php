{{-- Reusable dropdown. Vars: $name, $options, $selected, $placeholder. Keeps legacy values not in the list. --}}
<select name="{{ $name }}" class="form-select">
    <option value="">{{ $placeholder ?? 'Select' }}</option>
    @foreach($options as $opt)
        <option value="{{ $opt }}" {{ (string) $selected === (string) $opt ? 'selected' : '' }}>{{ $opt }}</option>
    @endforeach
    @if(filled($selected) && !in_array($selected, $options, true))
        <option value="{{ $selected }}" selected>{{ $selected }}</option>
    @endif
</select>