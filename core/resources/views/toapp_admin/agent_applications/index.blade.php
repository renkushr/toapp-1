@extends('toapp_admin.layouts.app')

@section('content')
@php
    $selectedCode = strtoupper((string) ($selectedState->code ?? ''));
@endphp

@if(session('status'))
    <div class="alert alert-success">{{ session('status') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">@lang('Section State')</h3>
        <div class="card-actions">
            <span class="text-secondary small">@lang('Red = steps 1–3 · Green = step 5 accepted')</span>
        </div>
    </div>
    <div class="card-body">
        <div class="aa-state-grid">
            @foreach($states as $state)
                <a
                    href="{{ route('toapp.admin.agent_applications.index', array_merge(['state' => $state['code']], $listQuery)) }}"
                    class="aa-state-chip {{ $selectedCode === strtoupper($state['code']) ? 'is-active' : '' }}"
                >
                    <span class="aa-state-chip__code">{{ $state['code'] }}</span>
                    <span class="aa-state-chip__counts">
                        <span class="aa-badge aa-badge--red">{{ (int) $state['red'] }}</span>
                        <span class="aa-badge aa-badge--green">{{ (int) $state['green'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            @if($selectedState)
                {{ $selectedState->code }} — {{ $selectedState->name }}
            @else
                —
            @endif
            – @lang('Applicants')
            <span class="text-secondary">({{ $applications->count() }})</span>
        </h3>
        <div class="card-actions">
            <a href="{{ route('toapp.admin.agent_catalog.states') }}" class="btn btn-outline-secondary btn-sm">@lang('License states')</a>
        </div>
    </div>
    <form method="get" action="{{ route('toapp.admin.agent_applications.index') }}" class="aa-toolbar">
        <input type="hidden" name="state" value="{{ $selectedCode }}">
        <label>
            @lang('Sort')
            <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="oldest" @selected($sort === 'oldest')>@lang('Oldest to newest')</option>
                <option value="newest" @selected($sort === 'newest')>@lang('Newest to oldest')</option>
            </select>
        </label>
        <label>
            @lang('Status')
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        @if($resetOnly)
            <input type="hidden" name="reset" value="pending">
        @endif
        @php
            $resetQuery = array_merge(['state' => $selectedCode], $listQuery);
            if ($resetOnly) {
                unset($resetQuery['reset']);
            } else {
                $resetQuery['reset'] = 'pending';
            }
        @endphp
        @if($pendingResetCount > 0)
            <a href="{{ route('toapp.admin.agent_applications.index', $resetQuery) }}" class="aa-reset-flag is-pending">
                @lang('Pending password reset'): {{ $pendingResetCount }}
                <span>{{ $resetOnly ? __('Show all') : __('Show only these') }}</span>
            </a>
        @else
            <span class="aa-reset-flag is-clear">@lang('No pending password reset requests')</span>
        @endif
    </form>
    <div class="table-responsive">
        <table class="table table-vcenter card-table aa-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>@lang('Applicant Name')</th>
                    <th>1. @lang('Information')</th>
                    <th>2. @lang('Application Received')</th>
                    <th>3. @lang('Send Interview Invitation')</th>
                    <th>4. @lang('Applicant Response')</th>
                    <th>5. @lang('User')</th>
                    <th>6. @lang('Forgot Password')</th>
                </tr>
            </thead>
            <tbody>
                @forelse($applications as $i => $application)
                    @php
                        $progress = $application->boardProgress();
                        $agent = $application->applicant?->agent;
                        $pendingReset = $agent?->pendingPasswordResetRequest;
                    @endphp
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            <div class="fw-bold">{{ $application->displayName() }}</div>
                        </td>
                        <td>
                            <div class="aa-cell">
                                <span class="aa-mark aa-mark--ok" title="@lang('Complete')">✓</span>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="aaOpen('aaView{{ $application->id }}')">@lang('View')</button>
                            </div>
                        </td>
                        <td>
                            <span class="aa-mark aa-mark--ok" title="@lang('Under Review')">✓</span>
                        </td>
                        <td>
                            <div class="aa-cell">
                                @if($progress['invitation'])
                                    <span class="aa-mark aa-mark--ok" title="@lang('Sent')">✓</span>
                                @else
                                    <span class="aa-mark aa-mark--empty" title="@lang('Not yet')"></span>
                                @endif
                                @if($application->canScheduleInterview())
                                    <button
                                        type="button"
                                        class="btn btn-sm {{ $application->needsReschedule() ? 'btn-danger' : 'btn-outline-azure' }}"
                                        data-aa-schedule="{{ $application->id }}"
                                        data-date="{{ $application->interview_at?->timezone('America/Los_Angeles')->format('Y-m-d') }}"
                                        data-time="{{ $application->interview_at?->timezone('America/Los_Angeles')->format('H:i') }}"
                                        data-zoom="{{ $application->zoom_link }}"
                                        onclick="aaSchedule(this)"
                                    >@lang('Schedule')</button>
                                @endif
                                @if($progress['invitation'])
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('toapp.admin.agent_applications.chat', $application) }}">@lang('Chat')</a>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($progress['response'] === 'confirmed')
                                <span class="aa-mark aa-mark--ok" title="@lang('Confirmed')">✓</span>
                            @elseif($progress['response'] === 'declined')
                                <span class="aa-mark aa-mark--no" title="@lang('Declined')">✕</span>
                            @else
                                <span class="aa-mark aa-mark--empty" title="@lang('Not yet')"></span>
                            @endif
                        </td>
                        <td>
                            <div class="aa-cell">
                                @if($progress['account'])
                                    <span class="aa-mark aa-mark--ok">✓</span>
                                    @if($agent)
                                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('toapp.admin.agents.edit', $agent) }}">@lang('Open')</a>
                                    @endif
                                @elseif($application->canCreateAgentAccount())
                                    <button type="button" class="btn btn-sm btn-success" data-email="{{ $application->applicant?->email }}" onclick="aaUser({{ $application->id }}, this)">@lang('User')</button>
                                @else
                                    <span class="aa-mark aa-mark--empty" title="@lang('Not yet')"></span>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($agent)
                                <form method="post" action="{{ route('toapp.admin.agent_applications.password_reset', $application) }}" class="aa-cell" onsubmit="return confirm('@lang('Send a temporary password email to this agent?')')">
                                    @csrf
                                    @if($pendingReset)
                                        <span class="aa-mark aa-mark--warn" title="@lang('Pending request')">!</span>
                                    @else
                                        <span class="aa-mark aa-mark--empty" title="@lang('Not yet')"></span>
                                    @endif
                                    <button type="submit" class="btn btn-sm {{ $pendingReset ? 'btn-warning' : 'btn-outline-secondary' }}">@lang('Reset')</button>
                                </form>
                            @else
                                <span class="aa-mark aa-mark--empty" title="@lang('Not yet')"></span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-secondary py-4">
                            @if($status !== 'all' || $resetOnly)
                                @lang('No applicants match these filters.')
                            @else
                                @lang('No applicants for this state yet.')
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach($applications as $application)
    <div id="aaView{{ $application->id }}" class="aa-overlay" style="display:none;">
        <div class="aa-sheet" style="background:#ffffff;color:#0f172a;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="mb-0">{{ $application->displayName() }}</h3>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="aaClose('aaView{{ $application->id }}')">@lang('Close')</button>
            </div>
            @php
                $aaPhone = $application->displayValue($application->phone);
                $aaLicense = $application->displayLicenseNumber();
                $aaAddress = $application->displayAddress();
                $aaLanguages = $application->languages->pluck('name')->filter(fn ($name) => ! $application->isNotApplicable($name))->implode(', ');
            @endphp
            <div class="datagrid">
                <div class="datagrid-item"><div class="datagrid-title">@lang('Email')</div><div class="datagrid-content">{{ $application->applicant?->email ?: '—' }}</div></div>
                @if($aaPhone)
                    <div class="datagrid-item"><div class="datagrid-title">@lang('Phone')</div><div class="datagrid-content">{{ $aaPhone }}</div></div>
                @endif
                <div class="datagrid-item"><div class="datagrid-title">@lang('Date of birth')</div><div class="datagrid-content">{{ optional($application->date_of_birth)->format('Y-m-d') ?: '—' }}</div></div>
                <div class="datagrid-item"><div class="datagrid-title">@lang('Primary state')</div><div class="datagrid-content">{{ $application->primaryLicenseState ? $application->primaryLicenseState->code.' — '.$application->primaryLicenseState->name : '—' }}</div></div>
                @if($aaLicense)
                    <div class="datagrid-item"><div class="datagrid-title">@lang('License number')</div><div class="datagrid-content"><code>{{ $aaLicense }}</code></div></div>
                @endif
                <div class="datagrid-item"><div class="datagrid-title">@lang('License expiry')</div><div class="datagrid-content">{{ optional($application->license_expiry)->format('Y-m-d') ?: '—' }}</div></div>
                @if($aaLanguages !== '')
                    <div class="datagrid-item"><div class="datagrid-title">@lang('Languages')</div><div class="datagrid-content">{{ $aaLanguages }}</div></div>
                @endif
                <div class="datagrid-item"><div class="datagrid-title">@lang('Status')</div><div class="datagrid-content">{{ $application->statusLabel() }}</div></div>
            </div>
            @if($aaAddress)
                <div class="mt-3"><div class="text-secondary text-uppercase fw-bold" style="font-size:11px;">@lang('Address')</div><div style="white-space:pre-line;">{{ $aaAddress }}</div></div>
            @endif
            <div class="mt-3"><div class="text-secondary text-uppercase fw-bold" style="font-size:11px;">@lang('All license states')</div><div>{{ $application->licenseStates->map(fn ($s) => $s->code.' — '.$s->name)->implode(', ') ?: '—' }}</div></div>
            <div class="mt-3">
                <div class="text-secondary text-uppercase fw-bold" style="font-size:11px;">@lang('Attachments')</div>
                <ul class="mb-0">
                    @forelse($application->files as $file)
                        <li><a href="{{ $file->url() }}" target="_blank" rel="noopener">{{ $file->original_name }}</a></li>
                    @empty
                        <li class="text-secondary">@lang('No files.')</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endforeach

{{-- Schedule modal --}}
<div class="aa-overlay" id="aaScheduleModal" style="display:none;background:rgba(15,23,42,.55);">
    <form method="post" class="aa-sheet aa-sheet--narrow" id="aaScheduleForm" style="background:#ffffff;color:#0f172a;">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">@lang('Send Interview Invitation')</h3>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="aaClose('aaScheduleModal')">@lang('Close')</button>
        </div>
        <div class="mb-3">
            <label class="form-label">@lang('Interview date')</label>
            <input type="date" name="interview_date" id="aaInterviewDate" class="form-control" required min="{{ now('America/Los_Angeles')->format('Y-m-d') }}">
        </div>
        <div class="mb-3">
            <label class="form-label">@lang('Interview time') <span class="text-secondary">@lang('(Los Angeles)')</span></label>
            <input type="time" name="interview_time" id="aaInterviewTime" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">@lang('Zoom link') <span class="text-secondary">@lang('(optional)')</span></label>
            <input type="url" name="zoom_link" id="aaInterviewZoom" class="form-control" placeholder="https://zoom.us/j/...">
        </div>
        <p class="text-secondary">@lang('Times are Pacific Time (Los Angeles). The invitation still includes this applicant’s personal chat link. Add a Zoom link only if you want one in the email.')</p>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" onclick="aaClose('aaScheduleModal')">@lang('Cancel')</button>
            <button type="submit" class="btn btn-primary">@lang('Send Invitation')</button>
        </div>
    </form>
</div>

{{-- Create user modal --}}
<div class="aa-overlay" id="aaUserModal" style="display:none;background:rgba(15,23,42,.55);">
    <form method="post" class="aa-sheet aa-sheet--narrow" id="aaUserForm" style="background:#ffffff;color:#0f172a;">
        @csrf
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">@lang('Create Agent account')</h3>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="aaClose('aaUserModal')">@lang('Close')</button>
        </div>
        <p class="text-secondary">@lang('Creates the agent login, emails a temporary password, and requires a password change on first login.')</p>
        <div class="mb-3">
            <label class="form-label">@lang('Fee %')</label>
            <input type="number" step="0.01" min="0" max="100" name="fee_percent" class="form-control" value="0">
        </div>
        <div class="mb-3">
            <label class="form-label">@lang('Email')</label>
            <input type="email" id="aaUserEmail" class="form-control" readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">@lang('Temporary password')</label>
            <div class="d-flex gap-2">
                <input type="text" name="temporary_password" id="aaUserPassword" class="form-control" readonly required>
                <button type="button" class="btn btn-outline-primary" onclick="aaFillPassword()">@lang('Generate')</button>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" onclick="aaClose('aaUserModal')">@lang('Cancel')</button>
            <button type="submit" class="btn btn-success">@lang('Create User')</button>
        </div>
    </form>
</div>
<script>
function aaOpen(id) {
    var el = document.getElementById(id);
    if (!el) return;
    if (el.parentNode !== document.body) document.body.appendChild(el);
    el.style.display = 'block';
}
function aaClose(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = 'none';
}
function aaSchedule(btn) {
    var form = document.getElementById('aaScheduleForm');
    if (!form) return;
    form.action = @json(url('/adto-app/agent-applications')) + '/' + btn.getAttribute('data-aa-schedule') + '/schedule-interview';
    var date = document.getElementById('aaInterviewDate');
    var time = document.getElementById('aaInterviewTime');
    if (date) date.value = btn.getAttribute('data-date') || '';
    if (time) time.value = btn.getAttribute('data-time') || '';
    var zoom = document.getElementById('aaInterviewZoom');
    if (zoom) zoom.value = btn.getAttribute('data-zoom') || '';
    aaOpen('aaScheduleModal');
}
function aaPassword() {
    var alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    var bytes = new Uint32Array(12);
    crypto.getRandomValues(bytes);
    var out = '';
    for (var i = 0; i < bytes.length; i++) out += alphabet[bytes[i] % alphabet.length];
    return out;
}
function aaFillPassword() {
    var field = document.getElementById('aaUserPassword');
    if (field) field.value = aaPassword();
}
function aaUser(id, btn) {
    var form = document.getElementById('aaUserForm');
    if (!form) return;
    form.action = @json(url('/adto-app/agent-applications')) + '/' + id + '/approve';
    var email = document.getElementById('aaUserEmail');
    if (email) email.value = btn.getAttribute('data-email') || '';
    aaFillPassword();
    aaOpen('aaUserModal');
}
</script>
@endsection

@push('styles')
<style>
    .aa-state-grid {
        display: grid;
        grid-template-columns: repeat(10, minmax(0, 1fr));
        gap: 8px;
    }
    .aa-state-chip {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-height: 64px;
        border-radius: 12px;
        border: 1px solid rgba(15,23,42,.1);
        background: #fff;
        text-decoration: none;
        color: #0f172a;
        font-weight: 700;
        padding: 8px 6px 10px;
    }
    .aa-state-chip__counts { display: flex; gap: 4px; }
    @media (max-width: 991.98px) {
        .aa-state-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    }
    .aa-state-chip:hover { background: #f8fafc; text-decoration: none; }
    .aa-state-chip.is-active {
        border-color: #2563eb;
        background: #eff6ff;
        box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        color: #1d4ed8;
    }
    .aa-badge {
        min-width: 20px;
        height: 20px;
        border-radius: 999px;
        color: #fff;
        font-size: 11px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 5px;
        line-height: 1;
    }
    .aa-badge--red { background: #ef4444; }
    .aa-badge--green { background: #22c55e; }
    .aa-overlay { position: fixed; inset: 0; z-index: 4000; overflow: auto; background: rgba(15,23,42,.55); padding: 24px 12px; }
    .aa-sheet { max-width: 760px; margin: 32px auto; background: #ffffff; color: #0f172a; border-radius: 16px; padding: 20px; box-shadow: 0 20px 50px rgba(15,23,42,.25); }
    .aa-sheet--narrow { max-width: 520px; }
    .aa-modal { display: none; position: fixed; inset: 0; z-index: 4000; overflow: auto; background: rgba(15,23,42,.5); padding: 24px 12px; }
    .aa-modal.is-open { display: block !important; }
    .aa-modal .modal-dialog { margin: 2rem auto; max-width: 520px; }
    .aa-table { table-layout: fixed; width: 100%; min-width: 980px; }
    .aa-table th,
    .aa-table td { text-align: center; vertical-align: middle; }
    .aa-table thead th {
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
        letter-spacing: 0;
        text-transform: none;
        font-size: 12px;
        line-height: 1.35;
        vertical-align: bottom;
        padding: 12px 8px;
    }
    .aa-table th:nth-child(1),
    .aa-table td:nth-child(1) { width: 48px; }
    .aa-table th:nth-child(2),
    .aa-table td:nth-child(2) { width: 16%; text-align: left; }
    .aa-table th:nth-child(n+3) { width: 14%; }
    .aa-cell { display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; }
    .aa-mark {
        width: 25px;
        height: 25px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 25px;
        font-size: 13px;
        font-weight: 800;
        line-height: 1;
        box-sizing: border-box;
    }
    .aa-mark--ok { background: #dcfce7; color: #15803d; border: 2px solid #22c55e; }
    .aa-mark--no { background: #fee2e2; color: #b91c1c; border: 2px solid #ef4444; }
    .aa-mark--warn { background: #fef3c7; color: #b45309; border: 2px solid #f59e0b; }
    .aa-mark--empty {
        background: #fff;
        border: 2px solid #94a3b8;
    }
    .aa-toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 12px 16px;
        align-items: flex-end;
        padding: 12px 16px;
        border-bottom: 1px solid rgba(15, 23, 42, .08);
        background: #f8fafc;
    }
    .aa-toolbar label {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 180px;
        margin: 0;
        font-size: 12px;
        font-weight: 700;
        color: #475569;
    }
    .aa-reset-flag {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 36px;
        margin-left: auto;
        padding: 6px 12px;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    .aa-reset-flag span { font-weight: 600; text-decoration: underline; }
    .aa-reset-flag.is-pending { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .aa-reset-flag.is-clear { background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
    .aa-reset-flag:hover { text-decoration: none; filter: brightness(.98); }
    @media (max-width: 767.98px) {
        .aa-reset-flag { margin-left: 0; width: 100%; justify-content: space-between; }
        .aa-toolbar label { min-width: 0; flex: 1 1 140px; }
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = @json(url('/adto-app/agent-applications'));
    const labels = {
        loading: @json(__('Loading…')),
        failed: @json(__('Could not load application.')),
        noFiles: @json(__('No files.')),
        name: @json(__('Name')),
        email: @json(__('Email')),
        phone: @json(__('Phone')),
        dob: @json(__('Date of birth')),
        primary: @json(__('Primary state')),
        license: @json(__('License number')),
        expiry: @json(__('License expiry')),
        languages: @json(__('Languages')),
        address: @json(__('Address')),
        states: @json(__('All license states')),
        files: @json(__('Attachments'))
    };

    function openModal(id) {
        document.querySelectorAll('.aa-modal.is-open').forEach(function (el) { el.classList.remove('is-open'); });
        const el = document.getElementById(id);
        if (el) el.classList.add('is-open');
    }
    function closeModal(el) {
        const modal = el.closest('.aa-modal');
        if (modal) modal.classList.remove('is-open');
    }
    document.querySelectorAll('.aa-modal [data-bs-dismiss="modal"]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.preventDefault();
            closeModal(btn);
        });
    });
    document.querySelectorAll('.aa-modal').forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) modal.classList.remove('is-open');
        });
    });

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    document.querySelectorAll('[data-aa-schedule]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.preventDefault();
            const id = btn.getAttribute('data-aa-schedule');
            document.getElementById('aaScheduleForm').action = baseUrl + '/' + id + '/schedule-interview';
            document.getElementById('aaInterviewDate').value = btn.getAttribute('data-date') || '';
            document.getElementById('aaInterviewTime').value = btn.getAttribute('data-time') || '';
            openModal('aaScheduleModal');
        });
    });

    document.querySelectorAll('[data-aa-user]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.preventDefault();
            const id = btn.getAttribute('data-aa-user');
            document.getElementById('aaUserForm').action = baseUrl + '/' + id + '/approve';
            openModal('aaUserModal');
        });
    });
});
</script>
@endpush
