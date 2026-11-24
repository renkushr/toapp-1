@extends('investor.layouts.base')
@include('investor.partials.ui')

@section('body')
<div class="inv-auth">
    <aside class="inv-auth__brand">
        <a class="inv-auth__visual" href="https://to-app.com" aria-label="To-App Investor">
            <img
                src="{{ asset('assets/global/img/investor/auth-hero.jpg') }}"
                alt="To-App Investor"
                width="576"
                height="1024"
            >
        </a>
    </aside>
    <section class="inv-auth__panel">
        <div class="inv-auth__panel-inner">
            @if(session('status'))
                <div class="inv-alert inv-alert--ok">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </section>
</div>
@endsection
