<?php

use App\Http\Controllers\AgentApplicant\AuthController;
use App\Http\Controllers\AgentApplicant\InterviewChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('agent.applicant.guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('agent.applicant')->name('logout');

Route::middleware('agent.applicant')->group(function () {
    Route::get('/', [InterviewChatController::class, 'show'])->name('chat');
    Route::get('/chat', [InterviewChatController::class, 'show'])->name('chat.show');
    Route::post('/chat', [InterviewChatController::class, 'send'])->name('chat.send');
    Route::get('/chat/messages', [InterviewChatController::class, 'messages'])->name('chat.messages');
});
