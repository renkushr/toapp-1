<?php

namespace App\Http\Controllers\Investor;

use App\Models\Investor;
use App\Models\InvestorAuditLog;
use App\Models\InvestorInvitation;
use App\Services\Investor\InvitationService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        $this->forgetForeignIntendedUrl();

        return view('investor.auth.login', ['pageTitle' => 'Log In']);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $remember = $request->boolean('remember');
        $email = strtolower(trim($credentials['email']));

        $investor = Investor::query()->where('email', $email)->first();
        if (!$investor || !Hash::check($credentials['password'], $investor->password)) {
            return back()->withErrors(['email' => 'Invalid email or password.'])->withInput($request->only('email'));
        }

        if (!$investor->status) {
            return back()->withErrors(['email' => 'This investor account is disabled.'])->withInput($request->only('email'));
        }

        Auth::guard('investor')->login($investor, $remember);
        $request->session()->regenerate();
        $this->forgetForeignIntendedUrl();

        // Never follow shared-session "url.intended" from the main user/admin app
        // (that was sending investors to /user/dashboard after a successful login).
        return redirect()->route('investor.dashboard');
    }

    public function showRegister(Request $request)
    {
        return view('investor.auth.register', [
            'pageTitle' => 'Create Account',
            'email' => old('email', $request->query('email')),
            'code' => old('code', $request->query('code')),
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'string', 'max:32'],
            'firstname' => ['required', 'string', 'max:80'],
            'lastname' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $email = strtolower(trim($data['email']));
        $code = strtoupper(trim($data['code']));

        $invitation = InvestorInvitation::query()
            ->where('email', $email)
            ->where('code', $code)
            ->latest('id')
            ->first();

        if (!$invitation || !$invitation->isUsable()) {
            $expired = $invitation && $invitation->isExpired();
            return back()
                ->withErrors([
                    'code' => $expired
                        ? 'This invitation code has expired. Request a new code below.'
                        : 'Invalid invitation email or code.',
                ])
                ->withInput($request->except('password', 'password_confirmation'))
                ->with('code_expired', (bool) $expired);
        }

        if (Investor::where('email', $email)->exists()) {
            return back()->withErrors(['email' => 'An investor account already exists for this email. Please log in.'])->withInput($request->except('password', 'password_confirmation'));
        }

        $investor = Investor::create([
            'firstname' => $data['firstname'],
            'lastname' => $data['lastname'] ?? null,
            'email' => $email,
            'password' => Hash::make($data['password']),
            'status' => true,
            'invitation_id' => $invitation->id,
        ]);

        $invitation->update([
            'status' => InvestorInvitation::STATUS_USED,
            'used_at' => now(),
            'investor_id' => $investor->id,
        ]);

        InvestorAuditLog::record(
            'investor.registered',
            'investor',
            $investor->id,
            Investor::class,
            $investor->id,
            ['invitation_id' => $invitation->id]
        );

        Auth::guard('investor')->login($investor);
        $request->session()->regenerate();

        return redirect()->route('investor.dashboard')->with('status', 'Welcome to To-App Investor.');
    }

    public function showResend()
    {
        return view('investor.auth.resend', ['pageTitle' => 'Request new code']);
    }

    public function requestResend(Request $request, InvitationService $invitations)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        try {
            $invitations->requestResend($data['email']);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }

        return back()->with('status', 'Your resend request was sent to the admin team. You will receive a new code by email after approval.');
    }

    public function logout(Request $request)
    {
        Auth::guard('investor')->logout();
        // Keep the shared browser session (main user/admin may still be logged in);
        // only rotate the CSRF token for the investor portal.
        $request->session()->forget('url.intended');
        $request->session()->regenerateToken();

        return redirect()->route('investor.login');
    }

    /**
     * Drop url.intended when it points outside the investor portal.
     * Path-mode shares one session cookie with the main app, so a prior visit to
     * /user/dashboard would otherwise hijack investor login redirects.
     */
    private function forgetForeignIntendedUrl(): void
    {
        $intended = session('url.intended');
        if (!is_string($intended) || $intended === '') {
            return;
        }

        $path = parse_url($intended, PHP_URL_PATH) ?: $intended;
        if (!str_starts_with($path, '/investor')) {
            session()->forget('url.intended');
        }
    }
}
