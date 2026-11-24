@extends('investor.layouts.auth')

@section('content')
<span class="inv-auth__kicker">@lang('Invitation only')</span>
<h2>@lang('Enter the invitation code')</h2>
<p class="inv-lead">@lang('Use the email and one-time code from your invitation.')</p>

@if($errors->any())
    <div class="inv-alert inv-alert--err">{{ $errors->first() }}</div>
@endif
@if(session('code_expired'))
    <div class="inv-alert inv-alert--warn">
        @lang('Your code expired.')
        <a href="{{ route('investor.resend') }}">@lang('Request a new code')</a>
    </div>
@endif

<form class="inv-form" method="POST" action="{{ route('investor.register.submit') }}">
    @csrf
    <div class="inv-field">
        <label for="email">@lang('Email')</label>
        <input id="email" class="inv-input" type="email" name="email" value="{{ $email }}" required placeholder="name@company.com">
    </div>
    <div class="inv-field">
        <label for="code">@lang('Invitation code')</label>
        <input id="code" class="inv-input" type="text" name="code" value="{{ $code }}" required placeholder="XXXX-XXXX-XXXX" style="letter-spacing:.12em;font-weight:700;">
    </div>
    <div class="row g-2">
        <div class="col-6">
            <div class="inv-field">
                <label for="firstname">@lang('First name')</label>
                <input id="firstname" class="inv-input" type="text" name="firstname" value="{{ old('firstname') }}" required>
            </div>
        </div>
        <div class="col-6">
            <div class="inv-field">
                <label for="lastname">@lang('Last name')</label>
                <input id="lastname" class="inv-input" type="text" name="lastname" value="{{ old('lastname') }}">
            </div>
        </div>
    </div>
    <div class="inv-field">
        <label for="password">@lang('Password')</label>
        <input id="password" class="inv-input" type="password" name="password" required>
    </div>
    <div class="inv-field">
        <label for="password_confirmation">@lang('Confirm password')</label>
        <input id="password_confirmation" class="inv-input" type="password" name="password_confirmation" required>
    </div>
    <button class="inv-btn inv-btn--primary inv-btn--block" type="submit">@lang('Create Account')</button>
</form>

<div class="inv-auth__links">
    <a href="{{ route('investor.login') }}">@lang('Log In')</a>
    ·
    <a href="{{ route('investor.resend') }}">@lang('Code expired?')</a>
</div>
@endsection
