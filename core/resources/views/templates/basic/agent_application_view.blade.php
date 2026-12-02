@extends($activeTemplate . 'layouts.frontend')

@section('content')
<div class="to-home">
    @include($activeTemplate . 'partials.agent_public_nav')
    <main class="container py-5" style="max-width:720px;">
        <h1 class="mb-2" style="font-weight:800;">@lang('Your application')</h1>
        <p class="text-secondary mb-4">@lang('Read-only view of what you submitted. Contact our team if something needs updating.')</p>
        <div class="card border-0 shadow-sm" style="border-radius:18px;">
            <div class="card-body p-4">
                <div class="mb-3"><strong>@lang('Status'):</strong> {{ $application->statusLabel() }}</div>
                <div class="mb-2"><strong>@lang('Name'):</strong> {{ $application->fullName() }}</div>
                <div class="mb-2"><strong>@lang('Email'):</strong> {{ $application->applicant?->email }}</div>
                <div class="mb-2"><strong>@lang('Phone'):</strong> {{ $application->phone }}</div>
                <div class="mb-2"><strong>@lang('Address'):</strong> {{ $application->address }}</div>
                <div class="mb-2"><strong>@lang('License number'):</strong> {{ $application->license_number }}</div>
                <div class="mb-2"><strong>@lang('License expiry'):</strong> {{ optional($application->license_expiry)->format('Y-m-d') }}</div>
                <div class="mb-2"><strong>@lang('States'):</strong> {{ $application->licenseStates->map(fn ($s) => $s->code)->implode(', ') ?: '—' }}</div>
                <div><strong>@lang('Languages'):</strong> {{ $application->languages->pluck('name')->implode(', ') ?: '—' }}</div>
            </div>
        </div>
    </main>
</div>
@endsection
