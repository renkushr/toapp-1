@extends('toapp_admin.layouts.app')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">@lang('Agent Applications')</h3>
        <div class="card-actions">
            <a href="{{ route('toapp.admin.agent_catalog.states') }}" class="btn btn-outline-secondary btn-sm">@lang('License states')</a>
            <a href="{{ route('toapp.admin.agent_catalog.languages') }}" class="btn btn-outline-secondary btn-sm">@lang('Languages')</a>
        </div>
    </div>
    <div class="card-body border-bottom">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label">@lang('Search')</label>
                <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="@lang('Name, email, license, phone')">
            </div>
            <div class="col-md-3">
                <label class="form-label">@lang('Status')</label>
                <select name="status" class="form-select">
                    <option value="">@lang('All')</option>
                    @foreach([
                        'registered' => 'Registered',
                        'confirm_information' => 'Confirm information',
                        'interview_confirmation' => 'Interview confirmation',
                        'interview_confirmed' => 'Interview confirmed',
                        'unconfirmed' => 'Unconfirmed',
                        'agent_confirmed' => 'Agent confirmed',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ] as $s => $label)
                        <option value="{{ $s }}" @selected($status === $s)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100" type="submit">@lang('Filter')</button>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead>
                <tr>
                    <th>@lang('Applicant')</th>
                    <th>@lang('License')</th>
                    <th>@lang('States')</th>
                    <th>@lang('Languages')</th>
                    <th>@lang('Status')</th>
                    <th>@lang('Submitted')</th>
                    <th class="w-1"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $application)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $application->fullName() }}</div>
                            <div class="text-secondary">{{ $application->applicant?->email }}</div>
                        </td>
                        <td><code>{{ $application->license_number }}</code></td>
                        <td class="text-secondary">{{ $application->licenseStates->pluck('code')->implode(', ') ?: '—' }}</td>
                        <td class="text-secondary">{{ $application->languages->pluck('name')->implode(', ') ?: '—' }}</td>
                        <td>
                            @php
                                $badge = match($application->flowStatus()) {
                                    'agent_confirmed', 'approved', 'interview_confirmed' => 'bg-success-lt',
                                    'rejected' => 'bg-danger-lt',
                                    'interview_confirmation', 'unconfirmed' => 'bg-azure-lt',
                                    'confirm_information' => 'bg-blue-lt',
                                    default => 'bg-warning-lt',
                                };
                            @endphp
                            <span class="badge {{ $badge }}">{{ $application->statusLabel() }}</span>
                        </td>
                        <td class="text-secondary">{{ optional($application->created_at)->format('M d, Y') }}</td>
                        <td class="text-nowrap">
                            <a href="{{ route('toapp.admin.agent_applications.show', $application) }}" class="btn btn-sm">@lang('View')</a>
                            <a href="{{ route('toapp.admin.agent_applications.chat', $application) }}" class="btn btn-sm btn-primary">@lang('Chat')</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-4">@lang('No applications yet.')</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($applications->hasPages())
        <div class="card-footer">{{ $applications->links() }}</div>
    @endif
</div>
@endsection
