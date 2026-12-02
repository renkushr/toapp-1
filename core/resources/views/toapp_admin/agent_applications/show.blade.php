@extends('toapp_admin.layouts.app')

@section('content')
@php
    $steps = $application->flowSteps();
    $flowStatus = $application->flowStatus();
@endphp
<div class="row row-cards">
    <div class="col-12">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">@lang('Application flow')</h3>
                <div class="card-actions">
                    <span class="badge bg-blue-lt">{{ $application->statusLabel() }}</span>
                </div>
            </div>
            <div class="card-body">
                <ol class="agent-flow-steps">
                    @foreach($steps as $step)
                        <li class="agent-flow-step agent-flow-step--{{ $step['state'] }}">
                            <span class="agent-flow-step__dot" aria-hidden="true"></span>
                            <span class="agent-flow-step__label">{{ $step['label'] }}</span>
                            @if($step['state'] === 'later')
                                <span class="agent-flow-step__hint">@lang('Later')</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
                @if($application->interview_at)
                    <div class="mt-3 text-secondary">
                        @lang('Scheduled interview'):
                        <strong>{{ $application->interview_at->timezone(config('app.timezone'))->format('D, M j, Y · g:i A') }}</strong>
                        @if($application->interview_sent_at)
                            · @lang('Sent') {{ $application->interview_sent_at->diffForHumans() }}
                        @endif
                        @if($application->interview_confirmed_at)
                            · @lang('Confirmed') {{ $application->interview_confirmed_at->diffForHumans() }}
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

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
                @if(session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @if($application->isRejected())
                    <div class="alert alert-danger mb-0">
                        @lang('Rejected')
                        @if($application->rejection_reason)
                            <div class="mt-1">{{ $application->rejection_reason }}</div>
                        @endif
                    </div>
                @elseif($application->isTerminalApproved())
                    <div class="alert alert-success mb-0">
                        @lang('Approved')
                        @if($application->applicant?->agent_id)
                            <div class="mt-2">
                                <a href="{{ route('toapp.admin.agents.edit', $application->applicant->agent_id) }}">@lang('Open agent')</a>
                            </div>
                        @endif
                    </div>
                @else
                    @if($application->canConfirmInformation())
                        <form method="post" action="{{ route('toapp.admin.agent_applications.confirm_information', $application) }}" class="mb-3" onsubmit="return confirm('@lang('Confirm that the team received this information and email the applicant?')')">
                            @csrf
                            <button type="submit" class="btn btn-primary w-100">@lang('Confirm information')</button>
                            <div class="form-hint mt-2">@lang('Moves to Confirm information and emails the applicant from agents@to-app.com.')</div>
                        </form>
                        <hr>
                    @endif

                    @if($application->canScheduleInterview())
                        <form method="post" action="{{ route('toapp.admin.agent_applications.schedule_interview', $application) }}" class="mb-3">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">@lang('Interview date')</label>
                                <input type="date" name="interview_date" class="form-control" value="{{ old('interview_date', $application->interview_at?->timezone(config('app.timezone'))->format('Y-m-d')) }}" required min="{{ now()->format('Y-m-d') }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">@lang('Interview time')</label>
                                <input type="time" name="interview_time" class="form-control" value="{{ old('interview_time', $application->interview_at?->timezone(config('app.timezone'))->format('H:i')) }}" required>
                            </div>
                            <button type="submit" class="btn btn-azure w-100">@lang('Sent') — @lang('Send interview schedule')</button>
                            <div class="form-hint mt-2">@lang('Emails date/time + confirm link from agents@to-app.com. You can resend a new schedule anytime while Unconfirmed.')</div>
                        </form>
                        <hr>
                    @elseif($flowStatus === \App\Models\AgentApplication::STATUS_REGISTERED)
                        <div class="alert alert-info">@lang('Confirm information first to unlock interview scheduling.')</div>
                    @endif

                    @if($flowStatus === \App\Models\AgentApplication::STATUS_INTERVIEW_CONFIRMED)
                        <div class="alert alert-success">
                            @lang('Interview confirmed by applicant.')
                            <div class="form-hint mt-1 mb-0">@lang('Agent confirmed (create account) comes later — marked on the flow above.')</div>
                        </div>
                        <hr>
                    @endif

                    <form method="post" action="{{ route('toapp.admin.agent_applications.approve', $application) }}" class="mb-3" onsubmit="return confirm('@lang('Approve and create Agent account? (Temporary — full Agent confirmed step comes later)')')">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label">@lang('Fee %')</label>
                            <input type="number" step="0.01" min="0" max="100" name="fee_percent" class="form-control" value="{{ old('fee_percent', 0) }}">
                        </div>
                        <button type="submit" class="btn btn-success w-100">@lang('Approve (legacy)')</button>
                        <div class="form-hint mt-2">@lang('Creates an Agent account now. Prefer waiting for the Agent confirmed step later.')</div>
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
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .agent-flow-steps {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
    }
    .agent-flow-step {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 8px;
        padding: 12px;
        border-radius: 14px;
        border: 1px solid rgba(15, 23, 42, .08);
        background: #f8fafc;
        min-height: 88px;
    }
    .agent-flow-step__dot {
        width: 12px;
        height: 12px;
        border-radius: 999px;
        background: #cbd5e1;
    }
    .agent-flow-step__label {
        font-size: 13px;
        font-weight: 700;
        line-height: 1.35;
        color: #334155;
    }
    .agent-flow-step__hint {
        font-size: 11px;
        font-weight: 600;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .agent-flow-step--done {
        background: #ecfdf5;
        border-color: rgba(16, 185, 129, .25);
    }
    .agent-flow-step--done .agent-flow-step__dot { background: #10b981; }
    .agent-flow-step--current {
        background: #eff6ff;
        border-color: rgba(37, 99, 235, .35);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
    }
    .agent-flow-step--current .agent-flow-step__dot { background: #2563eb; }
    .agent-flow-step--later {
        opacity: .72;
        border-style: dashed;
    }
    @media (max-width: 991px) {
        .agent-flow-steps { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 575px) {
        .agent-flow-steps { grid-template-columns: 1fr; }
    }
</style>
@endpush
