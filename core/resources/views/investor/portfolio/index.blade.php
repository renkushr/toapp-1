@extends('investor.layouts.app')

@section('content')
<header class="inv-page-head">
    <div class="inv-page-head__bar" aria-hidden="true"></div>
    <div>
        <p class="inv-page-head__kicker">@lang('Holdings')</p>
        <h1>@lang('Portfolio')</h1>
        <p>@lang('Active packages and request history. Export as CSV when you need a ledger copy.')</p>
        <div class="inv-actions">
            <a class="inv-btn inv-btn--primary" href="{{ route('investor.packages.index') }}">@lang('Add package')</a>
            <a class="inv-btn inv-btn--ghost" href="{{ route('investor.portfolio.export') }}">@lang('Export CSV')</a>
        </div>
    </div>
</header>

<div class="inv-filters">
    @foreach(['' => __('All'), 'active' => __('Active'), 'requested' => __('Requested'), 'cancelled' => __('Cancelled'), 'failed' => __('Failed')] as $value => $label)
        <a class="{{ (string) request('status') === (string) $value ? 'is-active' : '' }}"
           href="{{ route('investor.portfolio.index', $value !== '' ? ['status' => $value] : []) }}">{{ $label }}</a>
    @endforeach
</div>

<section class="inv-panel">
    <div class="table-responsive">
        <table class="inv-table">
            <thead>
                <tr>
                    <th>@lang('Reference')</th>
                    <th>@lang('Package')</th>
                    <th>@lang('Amount')</th>
                    <th>@lang('Status')</th>
                    <th>@lang('Provider')</th>
                    <th>@lang('Date')</th>
                </tr>
            </thead>
            <tbody>
                @forelse($investments as $row)
                    <tr>
                        <td>{{ $row->reference }}</td>
                        <td>{{ $row->package?->name }}</td>
                        <td>${{ number_format($row->amount) }}</td>
                        <td>
                            <span class="inv-badge inv-badge--{{ $row->status === 'active' ? 'ok' : ($row->status === 'failed' ? 'err' : ($row->status === 'cancelled' ? 'warn' : 'info')) }}">
                                {{ __($row->statusLabel()) }}
                            </span>
                        </td>
                        <td>{{ $row->payment_provider ? strtoupper($row->payment_provider) : '—' }}</td>
                        <td>{{ optional($row->paid_at ?: $row->created_at)->format('M d, Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6"><div class="inv-empty">@lang('No investments yet.')</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

@if($investments->hasPages())
    <div class="pt-3">{{ $investments->links() }}</div>
@endif
@endsection
