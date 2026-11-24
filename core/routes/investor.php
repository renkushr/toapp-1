<?php

use App\Http\Controllers\Investor\AuthController;
use App\Http\Controllers\Investor\DashboardController;
use App\Http\Controllers\Investor\InvestmentController;
use App\Http\Controllers\Investor\PackageController;
use App\Http\Controllers\Investor\PaymentController;
use App\Http\Controllers\Investor\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth('investor')->check()
        ? redirect()->route('investor.dashboard')
        : redirect()->route('investor.login');
})->name('home');

Route::middleware('investor.guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.submit');
    Route::get('/resend-code', [AuthController::class, 'showResend'])->name('resend');
    Route::post('/resend-code', [AuthController::class, 'requestResend'])->middleware('throttle:5,1')->name('resend.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('investor.auth')->name('logout');

Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook'])->name('webhooks.stripe');

Route::middleware('investor.auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
    Route::get('/packages/{package}', [PackageController::class, 'show'])->name('packages.show');
    Route::post('/packages/{package}/invest', [InvestmentController::class, 'store'])->name('packages.invest');

    Route::get('/portfolio', [PortfolioController::class, 'index'])->name('portfolio.index');
    Route::get('/portfolio/export', [PortfolioController::class, 'export'])->name('portfolio.export');

    Route::get('/payments/stripe/{investment}/success', [PaymentController::class, 'stripeSuccess'])->name('payments.stripe.success');
    Route::get('/payments/paypal/{investment}/return', [PaymentController::class, 'paypalReturn'])->name('payments.paypal.return');
    Route::get('/payments/test/{investment}/confirm', [PaymentController::class, 'testConfirm'])->name('payments.test.confirm');
    Route::get('/payments/{investment}/cancel', [PaymentController::class, 'cancel'])->name('payments.cancel');
});
