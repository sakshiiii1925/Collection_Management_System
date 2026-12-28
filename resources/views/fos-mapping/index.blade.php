
@extends('layouts.app')

@section('title', 'FOS Mapping')
@section('page-heading', 'Employee Master')

@section('content')
<style>
    .column-filter {
        position: relative;
        display: inline-block;
    }

    .column-filter-btn {
        border: none;
        background: transparent;
        color: #ebddb0;
        padding: 2px 4px;
        cursor: pointer;
        font-weight: 600;
    }

    .column-filter-btn:hover,
    .column-filter-btn.active {
        color: #0d6efd;
    }

    .column-filter-menu {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        min-width: 220px;
        max-height: 260px;
        overflow-y: auto;
        background: white;
        border: 1px solid #dee2e6;
        border-radius: 6px;
        box-shadow: 0 4px 12px rgba(0,0,0,.15);
        padding: 10px;
        z-index: 1050;
        font-weight: normal;
    }

    .column-filter-menu.show {
        display: block;
    }
</style>

<div class="container-fluid">

    {{-- Page Heading --}}
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">FOS Mapping</h4>
            <p class="text-muted mb-0">
                Employee Master &rsaquo; assign each FOS a finance, manager, team leader, product manager and telecaller
            </p>
        </div>

        @can('employees.edit')
            <span class="d-inline-flex gap-2">
                <a href="{{ route('fos-mapping.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Create Mapping
                </a>

                <button type="button"
                        class="btn btn-success btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#uploadMapping">
                    <i class="bi bi-upload me-1"></i>Upload Mapping
                </button>
            </span>
        @endcan
    </div>

    @include('partials.flash')

    {{-- Upload Warnings --}}
    @if(session('upload_warnings'))
        <div class="alert alert-info">
            <strong>Please check</strong> (saved, but rows of the same FOS did not agree):
            <ul class="mb-0 mt-1" style="max-height:220px;overflow:auto">
                @foreach(session('upload_warnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Upload Problems --}}
    @if(session('upload_problems'))
        <div class="alert alert-warning">
            <strong>Skipped rows</strong> (correct them and upload again):
            <ul class="mb-0 mt-1" style="max-height:220px;overflow:auto">
                @foreach(session('upload_problems') as $problem)
                    <li>{{ $problem }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Upload Mapping Modal --}}
    @can('employees.edit')
        <div class="modal fade"
             id="uploadMapping"
             tabindex="-1"
             aria-labelledby="uploadMappingTitle"
             aria-hidden="true">

            <div class="modal-dialog">
                <form method="POST"
                      action="{{ route('fos-mapping.upload') }}"
                      enctype="multipart/form-data"
                      class="modal-content">

                    @csrf

                    <div class="modal-header">
                        <h6 class="modal-title fw-bold" id="uploadMappingTitle">
                            Upload Mapping
                        </h6>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        <p class="small text-muted">
                            File columns:
                            <strong>
                                Emp Id FOS Name, Product, Emp Id Team Leader Name,
                                Emp Id Product Manager Name, Emp Id Manager Name,
                                Emp Id Tele Caller Name, Finance Name
                            </strong>.

                            Write each person as the employee ID with the name
                            (<em>1057 NAME</em>) or just the ID.

                            One row per FOS and product. Blank cells keep the
                            current value. Every person must be in Employee Master.
                        </p>

                        <p class="small">
                            <a href="{{ route('fos-mapping.index', ['download' => 'xlsx', 'layout' => 'upload']) }}">
                                <i class="bi bi-download me-1"></i>
                                Download all FOS in this format (Excel)
                            </a>
                        </p>

                        <input type="file"
                               name="file"
                               class="form-control"
                               accept=".xlsx,.csv"
                               required>
                    </div>

                    <div class="modal-footer">
                        <button type="button"
                                class="btn btn-light border"
                                data-bs-dismiss="modal">
                            Cancel
                        </button>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-upload me-1"></i>Upload
                        </button>
                    </div>

                </form>
            </div>
        </div>
    @endcan

    {{-- Search and Download --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-2">

            <form method="GET"
                  action="{{ route('fos-mapping.index') }}"
                  class="d-flex flex-wrap gap-2 align-items-center">

                <div class="input-group" style="max-width:420px">
                    <span class="input-group-text bg-white">
                        <i class="bi bi-search"></i>
                    </span>

                    <input type="text"
                           name="search"
                           value="{{ request('search') }}"
                           class="form-control"
                           placeholder="Search FOS, ID, branch, finance, product, manager, TL, PM, TCO"
                           autocomplete="off">

                    <button class="btn btn-primary" type="submit">
                        Search
                    </button>
                </div>

                {{-- Preserve active column filters --}}
                @foreach([
                    'filter_fos',
                    'filter_branch',
                    'filter_finance',
                    'filter_product',
                    'filter_manager',
                    'filter_team_leader',
                    'filter_product_manager',
                    'filter_telecaller'
                ] as $filter)

                    <input type="hidden"
                           name="{{ $filter }}"
                           value="{{ request($filter) }}">

                @endforeach

                @if(request()->filled('search') || collect([
                    'filter_fos',
                    'filter_branch',
                    'filter_finance',
                    'filter_product',
                    'filter_manager',
                    'filter_team_leader',
                    'filter_product_manager',
                    'filter_telecaller'
                ])->contains(fn($filter) => request()->filled($filter)))

                    <a href="{{ route('fos-mapping.index') }}"
                       class="btn btn-light border">
                        Clear
                    </a>
                @endif

                <span class="ms-auto">
                    @include('partials.download-button', [
                        'url' => route('fos-mapping.index'),
                        'pdf' => true,
                        'size' => 'btn-sm'
                    ])
                </span>

            </form>
        </div>
    </div>

    {{-- FOS Mapping Table --}}
    <div class="card border-0 shadow-sm">

        <div class="table-responsive">
            <table class="table align-middle mb-0">

                <thead>
                    <tr>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'FOS',
                                'name' => 'filter_fos'
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Branch',
                                'name' => 'filter_branch',
                                'options' => $filterOptions['branch'] ?? []
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Finance',
                                'name' => 'filter_finance',
                              'options' => $filterOptions['finance'] ?? []
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Product',
                                'name' => 'filter_product',
                                'options' => $filterOptions['product']
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Manager',
                                'name' => 'filter_manager',
                                'options' => $filterOptions['manager']
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Team Leader',
                                'name' => 'filter_team_leader',
                                'options' => $filterOptions['team_leader']
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Product Manager',
                                'name' => 'filter_product_manager',
                                'options' => $filterOptions['product_manager']
                            ])
                        </th>

                        <th>
                            @include('partials.fos-column-filter', [
                                'label' => 'Telecaller (TCO)',
                                'name' => 'filter_telecaller',
                                'options' => $filterOptions['telecaller']
                            ])
                        </th>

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

                            {{-- FOS --}}
                            <td>
                                <a href="{{ route('employees.show', $e) }}"
                                   class="text-decoration-none fw-semibold">
                                    {{ $e->name_as_per_aadhaar }}
                                </a>

                                <br>

                                <small class="text-muted">
                                    {{ $e->employee_id }}
                                </small>
                            </td>

                            {{-- Branch --}}
                            <td>
                                {{ $o?->branch_name ?: '-' }}

                                <br>

                                <small class="text-muted">
                                    {{ $o?->area_name }}
                                </small>
                            </td>

                            {{-- Finance --}}
                            <td>
                                {{ $e->mappingFor($pr, 'finance_name') ?: '—' }}
                            </td>

                            {{-- Product --}}
                            <td>
                                @if($pr)
                                    <span class="badge bg-light text-dark border">
                                        {{ $pr }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>

                            {{-- Manager --}}
                            <td>
                                {{ $e->mappingFor($pr, 'manager_name') ?: '—' }}
                            </td>

                            {{-- Team Leader --}}
                            <td>
                                {{ $e->mappingFor($pr, 'team_leader_name') ?: '—' }}
                            </td>

                            {{-- Product Manager --}}
                            <td>
                                {{ $e->mappingFor($pr, 'product_manager_name') ?: '—' }}
                            </td>

                            {{-- Telecaller --}}
                            <td>
                                {{ $e->mappingFor($pr, 'telecaller_name') ?: '—' }}
                            </td>

                            {{-- Actions --}}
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

                    {{-- Empty State --}}
                    @if($fos->isEmpty())
                        <tr>
                            <td colspan="9"
                                class="text-center text-muted py-5">

                                {{ request()->filled('search')
                                    ? 'No mapping matches your search.'
                                    : 'No employee is mapped yet. Use Create Mapping to add one.' }}

                            </td>
                        </tr>
                    @endif

                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @if($fos->hasPages())
            <div class="card-footer bg-white">
                {{ $fos->links() }}
            </div>
        @endif

    </div>

</div>

<script>
    function toggleColumnFilter(button) {
        const menu = button.nextElementSibling;
        const isOpen = menu.classList.contains('show');

        document.querySelectorAll('.column-filter-menu').forEach(item => {
            item.classList.remove('show');
        });

        if (!isOpen) {
            menu.classList.add('show');
        }
    }

    document.addEventListener('click', function(event) {
        if (!event.target.closest('.column-filter')) {
            document.querySelectorAll('.column-filter-menu').forEach(item => {
                item.classList.remove('show');
            });
        }
    });
</script>

@endsection
