@extends('layouts.app')

@section('title', 'Agencies')
@section('page-heading', 'Agency & Branch')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Agencies</h4>
            <p class="text-muted mb-0">Manage collection agencies</p>
        </div>
        <div class="d-flex gap-2">
            @include('partials.download-button', ['url' => route('agencies.index')])
            @can('agencies.create')
                <a href="{{ route('agencies.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Add Agency
                </a>
            @endcan
        </div>
    </div>

    @include('partials.agency-tabs')
    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('agencies.index') }}" class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                        placeholder="Search by name, code, owner or city">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('agencies.index') }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Agency</th>
                        <th>Owner</th>
                        <th>Mobile</th>
                        <th>City</th>
                        <th class="text-center">Branches</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($agencies as $agency)
                        <tr>
                            <td class="fw-semibold">{{ $agency->code }}</td>
                            <td>{{ $agency->name }}</td>
                            <td>{{ $agency->owner_name ?: '-' }}</td>
                            <td>{{ $agency->mobile ?: '-' }}</td>
                            <td>{{ $agency->city ?: '-' }}</td>
                            <td class="text-center">{{ $agency->branches_count }}</td>
                            <td>
                                <span class="badge {{ $agency->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ ucfirst($agency->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                @can('agencies.edit')
                                    <a href="{{ route('agencies.edit', $agency) }}" class="btn btn-sm btn-light border" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                                @can('agencies.delete')
                                    <form action="{{ route('agencies.destroy', $agency) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Delete this agency?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">No agencies found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($agencies->hasPages())
            <div class="card-footer bg-white">{{ $agencies->links() }}</div>
        @endif
    </div>
</div>
@endsection
