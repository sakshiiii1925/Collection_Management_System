@extends('layouts.app')
@section('title', 'FOS Mapping')
@section('page-heading', 'Employee Master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">FOS Mapping</h4>
            <p class="text-muted mb-0">Employee Master &rsaquo; assign each FOS a finance, manager, team leader, product manager and telecaller</p>
        </div>
        @can('employees.edit')<span class="d-inline-flex gap-2"><a href="{{ route('fos-mapping.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create Mapping</a><button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#uploadMapping"><i class="bi bi-upload me-1"></i>Upload Mapping</button></span>@endcan
    </div>

    @include('partials.flash')

    @if(session('upload_warnings'))
        <div class="alert alert-info">
            <strong>Please check</strong> (saved, but rows of the same FOS did not agree):
            <ul class="mb-0 mt-1" style="max-height:220px;overflow:auto">@foreach(session('upload_warnings') as $warning)<li>{{ $warning }}</li>@endforeach</ul>
        </div>
    @endif
    @if(session('upload_problems'))
        <div class="alert alert-warning">
            <strong>Skipped rows</strong> (correct them and upload again):
            <ul class="mb-0 mt-1" style="max-height:220px;overflow:auto">@foreach(session('upload_problems') as $problem)<li>{{ $problem }}</li>@endforeach</ul>
        </div>
    @endif

    @can('employees.edit')
    <div class="modal fade" id="uploadMapping" tabindex="-1" aria-labelledby="uploadMappingTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('fos-mapping.upload') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="uploadMappingTitle">Upload Mapping</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">File columns: <strong>Emp Id FOS Name, Product, Emp Id Team Leader Name, Emp Id Product Manager Name, Emp Id Manager Name, Emp Id Tele Caller Name, Finance Name</strong>. Write each person as the employee ID with the name (<em>1057 NAME</em>) or just the ID. One row per FOS and product. Blank cells keep the current value. Every person must be in Employee Master.</p>
                    <p class="small"><a href="{{ route('fos-mapping.index', ['download' => 'xlsx', 'layout' => 'upload']) }}"><i class="bi bi-download me-1"></i>Download all FOS in this format (Excel)</a></p>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.csv" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
    @endcan
<style>
    #fosMappingTable th {
        white-space: nowrap;
    }

    .excel-filter-menu {
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 1055;
        width: 250px;
        padding: 12px;
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        color: #333;
        font-weight: normal;
        white-space: normal;
    }

    .excel-filter-menu .filter-options {
        max-height: 180px;
        overflow-y: auto;
    }

    .excel-filter-menu .form-check {
        font-size: 13px;
        text-align: left;
    }

    .excel-filter-btn:hover,
    .excel-filter-btn.active {
        color: #198754 !important;
    }
    .filter-option-item {
    padding: 7px 9px;
    font-size: 13px;
    cursor: pointer;
    border-radius: 4px;
}

.filter-option-item:hover {
    background-color: #f1f3f5;
}

.filter-option-item.selected {
    background-color: #e8f3ec;
    color: #198754;
    font-weight: 600;
}
.filter-option-item {
    padding: 7px 9px;
    font-size: 13px;
    cursor: pointer;
    border-radius: 4px;
}

.filter-option-item:hover {
    background-color: #f1f3f5;
}

.filter-option-item.selected {
    background-color: #e8f3ec;
    color: #198754;
    font-weight: 600;
}
</style>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0" id="fosMappingTable">
            <thead>
                <tr>
                    @foreach(['FOS', 'Branch', 'Finance', 'Product', 'Manager', 'Team Leader', 'Product Manager', 'Telecaller (TCO)'] as $index => $heading)
                        <th class="position-relative">
                            <div class="d-flex align-items-center justify-content-between gap-2">
                                <span>{{ $heading }}</span>

                                <button type="button"
                                        class="btn btn-sm p-0 border-0 text-secondary excel-filter-btn"
                                        data-column="{{ $index }}"
                                        title="Filter {{ $heading }}">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>

                            <div class="excel-filter-menu shadow"
                                 data-menu="{{ $index }}"
                                 style="display:none;">

                                <input type="text"
                                       class="form-control form-control-sm mb-2 filter-search"
                                       placeholder="Search...">

                                <div class="border-bottom pb-2 mb-2">
    <button type="button"
            class="btn btn-sm btn-link p-0 text-decoration-none select-all-filter">
        Select All
    </button>
