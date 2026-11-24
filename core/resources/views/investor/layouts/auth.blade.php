@extends('investor.layouts.base')
@include('investor.partials.ui')

@section('body')
<div class="inv-auth">
    <header class="inv-auth__top">
        <a class="inv-auth__logo" href="https://to-app.com">
            <img src="{{ asset('assets/global/img/tologo.png') }}" alt="To-App" width="120" height="34">
            <span>Investor</span>
        </a>
    </header>

    <div class="inv-auth__stage">
        <div class="inv-stack" aria-hidden="true">
            <div class="inv-stack__sheet inv-stack__sheet--3"></div>
            <div class="inv-stack__sheet inv-stack__sheet--2"></div>
        </div>

        <div class="inv-stack__card">
            @if(session('status'))
                <div class="inv-alert inv-alert--ok">{{ session('status') }}</div>
            @endif
            @yield('content')
        </div>
    </div>
</div>
@endsection
