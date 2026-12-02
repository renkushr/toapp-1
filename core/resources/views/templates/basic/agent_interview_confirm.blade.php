@extends($activeTemplate . 'layouts.frontend')

@section('content')
<div class="to-home">
    @include($activeTemplate . 'partials.agent_public_nav')
    <main class="container py-5" style="max-width:640px;">
        <div class="card border-0 shadow-sm" style="border-radius:18px;">
            <div class="card-body p-4 p-md-5 text-center">
                <h1 style="font-weight:800;font-size:1.6rem;">{{ $ok ? __('Interview confirmed') : __('Unable to confirm') }}</h1>
                <p class="text-secondary mt-3 mb-0">{{ $message }}</p>
                @if($ok && $application?->interview_at)
                    <p class="mt-3 mb-0"><strong>{{ $application->interview_at->timezone(config('app.timezone'))->format('D, M j, Y · g:i A T') }}</strong></p>
                @endif
                <div class="mt-4">
                    <a href="{{ route('opportunities') }}" class="btn btn-primary">@lang('Back to Opportunities')</a>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection
