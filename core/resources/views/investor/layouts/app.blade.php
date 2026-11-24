@extends('investor.layouts.base')
@include('investor.partials.ui')

@section('body')
@php $currentInvestor = auth('investor')->user(); @endphp
<div class="inv-shell">
    <aside class="inv-rail" aria-label="@lang('Investor')">
        <a class="inv-rail__brand" href="{{ route('investor.dashboard') }}" title="To-App Investor">
            <img src="{{ asset('assets/global/img/tologo.png') }}" alt="To-App">
        </a>

        <nav class="inv-rail__nav">
            <a class="{{ request()->routeIs('investor.dashboard') ? 'is-active' : '' }}" href="{{ route('investor.dashboard') }}">
                <i class="las la-th-large"></i>
                <span>@lang('Overview')</span>
            </a>
            <a class="{{ request()->routeIs('investor.packages.*') ? 'is-active' : '' }}" href="{{ route('investor.packages.index') }}">
                <i class="las la-box"></i>
                <span>@lang('Packages')</span>
            </a>
            <a class="{{ request()->routeIs('investor.portfolio.*') ? 'is-active' : '' }}" href="{{ route('investor.portfolio.index') }}">
                <i class="las la-chart-pie"></i>
                <span>@lang('Portfolio')</span>
            </a>
        </nav>

        <div class="inv-rail__foot">
            <div class="inv-rail__avatar" title="{{ $currentInvestor?->email }}">
                {{ strtoupper(substr($currentInvestor?->firstname ?: ($currentInvestor?->email ?? 'I'), 0, 1)) }}{{ strtoupper(substr($currentInvestor?->lastname ?: '', 0, 1)) }}
            </div>
            <form method="POST" action="{{ route('investor.logout') }}">
                @csrf
                <button class="inv-rail__logout" type="submit" title="@lang('Log out')">
                    <i class="las la-sign-out-alt"></i>
                </button>
            </form>
        </div>
    </aside>

    <div class="inv-workspace">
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
</div>
@endsection
