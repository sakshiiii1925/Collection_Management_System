{{--
    "Download" dropdown: every format of the sheet.
    @param string $status   pending | verified | rejected | all
    @param array  $extra    extra query params (e.g. from / to)
    @param string $label    button text
--}}
@php
    $dlQuery = array_merge(request()->query(), $extra ?? [], ['status' => $status]);
    $formats = [
        'xlsx' => ['Excel workbook', '.xlsx', 'bi-file-earmark-excel', 'text-success'],
        'csv'  => ['CSV', '.csv', 'bi-filetype-csv', 'text-primary'],
        'tsv'  => ['Tab separated text', '.tsv', 'bi-file-earmark-text', 'text-secondary'],
        'json' => ['JSON data', '.json', 'bi-filetype-json', 'text-warning'],
    ];
@endphp
<div class="dropdown cx-dl">
    <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-download me-1"></i> {{ $label ?? 'Download' }}
    </button>
    <ul class="dropdown-menu dropdown-menu-end shadow">
        <li><h6 class="dropdown-header">Download as&hellip;</h6></li>
        @foreach($formats as $key => [$title, $ext, $icon, $tone])
            <li>
                <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('collections.sheet', $dlQuery + ['format' => $key]) }}">
                    <i class="bi {{ $icon }} fs-5 {{ $tone }}"></i>
                    <span class="flex-grow-1">{{ $title }}</span>
                    <span class="text-muted small">{{ $ext }}</span>
                </a>
            </li>
        @endforeach
        <li><hr class="dropdown-divider"></li>
        <li class="px-3 pb-1 small text-muted" style="max-width:230px">Includes every receipt the filters match, not just this page.</li>
    </ul>
</div>
<style>
    .cx-dl .dropdown-menu { border:1px solid #e9edf3; border-radius:12px; padding:.5rem; min-width:270px; }
    .cx-dl .dropdown-item { border-radius:8px; padding:.5rem .65rem; }
    .cx-dl .dropdown-item:hover { background:#f1f5fd; }
    .cx-dl .dropdown-header { font-size:.7rem; text-transform:uppercase; letter-spacing:.06em; }
</style>
