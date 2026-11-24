@extends('investor.layouts.base')
@include('investor.partials.ui')

@section('body')
@php $currentInvestor = auth('investor')->user(); @endphp
<div class="inv-shell">
    <header class="inv-top">
        <div class="inv-top__inner">
            <a class="inv-mark inv-mark--compact" href="{{ route('investor.dashboard') }}">
                <img class="inv-mark__logo" src="{{ asset('assets/global/img/tologo.png') }}" alt="To-App" width="120" height="34">
                <span class="inv-mark__text">
                    <strong>To-App</strong>
                    <span>@lang('Investor')</span>
                </span>
            </a>

            <nav class="inv-top__nav" aria-label="@lang('Investor')">
                <a class="{{ request()->routeIs('investor.dashboard') ? 'is-active' : '' }}" href="{{ route('investor.dashboard') }}">@lang('Overview')</a>
                <a class="{{ request()->routeIs('investor.packages.*') ? 'is-active' : '' }}" href="{{ route('investor.packages.index') }}">@lang('Packages')</a>
                <a class="{{ request()->routeIs('investor.portfolio.*') ? 'is-active' : '' }}" href="{{ route('investor.portfolio.index') }}">@lang('Portfolio')</a>
            </nav>

            <div class="inv-top__meta">
                <span>{{ $currentInvestor?->email }}</span>
                <form method="POST" action="{{ route('investor.logout') }}">
                    @csrf
                    <button class="inv-btn inv-btn--ghost" type="submit" style="min-height: 38px; padding: 0 12px; font-size: .82rem;">@lang('Log out')</button>
                </form>
            </div>
        </div>
    </header>

    <main class="inv-main">
        @if(session('status'))
            <div class="inv-alert inv-alert--ok">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="inv-alert inv-alert--err">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
@endsection
