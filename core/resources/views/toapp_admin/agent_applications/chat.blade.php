@extends('toapp_admin.layouts.app')

@section('content')
@php
    $ownInitials = 'AD';
    $peerInitials = collect(explode(' ', $application->displayName()))->filter()->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('') ?: 'AP';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/admin_new/css/agent-chat.css') }}">
@endpush

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h2 class="mb-1">@lang('Interview'): {{ $application->displayName() }}</h2>
        <div class="text-secondary">{{ $application->applicant?->email }} · {{ $application->statusLabel() }}</div>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('toapp.admin.agent_applications.show', $application) }}" class="btn btn-outline-secondary">@lang('Application')</a>
        @if(!in_array($application->status, ['approved', 'rejected'], true))
            <form method="post" action="{{ route('toapp.admin.agent_applications.approve', $application) }}" onsubmit="return confirm('@lang('Approve this applicant as an Agent?')')">
                @csrf
                <button class="btn btn-success" type="submit">@lang('Approve')</button>
            </form>
        @endif
    </div>
</div>

<section class="ta-chat-page">
    <div class="ta-chat-card">
        <div id="chatMessages" class="ta-chat-messages">
            @forelse($messages as $message)
                @php $isOwn = $message->sender_type === 'admin'; @endphp
                <div class="ta-chat-msg {{ $isOwn ? 'ta-chat-msg--own' : 'ta-chat-msg--peer' }}" data-id="{{ $message->id }}">
                    <div class="ta-chat-avatar">{{ $isOwn ? $ownInitials : $peerInitials }}</div>
                    <div class="ta-chat-bubble">
                        @if($message->message)
                            <p class="ta-chat-text">{!! nl2br(e($message->message)) !!}</p>
                        @endif
                        @include('partials.agent_chat_attachments', ['message' => $message, 'variant' => 'ta'])
                        <time class="ta-chat-time">{{ $message->created_at->format('M d, H:i') }}</time>
                    </div>
                </div>
            @empty
                <div class="ta-chat-empty">@lang('No messages yet. Start the interview.')</div>
            @endforelse
        </div>

        <div class="ta-chat-composer-wrap">
            <div id="chatAttachmentPreview" class="chat-attachment-preview ta"></div>
            <form id="chatForm" class="ta-chat-composer" method="POST" action="{{ route('toapp.admin.agent_applications.chat.send', $application) }}" enctype="multipart/form-data">
                @csrf
                <div class="ta-chat-composer-toolbar">
                    @include('partials.agent_chat_composer_attach', ['variant' => 'ta'])
                    <textarea name="message" rows="1" placeholder="@lang('Type a message…')"></textarea>
                    <button class="ta-chat-send-btn" type="submit" aria-label="@lang('Send message')">
                        <i class="ti ti-send"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>

@include('partials.agent_chat_realtime', [
    'theme' => 'agent',
    'boxId' => 'chatMessages',
    'formId' => 'chatForm',
    'pollUrl' => route('toapp.admin.agent_applications.chat.messages', $application),
    'pusherAuthEndpoint' => null,
    'conversationId' => $conversation->id,
    'lastMessageId' => optional($messages->last())->id ?? 0,
    'ownSender' => 'admin',
    'ownLabel' => $ownInitials,
    'peerLabel' => $peerInitials,
])
@endsection
