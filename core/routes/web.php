<?php

use Illuminate\Support\Facades\Route;

Route::get('/clear', function(){
    abort_unless(app()->environment('local'), 404);

    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
});

Route::post('/webhooks/line', [\App\Http\Controllers\LineWebhookController::class, 'handle'])
    ->withoutMiddleware('maintenance')
    ->name('webhooks.line');

Route::get('cron', 'CronController@cron')->name('cron');

Route::get('secure/agent-chat/{attachment}', [\App\Http\Controllers\SecureAttachmentController::class, 'agentChatAttachment'])
    ->middleware('signed')
    ->name('secure.agent_chat.attachment');

// User Support Ticket
Route::controller('TicketController')->prefix('ticket')->name('ticket.')->group(function () {
    Route::get('/', 'supportTicket')->name('index');
    Route::get('new', 'openSupportTicket')->name('open');
    Route::post('create', 'storeSupportTicket')->name('store');
    Route::get('view/{ticket}', 'viewTicket')->name('view');
    Route::post('reply/{id}', 'replyTicket')->name('reply');
    Route::post('close/{id}', 'closeTicket')->name('close');
    Route::post('message', 'message')->name('message');
    Route::get('download/{attachment_id}', 'ticketDownload')->name('download');
});

Route::controller(\App\Http\Controllers\AgentApplyController::class)->group(function () {
    Route::get('/opportunities', 'opportunities')->name('opportunities');
    Route::get('/agent/apply', 'create')->name('agent.apply');
    Route::post('/agent/apply', 'store')->middleware('throttle:5,1')->name('agent.apply.store');
    Route::get('/agent/apply/success', 'success')->name('agent.apply.success');
    // Legacy bookmarks from the old 2-step apply flow
    Route::get('/agent/apply/account', 'createStep2')->name('agent.apply.step2');
    Route::post('/agent/apply/step-1', function () {
        return redirect()->away(agentSiteUrl('agent/apply'), 302);
    })->name('agent.apply.step1');
});

Route::controller(\App\Http\Controllers\AgentApplicationPublicController::class)->group(function () {
    Route::get('/application/view/{token}', 'view')->name('agent.application.view');
    Route::post('/application/view/{token}/chat', 'chatSend')->middleware('throttle:30,1')->name('agent.application.chat.send');
    Route::get('/application/view/{token}/chat/messages', 'chatMessages')->middleware('throttle:120,1')->name('agent.application.chat.messages');
    Route::get('/application/interview/{token}', 'confirmInterview')->name('agent.application.interview_confirm');
    Route::get('/application/interview/{token}/decline', 'declineInterview')->name('agent.application.interview_decline');
});

Route::controller('SiteController')->group(function () {
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', 'contactSubmit');
    Route::get('/about-us', 'aboutUs')->name('about.us');
    Route::get('/get-started', 'getStarted')->name('get.started');
    Route::get('/change/{lang?}', 'changeLanguage')->name('lang');
    Route::get('cookie-policy', 'cookiePolicy')->name('cookie.policy');
    Route::get('/cookie/accept', 'cookieAccept')->name('cookie.accept');
    Route::get('policy/{slug}', 'policyPages')->name('policy.pages');
    Route::get('placeholder-image/{size}', 'placeholderImage')->withoutMiddleware('maintenance')->name('placeholder.image');
    Route::get('maintenance-mode','maintenance')->withoutMiddleware('maintenance')->name('maintenance');
    Route::get('/', 'index')->name('home');
    Route::get('/{slug}', 'pages')->name('pages');
});
