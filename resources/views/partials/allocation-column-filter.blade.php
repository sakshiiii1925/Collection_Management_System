@php
    $filterName = $filter;
    $filterValue = request($filterName);
    $hasFilter = filled($filterValue);
    $clearUrl = route('allocations.list', request()->except([
        'page', 'dl', $filterName
    ]));
@endphp

<div class="dropdown d-inline-block allocation-column-filter">
    <button
        type="button"
        class="btn btn-sm p-0 border-0 bg-transparent text-dark"
        data-bs-toggle="dropdown"
        data-bs-auto-close="outside"
        aria-expanded="false"
        title="Filter {{ $label }}"
    >
        <i class="bi bi-funnel {{ $hasFilter ? 'text-primary' : 'text-secondary' }}"></i>
    </button>

    <div class="dropdown-menu p-3 shadow allocation-filter-menu">
        <form method="GET" action="{{ route('allocations.list') }}">
            @foreach(request()->except(['page', 'dl', $filterName]) as $key => $value)
                @if(is_scalar($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <label class="form-label small fw-semibold">
                Filter {{ $label }}
            </label>

            <input
                type="text"
                name="{{ $filterName }}"
                value="{{ $filterValue }}"
                class="form-control form-control-sm allocation-auto-filter"
                placeholder="Search {{ $label }}"
                autocomplete="off"
            >

            <div class="d-flex justify-content-between align-items-center mt-2">
                <small class="text-muted">Filters automatically</small>
                <a href="{{ $clearUrl }}" class="small text-decoration-none">
                    Clear Filter
                </a>
            </div>
        </form>
    </div>
</div>

<style>
    .allocation-column-filter {
        margin-left: 3px;
    }

    .allocation-column-filter .dropdown-menu {
        min-width: 230px;
    }

    .allocation-column-filter button:focus {
        box-shadow: none;
    }
</style>