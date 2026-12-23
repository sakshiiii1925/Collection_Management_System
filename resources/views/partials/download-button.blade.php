{{-- Download (Excel / CSV / PDF) of every row matching the current filters. --}}
@php
    $dl = fn ($f) => $url . '?' . http_build_query(
        array_merge(
            request()->except(['page', 'download']),
            ['download' => $f]
        )
    );
@endphp

<div class="dropdown d-inline-block">
    <button type="button"
            class="btn btn-success {{ $size ?? '' }} dropdown-toggle"
            data-bs-toggle="dropdown"
            aria-expanded="false">
        <i class="bi bi-download me-1"></i>
        {{ $label ?? 'Download' }}
    </button>

    <ul class="dropdown-menu dropdown-menu-end">
        <li>
            <a class="dropdown-item" href="{{ $dl('xlsx') }}">
                <i class="bi bi-file-earmark-excel me-2 text-success"></i>
                Excel (.xlsx)
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="{{ $dl('csv') }}">
                <i class="bi bi-filetype-csv me-2 text-primary"></i>
                CSV (.csv)
            </a>
        </li>
        <li>
            <a class="dropdown-item" href="{{ $dl('pdf') }}">
                <i class="bi bi-file-earmark-pdf me-2 text-danger"></i>
                PDF (.pdf)
            </a>
        </li>
    </ul>
</div>
