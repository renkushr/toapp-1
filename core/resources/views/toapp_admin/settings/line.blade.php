@extends('toapp_admin.layouts.app')

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        @if($config->quota_blocked_at && \Carbon\Carbon::parse($config->quota_blocked_at)->timezone('Asia/Bangkok')->isSameMonth(now('Asia/Bangkok')))
            <div class="alert alert-warning">
                @lang('LINE could not send the application card because this month’s message quota is full. The application is still saved. Super Admins were emailed once for this month.')
            </div>
        @endif

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title mb-0">@lang('Connect the team group')</h3>
            </div>
            <div class="card-body">
                <ol class="mb-3">
                    <li>@lang('Paste the Channel secret and Channel access token below, turn alerts on, then save.')</li>
                    <li>@lang('In LINE Developers, open the Messaging API tab. Set this webhook URL, turn Use webhook on, then click Verify.')</li>
                    <li>@lang('Send any message in the team group. This page will show the group as connected, and the group will get a confirmation message.')</li>
                </ol>
                <label class="form-label">@lang('Webhook URL')</label>
                <input type="text" class="form-control" value="{{ $webhookUrl }}" readonly onclick="this.select()">
            </div>
        </div>

        <form method="POST" action="{{ route('toapp.admin.settings.line.update') }}" class="card">
            @csrf
            @method('PUT')
            <div class="card-header">
                <h3 class="card-title mb-0">@lang('LINE team alerts')</h3>
            </div>
            <div class="card-body">
                <label class="form-check mb-3">
                    <input type="checkbox" name="enabled" value="1" class="form-check-input" @checked(old('enabled', $config->enabled))>
                    <span class="form-check-label">@lang('Send a LINE message when an agent application is submitted')</span>
                </label>
                <div class="mb-3">
                    <label class="form-label">@lang('Channel secret')</label>
                    <input type="password" name="channel_secret" class="form-control" autocomplete="off" placeholder="{{ $config->channel_secret !== '' ? __('Saved. Leave blank to keep it.') : '' }}">
                </div>
                <div class="mb-3">
                    <label class="form-label">@lang('Channel access token')</label>
                    <input type="password" name="access_token" class="form-control" autocomplete="off" placeholder="{{ $config->access_token !== '' ? __('Saved. Leave blank to keep it.') : '' }}">
                </div>
                <div class="mb-0">
                    <label class="form-label">@lang('Group ID')</label>
                    <input type="text" name="group_id" class="form-control" value="{{ old('group_id', $config->group_id) }}" placeholder="@lang('Filled automatically after a message in the group')">
                    <div class="form-hint">
                        @if($config->group_id !== '')
                            @lang('Group connected.')
                            @if($config->connected_at)
                                {{ $config->connected_at }}
                            @endif
                        @else
                            @lang('Not connected yet. Save the secret first, verify the webhook, then send a message in the group.')
                        @endif
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">@lang('Save')</button>
            </div>
        </form>

        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title mb-0">@lang('Send a test')</h3>
            </div>
            <div class="card-body">
                <p class="text-secondary mb-3">@lang('Sends one card to the connected group, using the latest application. The card shows personal details, the Los Angeles timestamp, and the red and green counts for that state. Attachment names are left out. The card is marked as a test.')</p>
                <form method="POST" action="{{ route('toapp.admin.settings.line.test') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" @disabled($config->access_token === '' || $config->group_id === '')>@lang('Send test to the team group')</button>
                </form>
                @if($config->access_token === '' || $config->group_id === '')
                    <div class="form-hint mt-2">@lang('Save the access token and connect the group before sending a test.')</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
