<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($pageTitle) ? __($pageTitle) : __('Agent sign in') }} - TOAPP</title>
    @include('partials.pwa_head', [
        'pwaName' => 'TOAPP Agent',
        'pwaManifest' => asset('manifest-agent.webmanifest'),
        'pwaTheme' => '#206bc4',
        'pwaBackground' => '#f1f5f9',
    ])
    @include('partials.tabler_assets')
    <style>
        html, body {
            height: 100%;
        }
        body.agent-auth-screen {
            margin: 0;
            min-height: 100dvh;
            overflow: hidden;
        }
        body.agent-auth-screen .agent-auth-lang {
            position: fixed;
            top: max(12px, env(safe-area-inset-top));
            right: max(12px, env(safe-area-inset-right));
            z-index: 40;
        }
        body.agent-auth-screen .portal-auth {
            min-height: 100dvh;
            height: 100dvh;
        }
        body.agent-auth-screen .site-copyright--portal {
            display: none;
        }
        @media (max-width: 991px) {
            body.agent-auth-screen {
                overflow: auto;
            }
            body.agent-auth-screen .portal-auth {
                height: auto;
                min-height: 100dvh;
            }
        }
    </style>
    @include('partials.meta_pixel')
</head>
<body class="d-flex flex-column agent-auth-screen has-portal-footer">
    <div class="agent-auth-lang">
        @include('partials.language_switcher', ['variant' => 'portal'])
    </div>
    @yield('content')
    @include('partials.site_copyright', ['copyrightVariant' => 'portal'])
    @include('partials.cookie_consent')
    @include('partials.language_switcher_assets')
    <script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/js/tabler.min.js" defer></script>
    @include('partials.pwa_scripts', [
        'pwaServiceWorker' => asset('service-worker-agent.js'),
        'pwaScope' => '/agent/',
        'pwaInstallUi' => false,
    ])
</body>
</html>
