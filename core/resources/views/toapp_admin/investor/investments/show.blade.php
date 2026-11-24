@extends('toapp_admin.layouts.app')

@section('content')
<div class="mb-3">
    <a href="{{ route('toapp.admin.investor.investments.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Back')</a>
</div>

<div class="card mb-4">
    <div class="card-header"><h3 class="card-title mb-0">{{ $investment->reference }}</h3></div>
    <div class="list-group list-group-flush">
        @foreach([
            [__('Investor'), $investment->investor?->fullName() . ' · ' . $investment->investor?->email],
            [__('Package'), $investment->package?->name],
            [__('Amount'), '$' . number_format($investment->amount)],
            [__('Status'), __($investment->statusLabel())],
            [__('Provider'), $investment->payment_provider ? strtoupper($investment->payment_provider) : '—'],
            [__('Session'), $investment->payment_session_id ?: '—'],
            [__('Checkout expires'), optional($investment->checkout_expires_at)->format('M d, Y H:i') ?: '—'],
            [__('Paid at'), optional($investment->paid_at)->format('M d, Y H:i') ?: '—'],
            [__('Failure'), $investment->failure_reason ?: '—'],
        ] as [$label, $value])
            <div class="list-group-item d-flex justify-content-between gap-3">
                <span class="text-secondary">{{ $label }}</span>
                <strong class="text-end">{{ $value }}</strong>
            </div>
        @endforeach
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title mb-0">@lang('Audit log')</h3></div>
    <div class="list-group list-group-flush">
        @forelse($logs as $log)
            <div class="list-group-item">
                <div class="d-flex justify-content-between gap-2">
                    <strong>{{ $log->action }}</strong>
                    <span class="text-secondary">{{ optional($log->created_at)->format('M d, Y H:i') }}</span>
                </div>
                <div class="text-secondary small">
                    {{ $log->actor_type }} #{{ $log->actor_id }}
                    @if($log->meta)
                        · {{ json_encode($log->meta) }}
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-secondary">@lang('No audit events yet.')</div>
        @endforelse
    </div>
</div>
@endsection
