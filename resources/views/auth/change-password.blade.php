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
        <div class="alert alert-success" style="max-width:520px">
            {{ session('status') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm" style="max-width:520px">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('password.change.update') }}" class="row g-3">
                @csrf
                @method('PUT')

                <!-- New Password -->
                <div class="col-12">
                    <label class="form-label fw-semibold">New Password</label>

                    <div class="input-group password-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-lock"></i>
                        </span>

                        <input type="password"
                               name="password"
                               id="newPassword"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Enter new password"
                               autocomplete="new-password"
                               required>

                        <button class="btn btn-outline-secondary password-toggle"
                                type="button"
                                onclick="togglePassword('newPassword', 'newPasswordIcon')">
                            <i class="bi bi-eye" id="newPasswordIcon"></i>
                        </button>
                    </div>

                    @error('password')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <!-- Confirm New Password -->
                <div class="col-12">
                    <label class="form-label fw-semibold">Confirm New Password</label>

                    <div class="input-group password-group">
                        <span class="input-group-text bg-light">
                            <i class="bi bi-lock-fill"></i>
                        </span>

                        <input type="password"
                               name="password_confirmation"
                               id="confirmPassword"
                               class="form-control"
                               placeholder="Confirm new password"
                               autocomplete="new-password"
                               required>

                        <button class="btn btn-outline-secondary password-toggle"
                                type="button"
                                onclick="togglePassword('confirmPassword', 'confirmPasswordIcon')">
                            <i class="bi bi-eye" id="confirmPasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="col-12 pt-2">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="bi bi-key me-1"></i> Change Password
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<style>
    .password-group .input-group-text {
        border-right: 0;
        color: #64748b;
    }

    .password-group .form-control {
        border-left: 0;
        border-right: 0;
        box-shadow: none;
    }

    .password-group .form-control:focus {
        border-color: #dee2e6;
    }

    .password-toggle {
        border-left: 0;
        color: #64748b;
        background: #fff;
    }

    .password-toggle:hover {
        color: #172033;
        background: #f8fafc;
    }

    .password-toggle:focus {
        box-shadow: none;
    }

    .password-group:focus-within .input-group-text,
    .password-group:focus-within .password-toggle {
        border-color: #86b7fe;
    }
</style>

<script>
    function togglePassword(inputId, iconId) {
        const passwordInput = document.getElementById(inputId);
        const passwordIcon = document.getElementById(iconId);

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            passwordIcon.classList.remove('bi-eye');
            passwordIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            passwordIcon.classList.remove('bi-eye-slash');
            passwordIcon.classList.add('bi-eye');
        }
    }
</script>
@endsection
