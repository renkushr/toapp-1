<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($pageTitle) ? __($pageTitle) : __('Applicant sign in') }} - TOAPP</title>
    @include('partials.tabler_assets')
    <style>
        body.agent-applicant-auth {
            min-height: 100vh;
            background:
                url("{{ asset('assets/images/landing/agent-applicant-login-bg.jpg') }}") center center / cover no-repeat fixed,
                #dce8f8;
        }

        body.agent-applicant-auth .page {
            background: transparent;
        }

        body.agent-applicant-auth .card {
            border: 0;
            border-radius: 22px;
            background: rgba(255, 255, 255, .92);
            box-shadow: 0 24px 60px rgba(15, 58, 95, .12);
            backdrop-filter: blur(14px);
        }

        body.agent-applicant-auth .portal-brand {
            justify-content: center;
            width: 100%;
            margin-bottom: 1.25rem;
        }
    </style>
    @include('partials.meta_pixel')
</head>
<body class="d-flex flex-column agent-applicant-auth">
    <div class="page page-center">
        <div class="container container-tight py-4">
            @yield('content')
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/js/tabler.min.js" defer></script>
</body>
</html>
