@extends('layouts.app')

@section('title', 'Branches')
@section('page-heading', 'Agency & Branch')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">Branches</h4>
            <p class="text-muted mb-0">Manage agency branches</p>
        </div>
        <div class="d-flex gap-2">
            @include('partials.download-button', ['url' => route('branches.index')])
            @can('branches.create')
                <a href="{{ route('branches.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> Add Branch
                </a>
            @endcan
        </div>
    </div>

    @include('partials.agency-tabs')
    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('branches.index') }}" class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control"
                        placeholder="Search by name, code or city">
                </div>
                <div class="col-md-3">
                    <select name="agency_id" class="form-select">
                        <option value="">All agencies</option>
                        @foreach($agencies as $agency)
                            <option value="{{ $agency->id }}" @selected((string) request('agency_id') === (string) $agency->id)>{{ $agency->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('branches.index') }}" class="btn btn-light border">Reset</a>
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
                        <th>Branch</th>
                        <th>Agency</th>
                        <th>Branch Manager</th>
                        <th>City</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($branches as $branch)
                        <tr>
                            <td class="fw-semibold">{{ $branch->code }}</td>
                            <td>{{ $branch->name }}</td>
                            <td>{{ $branch->agency?->name ?: '-' }}</td>
                            <td>{{ $branch->manager?->name_as_per_aadhaar ?: '-' }}</td>
                            <td>{{ $branch->city ?: '-' }}</td>
                            <td>
                                <span class="badge {{ $branch->status === 'active' ? 'bg-success' : 'bg-secondary' }}">
                                    {{ ucfirst($branch->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                @can('branches.edit')
                                    <a href="{{ route('branches.edit', $branch) }}" class="btn btn-sm btn-light border" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                @endcan
                                @can('branches.delete')
                                    <form action="{{ route('branches.destroy', $branch) }}" method="POST" class="d-inline"
                                        onsubmit="return confirm('Delete this branch?')">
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
                            <td colspan="7" class="text-center text-muted py-5">No branches found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($branches->hasPages())
            <div class="card-footer bg-white">{{ $branches->links() }}</div>
        @endif
    </div>
</div>
@endsection
