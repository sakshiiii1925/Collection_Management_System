{{-- Download (Excel / CSV, and PDF when 'pdf' => true) of every row matching the current filters. Usage: @include('partials.download-button', ['url' => route('x.index'), 'label' => 'Download']) --}}
@php $dl = fn ($f) => $url . '?' . http_build_query(array_merge(request()->except(['page', 'download']), ['download' => $f])); @endphp
<div class="dropdown d-inline-block">
    <button type="button" class="btn btn-success {{ $size ?? '' }} dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-download me-1"></i> {{ $label ?? 'Download' }}
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="{{ $dl('xlsx') }}">Excel (.xlsx)</a></li>
        <li><a class="dropdown-item" href="{{ $dl('csv') }}">CSV (.csv)</a></li>
        @if($pdf ?? false)<li><a class="dropdown-item" href="{{ $dl('pdf') }}">PDF (.pdf)</a></li>@endif
    </ul>
</div>
