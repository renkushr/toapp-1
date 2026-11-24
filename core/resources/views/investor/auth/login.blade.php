@extends('investor.layouts.auth')

@section('content')
<span class="inv-auth__kicker">@lang('Sign in')</span>
<h2>@lang('Welcome back')</h2>
<p class="inv-lead">@lang('Use the email from your invitation to continue.')</p>

@if($errors->any())
    <div class="inv-alert inv-alert--err">{{ $errors->first() }}</div>
@endif

<form class="inv-form" method="POST" action="{{ route('investor.login.submit') }}">
    @csrf
    <div class="inv-field">
        <label for="email">@lang('Email')</label>
        <input id="email" class="inv-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="name@company.com">
    </div>
    <div class="inv-field">
        <label for="password">@lang('Password')</label>
        <input id="password" class="inv-input" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
    </div>
    <label class="d-flex align-items-center gap-2 mb-4" style="font-weight:600;color:var(--inv-muted);font-size:.9rem;">
        <input type="checkbox" name="remember" value="1">
        @lang('Remember this device')
    </label>
    <button class="inv-btn inv-btn--primary inv-btn--block" type="submit">@lang('Log In')</button>
</form>

<div class="inv-auth__links">
    @lang('Have an invitation code?')
    <a href="{{ route('investor.register') }}">@lang('Create Account') →</a>
</div>
@endsection
