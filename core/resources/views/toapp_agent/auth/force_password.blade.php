@extends('toapp_agent.layouts.auth')

@section('content')
<div class="portal-auth">
    <section class="portal-auth-panel" style="grid-column:1/-1;max-width:480px;margin:4rem auto;">
        <div class="portal-auth-card">
            <h2>@lang('Create a new password')</h2>
            <p class="text-secondary mb-4">@lang('For your security, please replace the temporary password before continuing.')</p>

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('toapp.agent.password.force.update') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">@lang('New password')</label>
                    <input type="password" class="form-control" name="password" required minlength="8">
                </div>
                <div class="mb-4">
                    <label class="form-label">@lang('Confirm password')</label>
                    <input type="password" class="form-control" name="password_confirmation" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary w-100">@lang('Save password')</button>
            </form>
        </div>
    </section>
</div>
@endsection
