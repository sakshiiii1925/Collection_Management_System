<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Collection Pro</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            min-height: 100vh;
<<<<<<< HEAD
            background: radial-gradient(circle at 15% 10%, #17644F 0, #0C3B30 50%, #061F19 100%);
=======
            background: #F5F7FA;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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
<<<<<<< HEAD
            border: 1px solid #E6E0D2;
            border-top: 4px solid #B8923A;
            border-radius: 18px;
            padding: 38px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.35);
=======
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            padding: 38px;
            box-shadow: 0 12px 40px rgba(25, 54, 92, 0.08);
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
        }

        .brand-icon {
            width: 58px;
            height: 58px;
<<<<<<< HEAD
            background: linear-gradient(135deg, #D4B05A, #9A7A2C);
            color: #082A22;
=======
            background: #19365C;
            color: white;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            font-weight: 800;
            margin: 0 auto 18px;
        }

        .brand-title {
<<<<<<< HEAD
            color: #0C3B30; font-family: Georgia, 'Times New Roman', serif;
=======
            color: #19365C;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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
<<<<<<< HEAD
            border-color: #B8923A;
            box-shadow: 0 0 0 3px rgba(184, 146, 58, 0.18);
=======
            border-color: #3266D5;
            box-shadow: 0 0 0 3px rgba(50, 102, 213, 0.10);
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
        }

        .btn-login {
            height: 47px;
<<<<<<< HEAD
            background: #17644F;
=======
            background: #19365C;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 9px;
        }

        .btn-login:hover {
<<<<<<< HEAD
            background: #0C3B30;
=======
            background: #3266D5;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
            color: white;
        }

        .footer-text {
            text-align: center;
<<<<<<< HEAD
            color: #C9B77E;
=======
            color: #718096;
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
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

                    <input type="password" name="password" class="form-control" placeholder="Enter your password"
                        autocomplete="current-password" required>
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
            © {{ date('Y') }} Collection Pro. All rights reserved.
        </div>

    </div>

</body>

</html>