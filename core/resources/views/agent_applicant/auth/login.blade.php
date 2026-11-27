@extends('agent_applicant.layouts.auth')

@section('content')
<div class="card card-md">
    <div class="card-body">
        <div class="text-center">
            @include('partials.portal_brand_logo', ['href' => route('opportunities'), 'variant' => 'default'])
        </div>
        <h2 class="h2 text-center mb-2">@lang('Applicant sign in')</h2>
        <p class="text-secondary text-center mb-4">@lang('Continue your agent interview chat.')</p>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('agent.applicant.login.submit') }}" autocomplete="off">
            @csrf
            <div class="mb-3">
                <label class="form-label">@lang('Email')</label>
                <input type="email" class="form-control" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">@lang('Password')</label>
                <input type="password" class="form-control" name="password" required>
            </div>
            <div class="mb-3">
                <label class="form-check">
                    <input type="checkbox" class="form-check-input" name="remember" value="1">
                    <span class="form-check-label">@lang('Remember this device')</span>
                </label>
            </div>
            <button type="submit" class="btn btn-primary w-100">@lang('Sign in')</button>
        </form>
        <div class="text-center text-secondary mt-3">
            <a href="{{ route('opportunities') }}">@lang('Back to Opportunities')</a>
        </div>
    </div>
</div>
@endsection
