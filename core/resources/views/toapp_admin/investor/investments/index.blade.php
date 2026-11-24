@extends('toapp_admin.layouts.app')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">@lang('Investor investments')</h3>
        <div class="d-flex gap-2 flex-wrap">
            <form class="d-flex gap-2" method="GET">
                <input class="form-control" name="search" value="{{ request('search') }}" placeholder="@lang('Search')">
                <select class="form-select" name="status">
                    <option value="">@lang('All')</option>
                    @foreach(['requested','active','cancelled','failed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
                <button class="btn btn-outline-secondary" type="submit">@lang('Filter')</button>
            </form>
            <a class="btn btn-outline-primary" href="{{ route('toapp.admin.investor.investments.export') }}">@lang('Export CSV')</a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
            <tr>
                <th>@lang('Reference')</th>
                <th>@lang('Investor')</th>
                <th>@lang('Package')</th>
                <th>@lang('Amount')</th>
                <th>@lang('Status')</th>
                <th>@lang('Provider')</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($investments as $investment)
                <tr>
                    <td>{{ $investment->reference }}</td>
                    <td>
                        <div>{{ $investment->investor?->fullName() }}</div>
                        <div class="text-secondary small">{{ $investment->investor?->email }}</div>
                    </td>
                    <td>{{ $investment->package?->name }}</td>
                    <td>${{ number_format($investment->amount) }}</td>
                    <td>{{ __($investment->statusLabel()) }}</td>
                    <td>{{ $investment->payment_provider ? strtoupper($investment->payment_provider) : '—' }}</td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('toapp.admin.investor.investments.show', $investment) }}">@lang('View')</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">@lang('No investments yet.')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($investments->hasPages())
        <div class="card-footer">{{ $investments->links() }}</div>
    @endif
</div>
@endsection
