
@php
    $currentFilters = request()->except([
        $name, 'page', 'download'
    ]);
@endphp

<div class="dropdown employee-filter-dropdown d-inline-block">

    <button type="button"
        class="btn p-0 border-0 bg-transparent text-reset fw-semibold"
        data-bs-toggle="dropdown"
        data-bs-auto-close="outside"
        aria-expanded="false">

        {{ $label }}
        <i class="bi bi-funnel ms-1 text-secondary"></i>

    </button>

    <div class="dropdown-menu p-3 shadow"
         style="min-width: 230px;">

        <form method="GET"
              action="{{ route('employees.index') }}"
              class="employee-auto-filter-form">

            @foreach($currentFilters as $key => $value)
                @if(is_array($value))
                    @foreach($value as $item)
                        <input type="hidden"
                            name="{{ $key }}[]"
                            value="{{ $item }}">
                    @endforeach
                @else
                    <input type="hidden"
                        name="{{ $key }}"
                        value="{{ $value }}">
                @endif
            @endforeach

            <label class="form-label fw-semibold small">
                Filter {{ $label }}
            </label>

            @if(isset($options))
                <select name="{{ $name }}"
                        class="form-select form-select-sm employee-filter-input">

                    <option value="">All</option>

                    @foreach($options as $value => $optionLabel)
                        <option value="{{ $value }}"
                            {{ request($name) == $value ? 'selected' : '' }}>
                            {{ $optionLabel }}
                        </option>
                    @endforeach

                </select>
            @else
                <input type="{{ $type ?? 'text' }}"
                    name="{{ $name }}"
                    class="form-control form-control-sm employee-filter-input"
                    value="{{ request($name) }}"
                    placeholder="Enter {{ $label }}">
            @endif

            <div class="small text-muted mt-2">
                Filter applies automatically.
            </div>

            <a href="{{ route('employees.index', $currentFilters) }}"
               class="btn btn-light border btn-sm w-100 mt-2">
                Clear Filter
            </a>

        </form>
    </div>
</div>
