<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Collection Pro</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
            background: radial-gradient(circle at 15% 10%, #17644F 0, #0C3B30 50%, #061F19 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: #fff;
            border: 1px solid #E6E0D2;
            border-top: 4px solid #B8923A;
            border-radius: 18px;
            padding: 38px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
        }

        .brand-icon {
            width: 58px;
            height: 58px;
            background: linear-gradient(135deg, #D4B05A, #9A7A2C);
            color: #082A22;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            font-weight: 800;
            margin: 0 auto 18px;
        }

        .brand-title {
            color: #0C3B30; font-family: Georgia, 'Times New Roman', serif;
            font-weight: 800;
            text-align: center;
            font-size: 25px;
        }

        .brand-subtitle {
            color: #718096;
            text-align: center;
            font-size: 13px;
            margin-bottom: 30px;
        }

        .form-label {
            font-size: 13px;
            font-weight: 600;
            color: #202B3C;
        }

        .form-control {
            height: 46px;
            border: 1px solid #E2E8F0;
            border-radius: 9px;
        }

        .form-control:focus {
            border-color: #B8923A;
            box-shadow: 0 0 0 3px rgba(184, 146, 58, 0.18);
        }

        .password-wrap { position: relative; }
        .password-wrap .form-control { padding-right: 46px; }
        .toggle-password {
            position: absolute; top: 0; right: 0; height: 46px; width: 46px;
            border: none; background: transparent; color: #7A8279; font-size: 18px; cursor: pointer;
        }
        .toggle-password:hover { color: #17644F; }

        .btn-login {
            height: 47px;
            background: #17644F;
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 9px;
        }

        .btn-login:hover {
            background: #0C3B30;
            color: white;
        }

        .footer-text {
            text-align: center;
            color: #C9B77E;
            font-size: 12px;
            margin-top: 24px;
        }
    </style>
</head>

<body>

    <div class="login-wrapper">

        <div class="login-card">

            <div class="brand-icon">C</div>

            <h1 class="brand-title">Collection Pro</h1>

            <p class="brand-subtitle">
                Collection Agency Management System
            </p>

            @if ($errors->any())
                <div class="alert alert-danger small">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            @if (session('status'))
                <div class="alert alert-success small">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Email / Mobile Number</label>

                    <input type="text" name="email" class="form-control" value="{{ old('email') }}"
                        placeholder="Enter email or 10-digit mobile number" autocomplete="username" inputmode="text"
                        required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>

                    <div class="password-wrap">
                        <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password"
                            autocomplete="current-password" required>
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Show password" tabindex="-1">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="d-flex align-items-center gap-2 small text-muted">
                        <input type="checkbox" name="remember" value="1">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    Sign In
                </button>
            </form>

        </div>

        <div class="footer-text">
            © {{ date('Y') }} OKISPL. All rights reserved.
        
        </div>

    </div>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            var input = document.getElementById('password');
            var icon = document.getElementById('toggleIcon');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    </script>
</body>

</html>