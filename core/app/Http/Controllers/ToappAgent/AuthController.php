<?php

namespace App\Http\Controllers\ToappAgent;

use App\Models\Agent;
use App\Models\AgentPasswordResetRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('toapp_agent.auth.login', [
            'pageTitle' => __('Agent Login'),
        ]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::guard('agent')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'Username or password is incorrect.']);
        }

        $agent = Auth::guard('agent')->user();

        if ((int) $agent->status !== 1) {
            Auth::guard('agent')->logout();

            return back()
                ->withInput($request->only('username', 'remember'))
                ->withErrors(['username' => 'This agent account is disabled.']);
        }

        $request->session()->regenerate();

        if ($agent->must_change_password) {
            return redirect()->route('toapp.agent.password.force');
        }

        return redirect()->intended(route('toapp.agent.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('agent')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('toapp.agent.login');
    }

    public function showForgotPassword()
    {
        return view('toapp_agent.auth.forgot', [
            'pageTitle' => __('Forgot password'),
        ]);
    }

    public function requestForgotPassword(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:120'],
        ]);

        $login = trim($data['username']);
        $agent = Agent::query()
            ->where(function ($q) use ($login) {
                $q->where('username', $login)
                    ->orWhere('email', strtolower($login));
            })
            ->first();

        // Always show success to avoid account enumeration.
        if ($agent && (int) $agent->status === 1) {
            $exists = AgentPasswordResetRequest::query()
                ->where('agent_id', $agent->id)
                ->pending()
                ->exists();

            if (!$exists) {
                AgentPasswordResetRequest::create([
                    'agent_id' => $agent->id,
                    'status' => AgentPasswordResetRequest::STATUS_PENDING,
                    'requested_at' => now(),
                ]);
            }
        }

        return back()->with('status', __('If an account matches, our team will review your reset request shortly.'));
    }

    public function showForcePassword()
    {
        return view('toapp_agent.auth.force_password', [
            'pageTitle' => __('Create a new password'),
        ]);
    }

    public function updateForcePassword(Request $request)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        /** @var Agent $agent */
        $agent = Auth::guard('agent')->user();
        $agent->update([
            'password' => Hash::make($data['password']),
            'must_change_password' => false,
        ]);

        return redirect()->route('toapp.agent.dashboard')
            ->with('status', __('Password updated. Welcome to To-App.'));
    }
}
