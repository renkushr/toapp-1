<?php

use App\Http\Controllers\ToappAdmin\CmsPageController;
use App\Http\Controllers\ToappAdmin\AgentApplicationController;
use App\Http\Controllers\ToappAdmin\AgentCatalogController;
use App\Http\Controllers\ToappAdmin\AgentController;
use App\Http\Controllers\ToappAdmin\AuthController;
use App\Http\Controllers\ToappAdmin\AdminUserController;
use App\Http\Controllers\ToappAdmin\DashboardController;
use App\Http\Controllers\ToappAdmin\InsuranceApplicationController;
use App\Http\Controllers\ToappAdmin\InvestorInvitationController;
use App\Http\Controllers\ToappAdmin\InvestorInvestmentController;
use App\Http\Controllers\ToappAdmin\InvestorPackageController;
use App\Http\Controllers\ToappAdmin\DepositController;
use App\Http\Controllers\ToappAdmin\MethodController;
use App\Http\Controllers\ToappAdmin\PlanController;
use App\Http\Controllers\ToappAdmin\ReadinessController;
use App\Http\Controllers\ToappAdmin\ReferralController;
use App\Http\Controllers\ToappAdmin\ReportController;
use App\Http\Controllers\ToappAdmin\LineNotifyController;
use App\Http\Controllers\ToappAdmin\SettingController;
use App\Http\Controllers\ToappAdmin\SupportController;
use App\Http\Controllers\ToappAdmin\UserController;
use App\Http\Controllers\ToappAdmin\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::middleware('toapp.admin.guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login.form');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('toapp.admin')->name('logout');

