@extends($activeTemplate . 'layouts.frontend')

@section('content')
<div class="to-home">
    @include($activeTemplate . 'partials.agent_public_nav')
    <main class="container py-5" style="max-width:720px;">
        <h1 class="mb-2" style="font-weight:800;">@lang('Your application')</h1>
        <p class="text-secondary mb-4">@lang('Read-only view of what you submitted. Contact our team if something needs updating.')</p>
        <div class="card border-0 shadow-sm" style="border-radius:18px;">
            <div class="card-body p-4">
                <div class="mb-3"><strong>@lang('Status'):</strong> {{ $application->statusLabel() }}</div>
                <div class="mb-2"><strong>@lang('Name'):</strong> {{ $application->fullName() }}</div>
                <div class="mb-2"><strong>@lang('Email'):</strong> {{ $application->applicant?->email }}</div>
                <div class="mb-2"><strong>@lang('Phone'):</strong> {{ $application->phone }}</div>
                <div class="mb-2"><strong>@lang('Address'):</strong> <span style="white-space:pre-line;">{{ $application->address }}</span></div>
                <div class="mb-2"><strong>@lang('License number'):</strong> {{ $application->license_number }}</div>
                <div class="mb-2"><strong>@lang('License expiry'):</strong> {{ optional($application->license_expiry)->format('Y-m-d') }}</div>
                <div class="mb-2"><strong>@lang('States'):</strong> {{ $application->licenseStates->map(fn ($s) => $s->code)->implode(', ') ?: '—' }}</div>
                <div><strong>@lang('Languages'):</strong> {{ $application->languages->pluck('name')->implode(', ') ?: '—' }}</div>
            </div>
        </div>

        @if($conversation)
            <div class="card border-0 shadow-sm mt-4" style="border-radius:18px;">
                <div class="card-body p-4">
                    <h2 class="h5 mb-1" style="font-weight:800;">@lang('Interview chat')</h2>
                    <p class="text-secondary">@lang('This page is your interview room. Keep this link. There is no login.')</p>
                    <div id="chatMessages" style="max-height:360px;overflow:auto;display:flex;flex-direction:column;gap:10px;margin-bottom:12px;">
                        @forelse($messages as $message)
                            @php $isOwn = $message->sender_type === 'applicant'; @endphp
                            <div data-id="{{ $message->id }}" style="display:flex;{{ $isOwn ? 'justify-content:flex-end;' : 'justify-content:flex-start;' }}">
                                <div style="max-width:85%;padding:10px 14px;border-radius:12px;background:{{ $isOwn ? '#1268f3' : '#f1f5f9' }};color:{{ $isOwn ? '#fff' : '#0f172a' }};">
                                    @if($message->message)
                                        <div>{!! nl2br(e($message->message)) !!}</div>
                                    @endif
                                    @include('partials.agent_chat_attachments', ['message' => $message, 'variant' => 'app'])
                                    <small style="display:block;opacity:.7;margin-top:4px;">{{ $message->created_at->format('M d, H:i') }}</small>
                                </div>
                            </div>
                        @empty
                            <div class="text-secondary">@lang('No messages yet. Write here when the interview starts.')</div>
                        @endforelse
                    </div>
                    <form id="chatForm" method="POST" action="{{ route('agent.application.chat.send', $application->view_token) }}" enctype="multipart/form-data">
                        @csrf
                        <textarea name="message" class="form-control mb-3" rows="3" placeholder="@lang('Type a message…')"></textarea>
                        <div id="chatAttachmentPreview" class="aa-file-preview"></div>
                        <div class="aa-composer">
                            <label class="aa-file-btn" for="chatFileInput">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M21.44 11.05l-8.49 8.49a6 6 0 01-8.48-8.49l8.48-8.48a4 4 0 015.66 5.65l-8.49 8.49a2 2 0 01-2.82-2.83l7.78-7.78" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span>@lang('Choose file')</span>
                            </label>
                            <input id="chatFileInput" class="aa-file-input" type="file" name="attachments[]" multiple>
                            <button type="submit" class="aa-send-btn">@lang('Send')</button>
                        </div>
                    </form>
                </div>
            </div>
            @include('partials.agent_chat_realtime', [
                'theme' => 'public',
                'boxId' => 'chatMessages',
                'formId' => 'chatForm',
                'pollUrl' => route('agent.application.chat.messages', $application->view_token),
                'pusherAuthEndpoint' => null,
                'conversationId' => $conversation->id,
                'lastMessageId' => optional($messages->last())->id ?? 0,
                'ownSender' => 'applicant',
                'ownLabel' => 'ME',
                'peerLabel' => 'AD',
            ])
        @endif
    </main>
</div>
@endsection

@push('style')
<style>
    .aa-composer { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .aa-file-input { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); border: 0; }
    .aa-file-btn {
        display: inline-flex; align-items: center; gap: 8px;
        margin: 0; padding: 10px 16px; border-radius: 999px;
        border: 1.5px solid #bfdbfe; background: #eff6ff; color: #1268f3;
        font-weight: 700; cursor: pointer; line-height: 1;
    }
    .aa-file-btn:hover { background: #dbeafe; }
    .aa-send-btn {
        border: 0; border-radius: 999px; background: #1268f3; color: #fff;
        font-weight: 700; padding: 10px 22px; cursor: pointer;
    }
    .aa-send-btn:hover { background: #0f5ad4; }
    .aa-file-preview { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .aa-file-preview:empty { display: none; }
    .chat-attachment-preview-item { width: 64px; height: 64px; border-radius: 12px; overflow: hidden; border: 1px solid #dbeafe; }
    .chat-attachment-preview-item img { width: 100%; height: 100%; object-fit: cover; }
    .chat-attachment-chip { display: inline-flex; align-items: center; max-width: 220px; padding: 6px 10px; border-radius: 999px; background: #eff6ff; color: #1d4ed8; font-size: 13px; font-weight: 600; }
</style>
@endpush
