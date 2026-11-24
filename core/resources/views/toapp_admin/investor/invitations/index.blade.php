@extends('toapp_admin.layouts.app')

@section('content')
@if($resendCount)
    <div class="alert alert-warning">
        {{ $resendCount }} @lang('investor(s) requested a new invitation code.')
        <a href="{{ route('toapp.admin.investor.invitations.index', ['status' => 'resend_requested']) }}">@lang('View queue')</a>
    </div>
@endif

<div class="row row-cards mb-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">@lang('Create invitation')</h3></div>
            <div class="card-body">
                <form method="POST" action="{{ route('toapp.admin.investor.invitations.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">@lang('Name')</label>
                        <input class="form-control" name="name" value="{{ old('name') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">@lang('Email')</label>
                        <input type="email" class="form-control" name="email" value="{{ old('email') }}" required>
                    </div>
                    <button class="btn btn-primary" type="submit">@lang('Send invitation')</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0">@lang('Import CSV')</h3></div>
            <div class="card-body">
                <p class="text-secondary">@lang('CSV columns: name, email')</p>
                <form method="POST" action="{{ route('toapp.admin.investor.invitations.import') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="csv" class="form-control mb-3" accept=".csv,text/csv" required>
                    <button class="btn btn-outline-primary" type="submit">@lang('Import & send')</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h3 class="card-title mb-0">@lang('Invitations')</h3>
        <form class="d-flex gap-2" method="GET">
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="@lang('Search')">
            <select class="form-select" name="status">
                <option value="">@lang('All statuses')</option>
                @foreach(['pending','resend_requested','used','expired','revoked'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
            <button class="btn btn-outline-secondary" type="submit">@lang('Filter')</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead>
            <tr>
                <th>@lang('Name')</th>
                <th>@lang('Email')</th>
                <th>@lang('Code')</th>
                <th>@lang('Status')</th>
                <th>@lang('Expires')</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($invitations as $invitation)
                <tr>
                    <td>{{ $invitation->name }}</td>
                    <td>{{ $invitation->email }}</td>
                    <td><code>{{ $invitation->code }}</code></td>
                    <td>
                        {{ __($invitation->statusLabel()) }}
                        @if($invitation->status === 'resend_requested')
                            <span class="badge bg-warning-lt">@lang('Needs resend')</span>
                        @endif
                    </td>
                    <td>{{ optional($invitation->expires_at)->format('M d, Y H:i') }}</td>
                    <td class="text-end text-nowrap">
                        @if(!in_array($invitation->status, ['used','revoked'], true))
                            <form class="d-inline" method="POST" action="{{ route('toapp.admin.investor.invitations.resend', $invitation) }}">
                                @csrf
                                <button class="btn btn-sm btn-primary" type="submit">@lang('Resend Code')</button>
                            </form>
                            <form class="d-inline" method="POST" action="{{ route('toapp.admin.investor.invitations.revoke', $invitation) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-danger" type="submit">@lang('Revoke')</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">@lang('No invitations yet.')</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($invitations->hasPages())
        <div class="card-footer">{{ $invitations->links() }}</div>
    @endif
</div>
@endsection
