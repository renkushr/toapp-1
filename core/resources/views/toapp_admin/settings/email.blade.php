@extends('toapp_admin.layouts.app')

@section('content')
@php
    $method = old('email_method', $mail->name ?? 'smtp');
@endphp

<div class="row row-cards">
    <div class="col-12">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('toapp.admin.settings.edit') }}" class="btn btn-outline-secondary">@lang('Core settings')</a>
            <a href="{{ route('toapp.admin.settings.email') }}" class="btn btn-primary">@lang('Email / SMTP')</a>
        </div>
    </div>

    <div class="col-lg-8">
        <form method="POST" action="{{ route('toapp.admin.settings.email.update') }}" class="row g-3" id="emailSettingsForm">
            @csrf
            @method('PUT')

            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title mb-0">@lang('User / system email')</h3>
                            <div class="text-secondary">@lang('OTP, password reset, and general app emails (to-app.com users).')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">@lang('Email from address')</label>
                                <input type="email" name="email_from" class="form-control" value="{{ old('email_from', $settings->email_from) }}" placeholder="info@to-app.com">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">@lang('Sender name')</label>
                                <input type="text" name="email_from_name" class="form-control" value="{{ old('email_from_name', $settings->email_from_name) }}" placeholder="To-App">
                            </div>

                            <div class="col-12">
                                <label class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="en" value="1" @checked(old('en', $settings->en))>
                                    <span class="form-check-label">@lang('Enable email sending')</span>
                                </label>
                            </div>

                            <div class="col-12">
                                <label class="form-label">@lang('Send method')</label>
                                <select name="email_method" id="emailMethod" class="form-select">
                                    <option value="php" @selected($method === 'php')>@lang('PHP Mail')</option>
                                    <option value="smtp" @selected($method === 'smtp')>@lang('SMTP (Gmail / Resend / others)')</option>
                                    <option value="ses" @selected($method === 'ses')>@lang('Amazon SES API (HTTPS)')</option>
                                    <option value="sendgrid" @selected($method === 'sendgrid')>@lang('SendGrid API')</option>
                                    <option value="mailjet" @selected($method === 'mailjet')>@lang('Mailjet API')</option>
                                </select>
                            </div>

                            <div class="col-12 email-panel" data-panel="ses" @if($method !== 'ses') hidden @endif>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">@lang('Region')</label>
                                        <input type="text" name="region" class="form-control" value="{{ old('region', $mail->region ?? 'ap-southeast-2') }}" placeholder="ap-southeast-2">
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label">@lang('Access key ID')</label>
                                        <input type="text" name="access_key" class="form-control" value="{{ old('access_key', $mail->access_key ?? '') }}" placeholder="AKIA..." autocomplete="off">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">@lang('Secret access key')</label>
                                        <input type="password" name="secret_key" class="form-control" value="{{ old('secret_key', $mail->secret_key ?? '') }}" placeholder="@lang('IAM secret access key')" autocomplete="new-password">
                                        <div class="form-hint">@lang('Uses HTTPS (port 443). Do not paste SES SMTP password here — create an IAM Access Key.')</div>
                                    </div>
                                    @if(!empty($sesStatus))
                                        <div class="col-12">
                                            @if(!empty($sesStatus['sandbox']))
                                                <div class="alert alert-warning mb-0">
                                                    <strong>@lang('SES sandbox mode')</strong>
                                                    <div class="mt-1">@lang('Sending is limited to verified recipients only (quota ~200/day). Request production access in AWS SES Console before OTP can reach real users.')</div>
                                                    <div class="mt-2 small">
                                                        @lang('Region'): {{ $sesStatus['region'] ?? '-' }}
                                                        · @lang('24h quota'): {{ $sesStatus['max_24h'] ?? '-' }}
                                                        · @lang('Verified domains'): {{ implode(', ', $sesStatus['domains'] ?? []) ?: '-' }}
                                                    </div>
                                                </div>
                                            @elseif(!empty($sesStatus['ok']))
                                                <div class="alert alert-success mb-0">
                                                    <strong>@lang('SES production-ready')</strong>
                                                    <div class="mt-1 small">
                                                        @lang('Region'): {{ $sesStatus['region'] ?? '-' }}
                                                        · @lang('24h quota'): {{ $sesStatus['max_24h'] ?? '-' }}
                                                        · @lang('Sent 24h'): {{ $sesStatus['sent_24h'] ?? '-' }}
                                                    </div>
                                                </div>
                                            @elseif(!empty($sesStatus['error']))
                                                <div class="alert alert-danger mb-0">
                                                    <strong>@lang('Could not read SES status')</strong>
                                                    <div class="mt-1 small">{{ $sesStatus['error'] }}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="col-12 email-panel" data-panel="smtp" @if($method !== 'smtp') hidden @endif>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">@lang('Host')</label>
                                        <input type="text" name="host" class="form-control" value="{{ old('host', $mail->host ?? 'smtp.gmail.com') }}" placeholder="smtp.gmail.com">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">@lang('Port')</label>
                                        <input type="text" name="port" class="form-control" value="{{ old('port', $mail->port ?? '587') }}" placeholder="587">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">@lang('Encryption')</label>
                                        <select name="enc" class="form-select">
                                            <option value="tls" @selected(old('enc', $mail->enc ?? 'tls') === 'tls')>@lang('TLS')</option>
                                            <option value="ssl" @selected(old('enc', $mail->enc ?? '') === 'ssl')>@lang('SSL')</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">@lang('Username')</label>
                                        <input type="text" name="username" class="form-control" value="{{ old('username', $mail->username ?? '') }}" placeholder="you@gmail.com" autocomplete="username">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">@lang('Password / App Password')</label>
                                        <input type="password" name="password" class="form-control" value="{{ old('password', $mail->password ?? '') }}" placeholder="@lang('16-character app password')" autocomplete="new-password">
                                        <div class="form-hint">{!! __('Gmail App Password is exactly 16 letters (e.g. <code>abcdefghijklmnop</code>). Do not use your normal Gmail password.') !!}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 email-panel" data-panel="sendgrid" @if($method !== 'sendgrid') hidden @endif>
                                <label class="form-label">@lang('SendGrid App Key')</label>
                                <input type="text" name="appkey" class="form-control" value="{{ old('appkey', $mail->appkey ?? '') }}">
                            </div>

                            <div class="col-12 email-panel" data-panel="mailjet" @if($method !== 'mailjet') hidden @endif>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">@lang('Public key')</label>
                                        <input type="text" name="public_key" class="form-control" value="{{ old('public_key', $mail->public_key ?? '') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">@lang('Secret key')</label>
                                        <input type="text" name="secret_key" class="form-control" value="{{ old('secret_key', $mail->secret_key ?? '') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title mb-0">@lang('Agent email')</h3>
                            <div class="text-secondary">@lang('Apply / interview / agent credentials — always separate from user/system From.')</div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">@lang('Agent from address')</label>
                                <input type="email" name="agent_email_from" class="form-control" value="{{ old('agent_email_from', $agentEmailFrom) }}" placeholder="agents@to-app.com" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">@lang('Agent sender name')</label>
                                <input type="text" name="agent_email_from_name" class="form-control" value="{{ old('agent_email_from_name', $agentEmailFromName) }}" placeholder="To-App Agent" required>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-info mb-0">
                                    @lang('Uses the same SES/SMTP delivery method above, but From is always the Agent address — never the user/system From.')
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <button class="btn btn-primary" type="submit">
                    <i class="ti ti-device me-1"></i>
                    @lang('Save email settings')
                </button>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title mb-0">@lang('Send test — user/system')</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('toapp.admin.settings.email.test') }}">
                    @csrf
                    <input type="hidden" name="channel" value="user">
                    <div class="mb-3">
                        <label class="form-label">@lang('Recipient')</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="your@email.com" required>
                    </div>
                    <div class="form-hint mb-3">@lang('From'): {{ $settings->email_from ?: '—' }}</div>
                    <button class="btn btn-outline-primary w-100" type="submit">
                        <i class="ti ti-mail me-1"></i>
                        @lang('Send user test')
                    </button>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title mb-0">@lang('Send test — Agent')</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('toapp.admin.settings.email.test') }}">
                    @csrf
                    <input type="hidden" name="channel" value="agent">
                    <div class="mb-3">
                        <label class="form-label">@lang('Recipient')</label>
                        <input type="email" name="email" class="form-control" placeholder="your@email.com" required>
                    </div>
                    <div class="form-hint mb-3">@lang('From'): {{ $agentEmailFrom }}</div>
                    <button class="btn btn-outline-azure w-100" type="submit">
                        <i class="ti ti-mail me-1"></i>
                        @lang('Send agent test')
                    </button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="text-secondary mb-2">@lang('AWS SES (recommended)')</div>
                <ol class="ps-3 mb-0 text-secondary" style="font-size: 0.9rem; line-height: 1.55;">
                    <li>@lang('Verify domain to-app.com in SES')</li>
                    <li>@lang('User/system From: set in the first card (e.g. info@to-app.com)')</li>
                    <li>@lang('Agent From: set in the Agent card (e.g. agents@to-app.com)')</li>
                    <li>@lang('Same delivery method (SES API) for both channels')</li>
                    <li>@lang('Sandbox: only verified recipients can receive mail')</li>
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const form = document.getElementById('emailSettingsForm');
        if (!form) return;

        const methodSelect = document.getElementById('emailMethod');
        const panels = form.querySelectorAll('.email-panel');

        function syncPanels() {
            const selected = methodSelect.value;
            panels.forEach(function (panel) {
                panel.hidden = panel.dataset.panel !== selected;
            });
        }

        methodSelect.addEventListener('change', syncPanels);
        syncPanels();
    })();
</script>
@endpush
