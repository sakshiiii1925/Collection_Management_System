@extends('layouts.app')
@section('title', 'Change Password')
@section('page-heading', 'Change Password')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Change Password</h4>
        <p class="text-muted mb-0">Enter a new password (at least 6 characters) and confirm it.</p>
    </div>

    @if(session('status'))
        <div class="alert alert-success" style="max-width:520px">{{ session('status') }}</div>
    @endif

    <div class="card border-0 shadow-sm" style="max-width:520px">
        <div class="card-body">
            <form method="POST" action="{{ route('password.change.update') }}" class="row g-3">
                @csrf
                @method('PUT')
                <div class="col-12"><label class="form-label">New Password</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12"><label class="form-label">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
                <div class="col-12"><button class="btn btn-primary"><i class="bi bi-key me-1"></i> Change Password</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
