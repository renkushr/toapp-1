@extends($activeTemplate . 'layouts.frontend')

@section('content')
<div class="to-home">
    @include($activeTemplate . 'partials.public_nav')

    <main class="container py-5" style="max-width: 560px;">
        <div class="mb-3 text-secondary">@lang('Step 2 of 2') · @lang('Create account')</div>
        <h1 class="mb-4" style="font-weight:800;letter-spacing:-.03em;">@lang('Email & password')</h1>

        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="post" action="{{ route('agent.apply.store') }}" class="card border-0 shadow-sm" style="border-radius:18px;">
            @csrf
            <div class="card-body p-4">
                <div class="mb-3">
                    <label class="form-label">@lang('Email')</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">@lang('Password')</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">@lang('Confirm password')</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <p class="text-secondary small">@lang('Rejected emails cannot apply again. Use an email you can access for interview updates.')</p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('agent.apply') }}" class="ta-form-btn ta-form-btn--ghost">@lang('Back')</a>
                    <button type="submit" class="ta-form-btn ta-form-btn--primary">@lang('Submit application')</button>
                </div>
            </div>
        </form>
    </main>
</div>
@endsection

@push('style')
<style>
    .ta-form-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 48px;
        padding: 0 22px;
        border-radius: 14px;
        font-size: 15px;
        font-weight: 600;
        text-decoration: none;
        border: 0;
        cursor: pointer;
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .ta-form-btn:hover {
        transform: translateY(-1px);
        text-decoration: none;
    }
    .ta-form-btn--primary {
        background: linear-gradient(135deg, #18abcf, #1e84f4);
        color: #fff;
        box-shadow: 0 14px 30px rgba(30, 132, 244, .24);
    }
    .ta-form-btn--ghost {
        border: 1.5px solid rgba(30, 132, 244, .35);
        background: #fff;
        color: #07568f;
        box-shadow: 0 8px 20px rgba(15, 58, 95, .06);
    }
    .ta-form-btn--ghost:hover {
        color: #07568f;
        background: #f5faff;
    }

    .to-home { overflow-x: clip; }

    @media (max-width: 768px) {
        .to-home main.container {
            padding-left: 12px !important;
            padding-right: 12px !important;
        }
        .to-home .card-body { padding: 1rem !important; }
        .ta-form-btn { width: 100%; }
        .to-home .d-flex.flex-wrap.gap-2.mt-3 { flex-direction: column; }
    }
</style>
@endpush
