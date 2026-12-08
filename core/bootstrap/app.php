<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\CheckStatus;
use App\Http\Middleware\Demo;
use App\Http\Middleware\KycMiddleware;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\RedirectIfAdmin;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RedirectIfNotAdmin;
use App\Http\Middleware\RegistrationStep;
use App\Http\Middleware\RegistrationCheckStep;
use App\Http\Middleware\ToappAdminAuthenticate;
use App\Http\Middleware\ToappAdminGuest;
use App\Http\Middleware\ToappAdminPermission;
use App\Http\Middleware\AgentApplicantAuthenticate;
use App\Http\Middleware\AgentApplicantGuest;
use App\Http\Middleware\ToappAgentAuthenticate;
use App\Http\Middleware\ToappAgentGuest;
use App\Http\Middleware\InvestorAuthenticate;
use App\Http\Middleware\InvestorGuest;
use App\Http\Middleware\PortalAuthenticate;
use App\Http\Middleware\PortalGuest;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using:function(){
            $adminPath = trim((string) config('toapp.admin_path', 'adto-app'), '/') ?: 'adto-app';

            // Legacy admin URL aliases → /adto-app
            Route::middleware(['web'])
                ->get('admin-new/{path?}', function (?string $path = null) use ($adminPath) {
                    return redirect('/' . $adminPath . ($path ? '/' . $path : ''), 301);
                })
                ->where('path', '.*');

            Route::middleware(['web'])
                ->get('admin/{path?}', function (?string $path = null) use ($adminPath) {
                    return redirect('/' . $adminPath . ($path ? '/' . $path : ''), 301);
                })
                ->where('path', '.*');

            Route::middleware(['web'])
                ->prefix($adminPath)
                ->name('toapp.admin.')
                ->group(base_path('routes/toapp_admin.php'));

            Route::middleware(['web'])
                ->prefix('agent')
                ->name('toapp.agent.')
                ->group(base_path('routes/agent.php'));

            Route::middleware(['web', 'maintenance'])
                ->prefix('agent-applicant')
                ->name('agent.applicant.')
                ->group(base_path('routes/agent_applicant.php'));

            $investorMode = (string) config('toapp.investor_route_mode', 'path');
            $investorHost = parse_url((string) config('toapp.investor_url', 'https://investor.to-app.com'), PHP_URL_HOST) ?: 'investor.to-app.com';

            if ($investorMode === 'domain') {
                Route::middleware(['web', 'maintenance'])
                    ->domain($investorHost)
                    ->name('investor.')
                    ->group(base_path('routes/investor.php'));

                // Convenience redirect from the main app host → investor subdomain
                Route::middleware(['web'])
                    ->get('/investor/{path?}', function (?string $path = null) {
                        $base = rtrim((string) config('toapp.investor_url', 'https://investor.to-app.com'), '/');
                        return redirect()->away($base . ($path ? '/' . ltrim($path, '/') : ''), 302);
                    })
                    ->where('path', '.*');
            } else {
                // Test / transitional mode: same server path /investor (no DNS required)
                Route::middleware(['web', 'maintenance'])
                    ->prefix('investor')
                    ->name('investor.')
                    ->group(base_path('routes/investor.php'));
            }

            Route::middleware(['web'])
                ->prefix('check-insure')
                ->group(base_path('routes/check_insure.php'));

            Route::namespace('App\Http\Controllers')->group(function(){

                Route::middleware(['web', 'legacy.admin'])
                    ->namespace('Admin')
                    ->prefix('legacy-admin')
                    ->name('admin.')
                    ->group(base_path('routes/admin.php'));

                // Automatic payment gateways are disabled: payments happen outside
                // the system, so the gateway IPN callbacks (routes/ipn.php) are
                // no longer mounted. Only manual deposits (admin-approved) remain.

                Route::middleware(['web','maintenance'])->prefix('user')->group(base_path('routes/user.php'));
                Route::middleware(['web','maintenance'])->group(base_path('routes/web.php'));

            });
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Behind Caddy/Let's Encrypt reverse proxy — trust forwarded scheme/host for HTTPS URLs.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->group('web',[
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\LanguageMiddleware::class,
            \App\Http\Middleware\ActiveTemplateMiddleware::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->alias([
            'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can' => \Illuminate\Auth\Middleware\Authorize::class,
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
            'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,

            'admin' => RedirectIfNotAdmin::class,
            'legacy.admin' => \App\Http\Middleware\LegacyAdminGate::class,
            'admin.guest' => RedirectIfAdmin::class,
            'toapp.admin' => ToappAdminAuthenticate::class,
            'toapp.admin.guest' => ToappAdminGuest::class,
            'toapp.admin.can' => ToappAdminPermission::class,
            'toapp.agent' => ToappAgentAuthenticate::class,
            'toapp.agent.guest' => ToappAgentGuest::class,
            'agent.applicant' => AgentApplicantAuthenticate::class,
            'agent.applicant.guest' => AgentApplicantGuest::class,
            'investor.auth' => InvestorAuthenticate::class,
            'investor.guest' => InvestorGuest::class,
            'portal.auth' => PortalAuthenticate::class,
            'portal.guest' => PortalGuest::class,

            'check.status' => CheckStatus::class,
            'demo' => Demo::class,
            'kyc' => KycMiddleware::class,
            'registration.check.step' => RegistrationCheckStep::class,
            'registration.complete' => RegistrationStep::class,
            'maintenance' => MaintenanceMode::class,
        ]);

        $middleware->validateCsrfTokens(
            except: [
                'webhooks/stripe',
                'webhooks/line',
            ]
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function () {
            if (request()->is('api/*')) {
                return true;
            }
        });
        $exceptions->respond(function (Response $response) {
            if ($response->getStatusCode() === 401) {
                if (request()->is('api/*')) {
                    $notify[] = 'Unauthorized request';
                    return response()->json([
                        'remark' => 'unauthenticated',
                        'status' => 'error',
                        'message' => ['error' => $notify]
                    ]);
                }
            }

            // Stale CSRF after deploy / multi-tab: send investors back to login instead of raw 419 page.
            if ($response->getStatusCode() === 419 && request()->is('investor/*')) {
                return redirect()
                    ->route('investor.login')
                    ->withErrors(['email' => 'Your session expired. Please try logging in again.']);
            }

            return $response;
        });
    })->create();