Route::middleware('toapp.admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('toapp.admin.can:dashboard')->name('dashboard');

    Route::get('/admins', [AdminUserController::class, 'index'])->middleware('toapp.admin.can:admins')->name('admins.index');
    Route::get('/admins/create', [AdminUserController::class, 'create'])->middleware('toapp.admin.can:admins')->name('admins.create');
    Route::post('/admins', [AdminUserController::class, 'store'])->middleware('toapp.admin.can:admins')->name('admins.store');
    Route::get('/admins/{admin}/edit', [AdminUserController::class, 'edit'])->middleware('toapp.admin.can:admins')->name('admins.edit');
    Route::put('/admins/{admin}', [AdminUserController::class, 'update'])->middleware('toapp.admin.can:admins')->name('admins.update');

    Route::get('/users', [UserController::class, 'index'])->middleware('toapp.admin.can:users')->name('users.index');
    Route::get('/users/export', [UserController::class, 'export'])->middleware('toapp.admin.can:users')->name('users.export');
    Route::get('/users/{user}', [UserController::class, 'show'])->middleware('toapp.admin.can:users')->name('users.show');
    Route::post('/users/{user}/approve', [UserController::class, 'approve'])->middleware('toapp.admin.can:users')->name('users.approve');
    Route::post('/users/{user}/reject', [UserController::class, 'reject'])->middleware('toapp.admin.can:users')->name('users.reject');
    Route::post('/users/{user}/status', [UserController::class, 'status'])->middleware('toapp.admin.can:users')->name('users.status');
    Route::post('/users/{user}/verification', [UserController::class, 'verification'])->middleware('toapp.admin.can:users')->name('users.verification');
    Route::post('/users/{user}/balance', [UserController::class, 'balance'])->middleware('toapp.admin.can:balances')->name('users.balance');
    Route::post('/users/{user}/agent', [UserController::class, 'assignAgent'])->middleware('toapp.admin.can:users')->name('users.agent');

    Route::get('/plans', [PlanController::class, 'index'])->middleware('toapp.admin.can:plans')->name('plans.index');
    Route::get('/plans/create', [PlanController::class, 'create'])->middleware('toapp.admin.can:plans')->name('plans.create');
    Route::post('/plans', [PlanController::class, 'store'])->middleware('toapp.admin.can:plans')->name('plans.store');
    Route::get('/plans/{plan}/edit', [PlanController::class, 'edit'])->middleware('toapp.admin.can:plans')->name('plans.edit');
    Route::put('/plans/{plan}', [PlanController::class, 'update'])->middleware('toapp.admin.can:plans')->name('plans.update');
    Route::post('/plans/{plan}/status', [PlanController::class, 'status'])->middleware('toapp.admin.can:plans')->name('plans.status');

    Route::prefix('investor')->name('investor.')->group(function () {
        Route::middleware('toapp.admin.can:investor_invites')->group(function () {
            Route::get('/invitations', [InvestorInvitationController::class, 'index'])->name('invitations.index');
            Route::post('/invitations', [InvestorInvitationController::class, 'store'])->name('invitations.store');
            Route::post('/invitations/import', [InvestorInvitationController::class, 'import'])->name('invitations.import');
            Route::post('/invitations/{invitation}/resend', [InvestorInvitationController::class, 'resend'])->name('invitations.resend');
            Route::post('/invitations/{invitation}/revoke', [InvestorInvitationController::class, 'revoke'])->name('invitations.revoke');
        });

        Route::middleware('toapp.admin.can:investor_packages')->group(function () {
            Route::get('/packages', [InvestorPackageController::class, 'index'])->name('packages.index');
            Route::post('/packages', [InvestorPackageController::class, 'store'])->name('packages.store');
            Route::put('/packages/{package}', [InvestorPackageController::class, 'update'])->name('packages.update');
        });

        Route::middleware('toapp.admin.can:investor_money')->group(function () {
            Route::get('/investments', [InvestorInvestmentController::class, 'index'])->name('investments.index');
            Route::get('/investments/export', [InvestorInvestmentController::class, 'export'])->name('investments.export');
            Route::get('/investments/{investment}', [InvestorInvestmentController::class, 'show'])->name('investments.show');
        });
    });

    Route::get('/applications', [InsuranceApplicationController::class, 'index'])->middleware('toapp.admin.can:applications')->name('applications.index');
    Route::post('/users/{user}/applications', [InsuranceApplicationController::class, 'store'])->middleware('toapp.admin.can:investments')->name('applications.store');
    Route::get('/applications/{application}', [InsuranceApplicationController::class, 'show'])->middleware('toapp.admin.can:applications')->name('applications.show');
    Route::post('/applications/{application}/quote', [InsuranceApplicationController::class, 'updateQuote'])->middleware('toapp.admin.can:investments')->name('applications.quote');
    Route::post('/applications/{application}/confirm', [InsuranceApplicationController::class, 'confirm'])->middleware('toapp.admin.can:investments')->name('applications.confirm');
    Route::post('/applications/{application}/reject', [InsuranceApplicationController::class, 'reject'])->middleware('toapp.admin.can:investments')->name('applications.reject');

    Route::get('/deposits', [DepositController::class, 'index'])->middleware('toapp.admin.can:deposits')->name('deposits.index');
    Route::get('/deposits/export', [DepositController::class, 'export'])->middleware('toapp.admin.can:deposits')->name('deposits.export');
    Route::get('/deposits/{deposit}', [DepositController::class, 'show'])->middleware('toapp.admin.can:deposits')->name('deposits.show');
    Route::post('/deposits/{deposit}/approve', [DepositController::class, 'approve'])->middleware('toapp.admin.can:deposits')->name('deposits.approve');
    Route::post('/deposits/{deposit}/reject', [DepositController::class, 'reject'])->middleware('toapp.admin.can:deposits')->name('deposits.reject');

    Route::get('/withdrawals', [WithdrawalController::class, 'index'])->middleware('toapp.admin.can:withdrawals')->name('withdrawals.index');
    Route::get('/withdrawals/export', [WithdrawalController::class, 'export'])->middleware('toapp.admin.can:withdrawals')->name('withdrawals.export');
    Route::get('/withdrawals/{withdrawal}', [WithdrawalController::class, 'show'])->middleware('toapp.admin.can:withdrawals')->name('withdrawals.show');
    Route::post('/withdrawals/{withdrawal}/approve', [WithdrawalController::class, 'approve'])->middleware('toapp.admin.can:withdrawals')->name('withdrawals.approve');
    Route::post('/withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])->middleware('toapp.admin.can:withdrawals')->name('withdrawals.reject');

    Route::get('/reports/transactions', [ReportController::class, 'transactions'])->middleware('toapp.admin.can:reports')->name('reports.transactions');
    Route::get('/reports/transactions/export', [ReportController::class, 'transactionsExport'])->middleware('toapp.admin.can:reports')->name('reports.transactions.export');
    Route::get('/reports/investments', [ReportController::class, 'investments'])->middleware('toapp.admin.can:reports,investments')->name('reports.investments');
    Route::get('/reports/investments/{investment}', [ReportController::class, 'showInvestment'])->middleware('toapp.admin.can:reports,investments')->name('reports.investments.show');
    Route::get('/reports/investments/export', [ReportController::class, 'investmentsExport'])->middleware('toapp.admin.can:reports,investments')->name('reports.investments.export');
    Route::post('/reports/investments/{investment}/approve', [ReportController::class, 'approveInvestment'])->middleware('toapp.admin.can:investments')->name('reports.investments.approve');
    Route::post('/reports/investments/{investment}/reject', [ReportController::class, 'rejectInvestment'])->middleware('toapp.admin.can:investments')->name('reports.investments.reject');
    Route::get('/reports/logins', [ReportController::class, 'logins'])->middleware('toapp.admin.can:reports')->name('reports.logins');
    Route::get('/reports/logins/export', [ReportController::class, 'loginsExport'])->middleware('toapp.admin.can:reports')->name('reports.logins.export');
    Route::get('/reports/audits', [ReportController::class, 'audits'])->middleware('toapp.admin.can:reports')->name('reports.audits');
    Route::get('/reports/agents', [ReportController::class, 'agents'])->middleware('toapp.admin.can:agent_reports')->name('reports.agents');
    Route::get('/reports/agents/export', [ReportController::class, 'agentsExport'])->middleware('toapp.admin.can:agent_reports')->name('reports.agents.export');
    Route::get('/reports/agents/{agent}', [ReportController::class, 'showAgent'])->middleware('toapp.admin.can:agent_reports')->name('reports.agents.show');

    Route::get('/referrals', [ReferralController::class, 'index'])->middleware('toapp.admin.can:referrals')->name('referrals.index');
    Route::get('/referrals/rules/create', [ReferralController::class, 'createRule'])->middleware('toapp.admin.can:referrals')->name('referrals.rules.create');
    Route::get('/referrals/export', [ReferralController::class, 'export'])->middleware('toapp.admin.can:referrals')->name('referrals.export');
    Route::post('/referrals/rules', [ReferralController::class, 'storeRule'])->middleware('toapp.admin.can:referrals')->name('referrals.rules.store');
    Route::delete('/referrals/rules/{referral}', [ReferralController::class, 'destroyRule'])->middleware('toapp.admin.can:referrals')->name('referrals.rules.destroy');

    Route::get('/agents', [AgentController::class, 'index'])->middleware('toapp.admin.can:agents')->name('agents.index');
    Route::get('/agents/zip-catalog/states', [AgentController::class, 'zipStates'])->middleware('toapp.admin.can:agents')->name('agents.zip_states');
    Route::get('/agents/zip-catalog/all', [AgentController::class, 'zipAll'])->middleware('toapp.admin.can:agents')->name('agents.zip_all');
    Route::get('/agents/zip-catalog/states/{state}', [AgentController::class, 'zipStateDetail'])->middleware('toapp.admin.can:agents')->name('agents.zip_state');
    Route::get('/agents/create', [AgentController::class, 'create'])->middleware('toapp.admin.can:agents')->name('agents.create');
    Route::post('/agents', [AgentController::class, 'store'])->middleware('toapp.admin.can:agents')->name('agents.store');
    Route::get('/agents/{agent}/edit', [AgentController::class, 'edit'])->middleware('toapp.admin.can:agents')->name('agents.edit');
    Route::put('/agents/{agent}', [AgentController::class, 'update'])->middleware('toapp.admin.can:agents')->name('agents.update');

    Route::get('/agent-applications', [AgentApplicationController::class, 'index'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.index');
    Route::get('/agent-applications/files/{file}', [\App\Http\Controllers\SecureAttachmentController::class, 'agentApplicationFile'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.files.download');
    Route::get('/agent-applications/{application}/summary', [AgentApplicationController::class, 'summary'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.summary');
    Route::get('/agent-applications/{application}', [AgentApplicationController::class, 'show'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.show');
    Route::post('/agent-applications/{application}/schedule-interview', [AgentApplicationController::class, 'scheduleInterview'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.schedule_interview');
    Route::get('/agent-applications/{application}/chat', [AgentApplicationController::class, 'chat'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.chat');
    Route::post('/agent-applications/{application}/chat', [AgentApplicationController::class, 'sendChat'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.chat.send');
    Route::get('/agent-applications/{application}/chat/messages', [AgentApplicationController::class, 'chatMessages'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.chat.messages');
    Route::post('/agent-applications/{application}/approve', [AgentApplicationController::class, 'approve'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.approve');
    Route::post('/agent-applications/{application}/reject', [AgentApplicationController::class, 'reject'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.reject');
    Route::post('/agent-applications/{application}/password-reset', [AgentApplicationController::class, 'sendPasswordReset'])->middleware('toapp.admin.can:agent_applications')->name('agent_applications.password_reset');

    Route::get('/agent-catalog/states', [AgentCatalogController::class, 'states'])->middleware('toapp.admin.can:agent_applications')->name('agent_catalog.states');
    Route::post('/agent-catalog/states', [AgentCatalogController::class, 'storeState'])->middleware('toapp.admin.can:agent_applications')->name('agent_catalog.states.store');
    Route::put('/agent-catalog/states/{state}', [AgentCatalogController::class, 'updateState'])->middleware('toapp.admin.can:agent_applications')->name('agent_catalog.states.update');
    Route::get('/agent-catalog/languages', [AgentCatalogController::class, 'languages'])->middleware('toapp.admin.can:agent_applications')->name('agent_catalog.languages');
    Route::post('/agent-catalog/languages', [AgentCatalogController::class, 'storeLanguage'])->middleware('toapp.admin.can:agent_applications')->name('agent_catalog.languages.store');
    Route::put('/agent-catalog/languages/{language}', [AgentCatalogController::class, 'updateLanguage'])->middleware('toapp.admin.can:agent_applications')->name('agent_catalog.languages.update');

    Route::get('/support', [SupportController::class, 'index'])->middleware('toapp.admin.can:support')->name('support.index');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->middleware('toapp.admin.can:support')->name('support.show');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->middleware('toapp.admin.can:support')->name('support.reply');
    Route::post('/support/{ticket}/close', [SupportController::class, 'close'])->middleware('toapp.admin.can:support')->name('support.close');

    Route::get('/methods', [MethodController::class, 'index'])->middleware('toapp.admin.can:methods')->name('methods.index');
    Route::get('/methods/deposit/{gateway}/edit', [MethodController::class, 'editDepositGateway'])->middleware('toapp.admin.can:methods')->name('methods.deposit.edit');
    Route::get('/methods/withdraw/{method}/edit', [MethodController::class, 'editWithdrawMethod'])->middleware('toapp.admin.can:methods')->name('methods.withdraw.edit');
    Route::put('/methods/deposit/{gateway}', [MethodController::class, 'updateDepositGateway'])->middleware('toapp.admin.can:methods')->name('methods.deposit.update');
    Route::put('/methods/withdraw/{method}', [MethodController::class, 'updateWithdrawMethod'])->middleware('toapp.admin.can:methods')->name('methods.withdraw.update');
    Route::post('/methods/deposit/{gateway}/status', [MethodController::class, 'toggleDepositGateway'])->middleware('toapp.admin.can:methods')->name('methods.deposit.status');
    Route::post('/methods/withdraw/{method}/status', [MethodController::class, 'toggleWithdrawMethod'])->middleware('toapp.admin.can:methods')->name('methods.withdraw.status');

    Route::get('/readiness', [ReadinessController::class, 'index'])->middleware('toapp.admin.can:readiness')->name('readiness.index');

    Route::get('/settings', [SettingController::class, 'edit'])->middleware('toapp.admin.can:settings')->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->middleware('toapp.admin.can:settings')->name('settings.update');
    Route::get('/settings/email', [SettingController::class, 'email'])->middleware('toapp.admin.can:email')->name('settings.email');
    Route::put('/settings/email', [SettingController::class, 'updateEmail'])->middleware('toapp.admin.can:email')->name('settings.email.update');
    Route::post('/settings/email/test', [SettingController::class, 'testEmail'])->middleware('toapp.admin.can:email')->name('settings.email.test');
    Route::get('/settings/line', [LineNotifyController::class, 'edit'])->middleware('toapp.admin.can:settings')->name('settings.line');
    Route::put('/settings/line', [LineNotifyController::class, 'update'])->middleware('toapp.admin.can:settings')->name('settings.line.update');
    Route::post('/settings/line/test', [LineNotifyController::class, 'test'])->middleware('toapp.admin.can:settings')->name('settings.line.test');

    Route::get('/cms/about-us', [CmsPageController::class, 'editAbout'])->middleware('toapp.admin.can:about')->name('cms.about');
    Route::put('/cms/about-us', [CmsPageController::class, 'updateAbout'])->middleware('toapp.admin.can:about')->name('cms.about.update');
    Route::post('/cms/upload', [CmsPageController::class, 'uploadImage'])->middleware('toapp.admin.can:about,settings')->name('cms.upload');
});
