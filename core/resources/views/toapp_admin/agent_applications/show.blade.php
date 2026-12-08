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
                    <a href="{{ route('toapp.admin.agent_applications.index', ['state' => $application->primaryLicenseState?->code]) }}" class="btn btn-outline-secondary btn-sm">@lang('Back to board')</a>
                </div>
            </div>
            <div class="card-body">
                <ol class="agent-flow-steps">
                    @foreach($steps as $step)
                        <li class="agent-flow-step agent-flow-step--{{ $step['state'] }}">
                            <span class="agent-flow-step__dot" aria-hidden="true"></span>
                            <span class="agent-flow-step__label">{{ $step['label'] }}</span>
                        </li>
                    @endforeach
                </ol>
                @if($application->interview_at)
                    <div class="mt-3 text-secondary">
                        @lang('Scheduled interview'):
                        <strong>{{ $application->interview_at->timezone('America/Los_Angeles')->format('D, M j, Y · g:i A') }} PT</strong>
                        · @lang('To-App interview chat')
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $application->displayName() }}</h3>
            </div>
            <div class="card-body">
                <div class="datagrid">
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Email')</div>
                        <div class="datagrid-content">{{ $application->applicant?->email }}</div>
                    </div>
                    @if($application->displayValue($application->phone))
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Phone')</div>
                        <div class="datagrid-content">{{ $application->displayValue($application->phone) }}</div>
                    </div>
                    @endif
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('Primary state')</div>
                        <div class="datagrid-content">{{ $application->primaryLicenseState ? $application->primaryLicenseState->code.' — '.$application->primaryLicenseState->name : '—' }}</div>
                    </div>
                    @if($application->displayLicenseNumber())
                    <div class="datagrid-item">
                        <div class="datagrid-title">@lang('License number')</div>
                        <div class="datagrid-content"><code>{{ $application->displayLicenseNumber() }}</code></div>
                    </div>
                    @endif
                </div>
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
                    <div class="alert alert-danger mb-0">@lang('Rejected')</div>
                @elseif($application->isTerminalApproved())
                    <div class="alert alert-success mb-0">@lang('Agent confirmed')</div>
                @else
                    @if($application->canScheduleInterview())
                        <form method="post" action="{{ route('toapp.admin.agent_applications.schedule_interview', $application) }}" class="mb-3">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">@lang('Interview date')</label>
                                <input type="date" name="interview_date" class="form-control" value="{{ old('interview_date', $application->interview_at?->timezone('America/Los_Angeles')->format('Y-m-d')) }}" required min="{{ now('America/Los_Angeles')->format('Y-m-d') }}">
                            </div>
                            <div class="mb-2">
                                <label class="form-label">@lang('Interview time') <span class="text-secondary">@lang('(Los Angeles)')</span></label>
                                <input type="time" name="interview_time" class="form-control" value="{{ old('interview_time', $application->interview_at?->timezone('America/Los_Angeles')->format('H:i')) }}" required>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">@lang('Zoom link') <span class="text-secondary">@lang('(optional)')</span></label>
                                <input type="url" name="zoom_link" class="form-control" value="{{ old('zoom_link', $application->zoom_link) }}" placeholder="https://zoom.us/j/...">
                            </div>
                            <p class="text-secondary">@lang('Times are Pacific Time (Los Angeles). Zoom is included in the email only when you fill it in.')</p>
                            <button type="submit" class="btn {{ $application->needsReschedule() ? 'btn-danger' : 'btn-azure' }} w-100">@lang('Send Invitation')</button>
                        </form>
                    @endif

                    @if($application->canCreateAgentAccount())
                        <form method="post" action="{{ route('toapp.admin.agent_applications.approve', $application) }}" class="mb-3" onsubmit="return confirm('@lang('Create Agent account and email temporary password?')')">
                            @csrf
                            <div class="mb-2">
                                <label class="form-label">@lang('Fee %')</label>
                                <input type="number" step="0.01" min="0" max="100" name="fee_percent" class="form-control" value="{{ old('fee_percent', 0) }}">
                            </div>
                            <button type="submit" class="btn btn-success w-100">@lang('Create User')</button>
                        </form>
                    @endif

                    <form method="post" action="{{ route('toapp.admin.agent_applications.reject', $application) }}" onsubmit="return confirm('@lang('Reject this application?')')">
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
    .agent-flow-steps { list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:10px; }
    .agent-flow-step { display:flex; flex-direction:column; gap:8px; padding:12px; border-radius:14px; border:1px solid rgba(15,23,42,.08); background:#f8fafc; min-height:72px; }
    .agent-flow-step__dot { width:12px; height:12px; border-radius:999px; background:#cbd5e1; }
    .agent-flow-step__label { font-size:13px; font-weight:700; color:#334155; }
    .agent-flow-step--done { background:#ecfdf5; border-color:rgba(16,185,129,.25); }
    .agent-flow-step--done .agent-flow-step__dot { background:#10b981; }
    .agent-flow-step--current { background:#eff6ff; border-color:rgba(37,99,235,.35); }
    .agent-flow-step--current .agent-flow-step__dot { background:#2563eb; }
    @media (max-width:991px){ .agent-flow-steps{ grid-template-columns:1fr 1fr; } }
</style>
@endpush
