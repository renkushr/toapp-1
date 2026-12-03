@extends('toapp_agent.layouts.auth')

@section('content')
<div class="portal-auth">
    <section class="portal-auth-panel" style="grid-column:1/-1;max-width:480px;margin:4rem auto;">
        <div class="portal-auth-card">
            <h2>@lang('Forgot password')</h2>
            <p class="text-secondary mb-4">@lang('Submit your username or email. Our team will review and send a temporary password.')</p>

            @if(session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('toapp.agent.password.forgot.submit') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">@lang('Username or email')</label>
                    <input type="text" class="form-control" name="username" value="{{ old('username') }}" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100">@lang('Request reset')</button>
            </form>
            <div class="mt-3 text-center">
                <a href="{{ route('toapp.agent.login') }}">@lang('Back to sign in')</a>
            </div>
        </div>
    </section>
</div>
@endsection
