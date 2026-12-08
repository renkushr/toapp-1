<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no, viewport-fit=cover">
    <title>{{ isset($pageTitle) ? __($pageTitle) . ' - ' : '' }}To-App Investor</title>
    <link rel="shortcut icon" type="image/png" href="{{ siteFavicon() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('assets/global/css/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/global/css/line-awesome.min.css') }}" rel="stylesheet">
    @stack('style')
    @include('partials.meta_pixel')
</head>
<body class="investor-body">
    @yield('body')
    <script src="{{ asset('assets/global/js/jquery-3.4.1.min.js') }}"></script>
    <script src="{{ asset('assets/global/js/bootstrap/bootstrap.min.js') }}"></script>
    @stack('script')
</body>
</html>
