<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CAMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            position: relative;
            overflow-x: hidden;
            background-color: #061F19;
            display: flex;
            align-items: center;
        }

        .bg-stage {
            position: fixed;
            inset: 0;
            z-index: -2;
            background: url("{{ asset('images/cams_bg.png') }}") right center / cover no-repeat;
            animation: slowPan 24s ease-in-out infinite alternate;
        }

        @keyframes slowPan {
            0% { transform: scale(1) translateX(0); }
            100% { transform: scale(1.06) translateX(-1.5%); }
        }

        /* Darkens the left side for the card while keeping the CAMS wall clearer on the right */
        .bg-scrim {
            position: fixed;
            inset: 0;
            z-index: -1;
            background: linear-gradient(
                90deg,
                rgba(6, 31, 25, 0.86) 0%,
                rgba(12, 59, 48, 0.62) 48%,
                rgba(6, 31, 25, 0.22) 100%
            );
        }

        .page-shell {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 32px 24px;
            display: grid;
            grid-template-columns: minmax(0, 440px) 1fr;
            gap: 40px;
            align-items: center;
        }

        .login-wrapper {
            width: 100%;
            max-width: 440px;
            animation: cardIn 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        @keyframes cardIn {
            from {
                opacity: 0;
                transform: translateX(-24px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .login-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            border: 1px solid #E6E0D2;
            border-top: 4px solid #B8923A;
            border-radius: 18px;
            padding: 34px 34px 28px;
            box-shadow: 0 28px 65px rgba(0, 0, 0, 0.45);
        }

        .brand-logo {
    width: 78px;
    height: 78px;
    margin: 0 auto 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: gentleFloat 4s ease-in-out infinite;
}

.brand-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: drop-shadow(0 6px 12px rgba(12, 59, 48, 0.18));
}

        @keyframes gentleFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-4px); }
        }

        .brand-title {
            color: #0C3B30;
            font-family: Georgia, 'Times New Roman', serif;
            font-weight: 800;
            text-align: center;
            font-size: 25px;
            margin-bottom: 2px;
        }

        .brand-subtitle {
            color: #64748B;
            text-align: center;
            font-size: 13px;
            margin-bottom: 24px;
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
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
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
        /* Leading icon inside inputs */
        .input-icon-wrap { position: relative; }
        .input-icon-wrap .form-control { padding-left: 44px; }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 17px;
            color: #7A8279;
            pointer-events: none;
            transition: color 0.2s ease;
        }
        .input-icon-wrap:focus-within .input-icon { color: #17644F; }

        /* Small pop when the icon changes */
        .icon-pop { animation: iconPop 0.25s ease; }
        @keyframes iconPop {
            0%   { transform: translateY(-50%) scale(0.6); opacity: 0.4; }
            100% { transform: translateY(-50%) scale(1);   opacity: 1; }
        }
        .btn-login {
            height: 47px;
            background: #17644F;
            border: none;
            color: white;
            font-weight: 600;
            border-radius: 9px;
            position: relative;
            overflow: hidden;
            transition: background 0.2s ease, transform 0.2s ease;
        }

        .btn-login:hover {
            background: #0C3B30;
            color: white;
            transform: translateY(-1px);
        }

        .footer-text {
            text-align: center;
            color: #FFFFFF;
            font-size: 12px;
            margin-top: 18px;
        }
                .footer-text a {
            color: inherit;
            font-weight: 600;
            text-decoration: none;
            border-bottom: 1px dotted currentColor;
            transition: color 0.2s ease, border-color 0.2s ease;
        }

        .footer-text a:hover {
            color: #D4B05A;
            border-bottom-style: solid;
        }

        .help-link-row {
            display: flex; justify-content: center; margin-top: 16px;
        }
        .help-link {
            background: none; border: none; padding: 0; color: #17644F; font-size: 13px;
            font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
        }
        .help-link:hover { color: #0C3B30; text-decoration: underline; }

        .help-modal .modal-content { border-radius: 16px; border: 1px solid #E6E0D2; border-top: 4px solid #B8923A; }
        .help-modal .modal-title { color: #0C3B30; font-weight: 700; font-size: 18px; }
        .help-tips { list-style: none; padding: 0; margin: 0 0 16px; }
        .help-tips li {
            display: flex; gap: 10px; font-size: 13.5px; color: #3C4658; line-height: 1.55; margin-bottom: 10px;
        }
        .help-tips i { color: #B8923A; margin-top: 2px; }
        /* Shift the card slightly to the right on desktop */
        @media (min-width: 992px) {
            .page-shell {
                padding-left: 100px;
            }
        }
        /* On smaller screens, center the card and darken the whole scene evenly */
        @media (max-width: 991.98px) {
            .page-shell {
                grid-template-columns: 1fr;
                justify-items: center;
            }
            .bg-scrim {
                background: rgba(6, 31, 25, 0.72);
            }
            @keyframes cardIn {
                from { opacity: 0; transform: translateY(18px); }
                to { opacity: 1; transform: translateY(0); }
            }
        }
    </style>
</head>

<body>

    <div class="bg-stage"></div>
    <div class="bg-scrim"></div>

    <div class="page-shell">
        <div class="login-wrapper">
            <div class="login-card">
                <div class="brand-logo">
    <img src="{{ asset('images/logo_cams.png') }}" alt="CAMS Logo">
</div>

                <h1 class="brand-title">CAMS</h1>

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
                        <label class="form-label" for="identifier">Email / Mobile Number</label>
                        <div class="input-icon-wrap">
                            <i class="bi bi-person input-icon" id="identifierIcon"></i>
                            <input type="text" name="email" id="identifier" class="form-control" value="{{ old('email') }}"
                                placeholder="Enter email or 10-digit mobile number" autocomplete="username" inputmode="text"
                                required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Password</label>
                                                <div class="password-wrap input-icon-wrap">
                            <i class="bi bi-lock input-icon"></i>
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

                <div class="help-link-row">
                    <button type="button" class="help-link" data-bs-toggle="modal" data-bs-target="#helpModal">
                        <i class="bi bi-question-circle"></i> Need help signing in?
                    </button>
                </div>
            </div>

                        <div class="footer-text">
                © {{ date('Y') }}
                <a href="https://okispl.com/" target="_blank" rel="noopener noreferrer">OKISPL</a>.
                All rights reserved.
            </div>
        </div>

        <!-- Right column stays open so the CAMS wall branding remains visible on desktop -->
        <div class="d-none d-lg-block"></div>
    </div>

    <div class="modal fade help-modal" id="helpModal" tabindex="-1" aria-labelledby="helpModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h2 class="modal-title" id="helpModalLabel"><i class="bi bi-life-preserver"></i> Quick Help</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul class="help-tips">
                        @foreach (config('help.quick_tips', []) as $tip)
                            <li><i class="bi bi-check-circle-fill"></i><span>{{ $tip }}</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ route('help') }}" class="btn btn-login w-100 d-flex align-items-center justify-content-center gap-2 text-decoration-none">
                        <i class="bi bi-book"></i> Open Help Center
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            var input = document.getElementById('password');
            var icon = document.getElementById('toggleIcon');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
                // Change the leading icon based on what the user types
        (function () {
            var input = document.getElementById('identifier');
            var icon = document.getElementById('identifierIcon');
            var current = 'bi-person';

            function update() {
                var v = input.value.trim();
                var next = 'bi-person';                       // empty
                if (v !== '') {
                    next = /^[0-9]/.test(v) ? 'bi-telephone'  // starts with a digit
                                            : 'bi-envelope';  // anything else = email
                }
                if (next !== current) {
                    current = next;
                    icon.className = 'bi ' + next + ' input-icon icon-pop';
                }
            }

            input.addEventListener('input', update);
            update(); // handles the old value after a failed login or browser autofill
        })();
    </script>
</body>

</html>