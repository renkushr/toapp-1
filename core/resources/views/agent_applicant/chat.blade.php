@extends('agent_applicant.layouts.app')

@section('content')
@php
    $ownInitials = 'ME';
    $peerInitials = 'AD';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/admin_new/css/agent-chat.css') }}">
@endpush

<div class="mb-3">
    <h2 class="mb-1">@lang('Interview chat')</h2>
    <p class="text-secondary mb-0">
        @lang('Status'): <strong>{{ $application?->statusLabel() ?? 'Pending' }}</strong>
        · @lang('Chat with To-App admin about your application.')
    </p>
</div>

<section class="ta-chat-page">
    <div class="ta-chat-card">
        <div class="ta-chat-header">
            <div class="ta-chat-header-avatar">{{ $peerInitials }}</div>
            <div class="ta-chat-header-info">
                <h2>@lang('To-App Admin')</h2>
                <p>{{ $application?->fullName() }} · {{ $applicant->email }}</p>
            </div>
        </div>

        <div id="chatMessages" class="ta-chat-messages">
            @forelse($messages as $message)
                @php $isOwn = $message->sender_type === 'applicant'; @endphp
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
                <div class="ta-chat-empty">@lang('No messages yet. Introduce yourself to start the interview.')</div>
            @endforelse
        </div>

        <div class="ta-chat-composer-wrap">
            <div id="chatAttachmentPreview" class="chat-attachment-preview ta"></div>
            <form id="chatForm" class="ta-chat-composer" method="POST" action="{{ route('agent.applicant.chat.send') }}" enctype="multipart/form-data">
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
    'pollUrl' => route('agent.applicant.chat.messages'),
    'pusherAuthEndpoint' => null,
    'conversationId' => $conversation->id,
    'lastMessageId' => optional($messages->last())->id ?? 0,
    'ownSender' => 'applicant',
    'ownLabel' => $ownInitials,
    'peerLabel' => $peerInitials,
])
@endsection
