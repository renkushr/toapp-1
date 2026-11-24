@extends('investor.layouts.auth')

@section('content')
<span class="inv-auth__kicker">@lang('Resend')</span>
<h2>@lang('Request a new code')</h2>
<p class="inv-lead">@lang('If your code expired, submit your email. An admin will send a new one.')</p>

@if($errors->any())
    <div class="inv-alert inv-alert--err">{{ $errors->first() }}</div>
@endif

<form class="inv-form" method="POST" action="{{ route('investor.resend.submit') }}">
    @csrf
    <div class="inv-field">
        <label for="email">@lang('Email')</label>
        <input id="email" class="inv-input" type="email" name="email" value="{{ old('email') }}" required placeholder="name@company.com">
    </div>
    <button class="inv-btn inv-btn--primary inv-btn--block" type="submit">@lang('Request resend')</button>
</form>

<div class="inv-auth__links">
    <a href="{{ route('investor.register') }}">← @lang('Back to Create Account')</a>
</div>
@endsection
