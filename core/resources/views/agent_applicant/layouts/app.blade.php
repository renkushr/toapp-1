<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($pageTitle) ? __($pageTitle) : __('Interview') }} - TOAPP</title>
    @include('partials.tabler_assets')
    @stack('styles')
    @include('partials.meta_pixel')
</head>
<body>
    <div class="page">
        <header class="navbar navbar-expand-md d-print-none">
            <div class="container-xl">
                <h1 class="navbar-brand navbar-brand-autodark mb-0">
                    @include('partials.portal_brand_logo', ['href' => route('agent.applicant.chat'), 'variant' => 'default'])
                </h1>
                <div class="navbar-nav flex-row order-md-last align-items-center gap-2">
                    <span class="text-secondary d-none d-md-inline">{{ auth('agent_applicant')->user()?->email }}</span>
                    <form method="POST" action="{{ route('agent.applicant.logout') }}">
                        @csrf
                        <button class="btn btn-outline-secondary btn-sm" type="submit">@lang('Sign out')</button>
                    </form>
                </div>
            </div>
        </header>
        <div class="page-wrapper">
            <div class="page-body">
                <div class="container-xl">
                    @if(session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif
                    @yield('content')
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.4.0/dist/js/tabler.min.js" defer></script>
    @stack('script-lib')
    @stack('scripts')
</body>
</html>