</div>

                                <div class="filter-options"></div>

                                <div class="d-flex justify-content-between gap-2 mt-3">
                                    <button type="button"
                                            class="btn btn-sm btn-light border clear-filter">
                                        Clear
                                    </button>
                                </div>
                            </div>
                        </th>
                    @endforeach
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @foreach($fos as $row)
                    @php
                        $e = $row['e'];
                        $pr = $row['product'];
                        $o = $e->officeDetails;
                    @endphp

                    <tr>
                        <td>
                            <a href="{{ route('employees.show', $e) }}"
                               class="text-decoration-none fw-semibold">
                                {{ $e->name_as_per_aadhaar }}
                            </a>
                            <br>
                            <small class="text-muted">{{ $e->employee_id }}</small>
                        </td>

                        <td>
                            {{ $o?->branch_name ?: '-' }}
                            <br>
                            <small class="text-muted">{{ $o?->area_name }}</small>
                        </td>

                        <td>{{ $e->mappingFor($pr, 'finance_name') ?: '—' }}</td>

                        <td>
                            @if($pr)
                                <span class="badge bg-light text-dark border">{{ $pr }}</span>
                            @else
                                -
                            @endif
                        </td>

                        <td>{{ $e->mappingFor($pr, 'manager_name') ?: '—' }}</td>
                        <td>{{ $e->mappingFor($pr, 'team_leader_name') ?: '—' }}</td>
                        <td>{{ $e->mappingFor($pr, 'product_manager_name') ?: '—' }}</td>
                        <td>{{ $e->mappingFor($pr, 'telecaller_name') ?: '—' }}</td>

                        <td class="text-end">
                            @can('employees.edit')
                                <a href="{{ route('fos-mapping.edit', $e) }}"
                                   class="btn btn-sm btn-primary"
                                   title="Edit mapping">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </a>
                            @endcan
                        </td>
                    </tr>
                @endforeach

                @if($fos->isEmpty())
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            No employee is mapped yet. Use Create Mapping to add one.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if($fos->hasPages())
        <div class="card-footer bg-white">
            {{ $fos->links() }}
        </div>
    @endif
</div>
              
    

<script>
document.addEventListener('DOMContentLoaded', function () {
    const table = document.getElementById('fosMappingTable');

    if (!table) return;

    const headers = table.querySelectorAll('.excel-filter-btn');

    const rows = Array.from(table.querySelectorAll('tbody tr'))
        .filter(row => row.cells.length === 9);

    const activeFilters = {};

    headers.forEach(button => {
        const column = Number(button.dataset.column);
        const menu = table.querySelector(`[data-menu="${column}"]`);

        const optionsBox = menu.querySelector('.filter-options');
        const search = menu.querySelector('.filter-search');
        const selectAll = menu.querySelector('.select-all-filter');

        const values = [...new Set(rows.map(row =>
            row.cells[column].innerText.replace(/\s+/g, ' ').trim()
        ).filter(value => value && value !== '-' && value !== '—'))]
            .sort((a, b) => a.localeCompare(b));

        let selected = new Set(values);

        function renderOptions(searchText = '') {
    optionsBox.innerHTML = '';

    const filtered = values.filter(value =>
        value.toLowerCase().includes(searchText.toLowerCase())
    );

    filtered.forEach(value => {
        const item = document.createElement('div');

        item.className = 'filter-option-item';
        item.textContent = value;

        if (selected.has(value)) {
            item.classList.add('selected');
        }

        item.addEventListener('click', function () {
    if (selected.has(value)) {
        selected.delete(value);
    } else {
        selected.add(value);
    }

    if (selected.size === values.length) {
        delete activeFilters[column];
    } else {
        activeFilters[column] = new Set(selected);
    }

    applyFilters();
    renderOptions(search.value);

    button.classList.toggle('active', !!activeFilters[column]);
});

        optionsBox.appendChild(item);
    });

    updateSelectAll();
}
      
       function updateSelectAll() {
    selectAll.classList.toggle(
        'fw-bold',
        selected.size === values.length
    );
}

selectAll.addEventListener('click', function () {
    const visibleValues = values.filter(value =>
        value.toLowerCase().includes(search.value.toLowerCase())
    );

    visibleValues.forEach(value => selected.add(value));

    if (selected.size === values.length) {
        delete activeFilters[column];
    } else {
        activeFilters[column] = new Set(selected);
    }

    applyFilters();
    renderOptions(search.value);

    button.classList.toggle('active', !!activeFilters[column]);
});

        search.addEventListener('input', function () {
            renderOptions(this.value);
        });

        menu.querySelector('.clear-filter').addEventListener('click', function () {
    selected = new Set(values);
    delete activeFilters[column];

    applyFilters();
    renderOptions(search.value);

    button.classList.remove('active');
});

        button.addEventListener('click', function (event) {
            event.stopPropagation();

            const isOpen = menu.style.display === 'block';

            table.querySelectorAll('.excel-filter-menu').forEach(item => {
                item.style.display = 'none';
            });

            if (!isOpen) {
                selected = activeFilters[column]
                    ? new Set(activeFilters[column])
                    : new Set(values);

                search.value = '';
                renderOptions();

                menu.style.display = 'block';
            }
        });

        menu.addEventListener('click', function (event) {
            event.stopPropagation();
        });

        renderOptions();
    });

    function applyFilters() {
        rows.forEach(row => {
            let visible = true;

            Object.entries(activeFilters).forEach(([column, selected]) => {
                const value = row.cells[Number(column)].innerText
                    .replace(/\s+/g, ' ').trim();

                if (!selected.has(value)) {
                    visible = false;
                }
            });

            row.style.display = visible ? '' : 'none';
        });
    }

    document.addEventListener('click', function () {
        table.querySelectorAll('.excel-filter-menu').forEach(menu => {
            menu.style.display = 'none';
        });
    });
});
</script>

@endsection
