@extends('investor.layouts.app')

@section('content')
<header class="inv-page-head">
    <div class="inv-page-head__bar" aria-hidden="true"></div>
    <div>
        <p class="inv-page-head__kicker">@lang('Overview')</p>
        <h1>@lang('Hello'), {{ $investor->firstname ?: __('Investor') }}</h1>
        <p>@lang('Track funded packages and open new requests from this desk — not the member insurance app.')</p>
        <div class="inv-actions">
            <a class="inv-btn inv-btn--primary" href="{{ route('investor.packages.index') }}">@lang('Browse packages')</a>
            <a class="inv-btn inv-btn--ghost" href="{{ route('investor.portfolio.index') }}">@lang('Open portfolio')</a>
        </div>
    </div>
</header>

<section class="inv-metrics">
    <div class="inv-metric">
        <span>@lang('Active packages')</span>
        <strong>{{ $activeCount }}</strong>
    </div>
    <div class="inv-metric">
        <span>@lang('Active total')</span>
        <strong>${{ number_format($activeTotal) }}</strong>
    </div>
    <div class="inv-metric">
        <span>@lang('Currency')</span>
        <strong>USD</strong>
    </div>
</section>

<section class="inv-panel">
    <div class="inv-panel__head">
        <div>
            <h2>@lang('Recent activity')</h2>
            <p>@lang('Newest investments first.')</p>
        </div>
        <a class="inv-btn inv-btn--ghost" style="min-height:36px;font-size:.82rem;" href="{{ route('investor.portfolio.index') }}">@lang('See all')</a>
    </div>
    <div class="table-responsive">
        <table class="inv-table">
            <thead>
                <tr>
                    <th>@lang('Reference')</th>
                    <th>@lang('Package')</th>
                    <th>@lang('Amount')</th>
                    <th>@lang('Status')</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recent as $row)
                    <tr>
                        <td>{{ $row->reference }}</td>
                        <td>{{ $row->package?->name }}</td>
                        <td>${{ number_format($row->amount) }}</td>
                        <td>
                            <span class="inv-badge inv-badge--{{ $row->status === 'active' ? 'ok' : ($row->status === 'failed' ? 'err' : ($row->status === 'cancelled' ? 'warn' : 'info')) }}">
                                {{ __($row->statusLabel()) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4"><div class="inv-empty">@lang('No investments yet.')</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
