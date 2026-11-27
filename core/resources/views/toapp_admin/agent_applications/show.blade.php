@extends('toapp_admin.layouts.app')

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $application->fullName() }}</h3>
                <div class="card-actions d-flex gap-2">
                    <a href="{{ route('toapp.admin.agent_applications.index') }}" class="btn btn-outline-secondary btn-sm">@lang('Back')</a>
                    <a href="{{ route('toapp.admin.agent_applications.chat', $application) }}" class="btn btn-primary btn-sm">@lang('Interview chat')</a>
                </div>
            </div>
            <div class="card-body">
                <div class="datagrid">
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Email')</div>
                        <div class="datagrid-content">{{ $application->applicant?->email }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Phone')</div>
                        <div class="datagrid-content">{{ $application->phone }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Date of birth')</div>
                        <div class="datagrid-content">{{ optional($application->date_of_birth)->format('Y-m-d') }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('License number')</div>
                        <div class="datagrid-content"><code>{{ $application->license_number }}</code></div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('License expiry')</div>
                        <div class="datagrid-content">{{ optional($application->license_expiry)->format('Y-m-d') }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Status')</div>
                        <div class="datagrid-content">{{ $application->statusLabel() }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('License states')</div>
                        <div class="datagrid-content">{{ $application->licenseStates->map(fn ($s) => $s->code.' — '.$s->name)->implode(', ') ?: '—' }}</div>
                    </div>
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Languages')</div>
                        <div class="datagrid-content">{{ $application->languages->pluck('name')->implode(', ') ?: '—' }}</div>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="text-secondary text-uppercase fw-bold" style="font-size:11px;">@lang('Address')</div>
                    <div>{{ $application->address }}</div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title">@lang('License attachments')</h3></div>
            <div class="list-group list-group-flush">
                @forelse($application->files as $file)
                    <a class="list-group-item list-group-item-action" href="{{ $file->url() }}" target="_blank" rel="noopener">
                        {{ $file->original_name }}
                        <span class="text-secondary ms-2">{{ number_format($file->size / 1024, 1) }} KB</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">@lang('No files.')</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">@lang('Actions')</h3></div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @if(!in_array($application->status, ['rejected', 'approved'], true))
                    <form method="post" action="{{ route('toapp.admin.agent_applications.approve', $application) }}" class="mb-3" onsubmit="return confirm('@lang('Approve and create Agent account?')')">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">@lang('Fee %')</label>
                            <input type="number" step="0.01" min="0" max="100" name="fee_percent" class="form-control" value="{{ old('fee_percent', 0) }}">
                        </div>
                        <button type="submit" class="btn btn-success w-100">@lang('Approve')</button>
                        <div class="form-hint mt-2">@lang('Creates an Agent account with the same email/password. Set ZIP coverage on the agent edit page next.')</div>
                    </form>

                    <hr>

                    <form method="post" action="{{ route('toapp.admin.agent_applications.reject', $application) }}" onsubmit="return confirm('@lang('Reject this application? This email cannot apply again.')')">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">@lang('Rejection reason')</label>
                            <textarea name="rejection_reason" class="form-control" rows="3">{{ old('rejection_reason') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-danger w-100">@lang('Reject')</button>
                    </form>
                @elseif($application->status === 'rejected')
                    <div class="alert alert-danger mb-0">
                        @lang('Rejected')
                        @if($application->rejection_reason)
                            <div class="mt-1">{{ $application->rejection_reason }}</div>
                        @endif
                    </div>
                @else
                    <div class="alert alert-success mb-0">
                        @lang('Approved')
                        @if($application->applicant?->agent_id)
                            <div class="mt-2">
                                <a href="{{ route('toapp.admin.agents.edit', $application->applicant->agent_id) }}">@lang('Open agent')</a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
