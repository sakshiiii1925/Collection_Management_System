<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center | CAMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * { font-family: 'Inter', sans-serif; }

        body {
            min-height: 100vh;
            background: radial-gradient(circle at 15% 10%, #17644F 0, #0C3B30 50%, #061F19 100%);
            background-attachment: fixed;
            padding: 24px 16px 40px;
        }

        .help-wrapper { max-width: 820px; margin: 0 auto; }

        .back-link {
            color: #D4B05A; text-decoration: none; font-size: 14px; font-weight: 600;
            display: inline-flex; align-items: center; gap: 6px; margin-bottom: 18px;
        }
        .back-link:hover { color: #fff; }

        .help-card {
            background: #fff;
            border: 1px solid #E6E0D2;
            border-top: 4px solid #B8923A;
            border-radius: 18px;
            padding: 34px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, .35);
        }

        .help-title {
            color: #0C3B30; font-family: Georgia, 'Times New Roman', serif;
            font-weight: 800; font-size: 28px; margin: 0 0 4px;
        }
        .help-sub { color: #718096; font-size: 14px; margin-bottom: 22px; }

        .search-box { position: relative; margin-bottom: 16px; }
        .search-box i {
            position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #7A8279;
        }
        .search-box .form-control {
            height: 48px; padding-left: 42px; border: 1px solid #E2E8F0; border-radius: 10px;
        }
        .search-box .form-control:focus {
            border-color: #B8923A; box-shadow: 0 0 0 3px rgba(184, 146, 58, .18);
        }

        .cat-pills { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .cat-pill {
            border: 1px solid #E2E8F0; background: #fff; color: #202B3C; font-size: 13px;
            font-weight: 600; padding: 7px 14px; border-radius: 999px; cursor: pointer;
        }
        .cat-pill:hover { border-color: #17644F; color: #17644F; }
        .cat-pill.active { background: #17644F; border-color: #17644F; color: #fff; }

        .accordion-item { border: 1px solid #EEE9DC; border-radius: 12px !important; margin-bottom: 10px; overflow: hidden; }
        .accordion-button { font-weight: 600; font-size: 14.5px; color: #0C3B30; background: #fff; }
        .accordion-button:not(.collapsed) { background: #F6F3EA; color: #0C3B30; box-shadow: none; }
        .accordion-button:focus { box-shadow: 0 0 0 3px rgba(184, 146, 58, .18); }
        .accordion-body { font-size: 14px; color: #3C4658; line-height: 1.65; }

        .no-results { display: none; text-align: center; color: #718096; padding: 26px 0; font-size: 14px; }

        .contact-box {
            margin-top: 26px; background: #F6F3EA; border: 1px solid #E6E0D2;
            border-radius: 14px; padding: 20px 22px;
        }
        .contact-box h2 { font-size: 16px; font-weight: 700; color: #0C3B30; margin: 0 0 6px; }
        .contact-box p { font-size: 13.5px; color: #3C4658; margin: 0 0 10px; }
        .contact-line { font-size: 14px; margin: 4px 0; }
        .contact-line i { color: #9A7A2C; margin-right: 8px; }
        .contact-line a { color: #17644F; font-weight: 600; text-decoration: none; }

        .btn-login {
            height: 44px; background: #17644F; border: none; color: #fff; font-weight: 600;
            border-radius: 9px; padding: 0 22px; display: inline-flex; align-items: center; gap: 8px;
        }
        .btn-login:hover { background: #0C3B30; color: #fff; }

        .footer-text { text-align: center; color: #C9B77E; font-size: 12px; margin-top: 24px; }

        @media (max-width: 575px) { .help-card { padding: 24px 18px; } }
    </style>
</head>

<body>
    <div class="help-wrapper">

        <a href="{{ route('login') }}" class="back-link">
            <i class="bi bi-arrow-left"></i> Back to Sign In
        </a>

        <div class="help-card">
            <h1 class="help-title">Help Center</h1>
            <p class="help-sub">Answers to common questions about signing in to CAMS.</p>

            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="search" id="helpSearch" class="form-control"
                    placeholder="Search, e.g. password, mobile, role" autocomplete="off" aria-label="Search help articles">
            </div>

            <div class="cat-pills" role="tablist" aria-label="Help categories">
                <button type="button" class="cat-pill active" data-cat="all">All</button>
                @foreach ($categories as $key => $cat)
                    <button type="button" class="cat-pill" data-cat="{{ $key }}">
                        <i class="bi {{ $cat['icon'] }}"></i> {{ $cat['label'] }}
                    </button>
                @endforeach
            </div>

            <div class="accordion" id="faqList">
                @foreach ($faqs as $i => $faq)
                    <div class="accordion-item faq-item" data-cat="{{ $faq['category'] }}"
                        data-text="{{ strtolower($faq['q'] . ' ' . strip_tags($faq['a'])) }}">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                data-bs-target="#faq{{ $i }}" aria-expanded="false" aria-controls="faq{{ $i }}">
                                {{ $faq['q'] }}
                            </button>
                        </h2>
                        <div id="faq{{ $i }}" class="accordion-collapse collapse" data-bs-parent="#faqList">
                            <div class="accordion-body">{!! $faq['a'] !!}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="no-results" id="noResults">
                <i class="bi bi-emoji-neutral fs-4 d-block mb-2"></i>
                No articles match your search. Try different words or contact support below.
            </div>

            <div class="contact-box">
                <h2><i class="bi bi-headset"></i> Still need help?</h2>
                @if (!empty($support))
                    <p>Reach out to the CAMS support team:</p>
                    @isset($support['email'])
                        <div class="contact-line"><i class="bi bi-envelope"></i>
                            <a href="mailto:{{ $support['email'] }}">{{ $support['email'] }}</a></div>
                    @endisset
                    @isset($support['phone'])
                        <div class="contact-line"><i class="bi bi-telephone"></i>
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $support['phone']) }}">{{ $support['phone'] }}</a></div>
                    @endisset
                    @isset($support['hours'])
                        <div class="contact-line"><i class="bi bi-clock"></i> {{ $support['hours'] }}</div>
                    @endisset
                @else
                    <p class="mb-0">Please contact your HR Executive or system administrator. They can reset your password, activate your account or assign your role.</p>
                @endif
            </div>

            <div class="mt-4">
                <a href="{{ route('login') }}" class="btn btn-login text-decoration-none">
                    <i class="bi bi-box-arrow-in-right"></i> Go to Sign In
                </a>
            </div>
        </div>

        <div class="footer-text">© {{ date('Y') }} OKISPL. All rights reserved by okispl.</div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        (function () {
            var search = document.getElementById('helpSearch');
            var pills = document.querySelectorAll('.cat-pill');
            var items = document.querySelectorAll('.faq-item');
            var empty = document.getElementById('noResults');
            var cat = 'all';

            function apply() {
                var q = search.value.trim().toLowerCase();
                var shown = 0;
                items.forEach(function (el) {
                    var ok = (cat === 'all' || el.dataset.cat === cat) &&
                             (q === '' || el.dataset.text.indexOf(q) !== -1);
                    el.style.display = ok ? '' : 'none';
                    if (ok) shown++;
                });
                empty.style.display = shown ? 'none' : 'block';
            }

            search.addEventListener('input', apply);
            pills.forEach(function (p) {
                p.addEventListener('click', function () {
                    pills.forEach(function (x) { x.classList.remove('active'); });
                    p.classList.add('active');
                    cat = p.dataset.cat;
                    apply();
                });
            });

            var preset = new URLSearchParams(location.search).get('q');
            if (preset) { search.value = preset; apply(); }
        })();
    </script>
</body>

</html>