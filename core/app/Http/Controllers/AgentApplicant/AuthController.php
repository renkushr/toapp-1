<?php

namespace App\Http\Controllers\AgentApplicant;

use App\Models\AgentApplicant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Applicants use email profile links; agent login is at agto-app.com/agent.
        return redirect()->away(agentSiteUrl('opportunities'), 302);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = strtolower(trim($credentials['email']));

        if (!Auth::guard('agent_applicant')->attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('Email or password is incorrect.')]);
        }

        $applicant = Auth::guard('agent_applicant')->user();

        if ($applicant->status === AgentApplicant::STATUS_REJECTED) {
            Auth::guard('agent_applicant')->logout();

            return back()->withErrors(['email' => __('This application was rejected. This email cannot apply again.')]);
        }

        if ($applicant->status === AgentApplicant::STATUS_APPROVED) {
            Auth::guard('agent_applicant')->logout();

            return redirect()
                ->route('toapp.agent.login')
                ->with('status', __('Your application was approved. Sign in on the Agent portal with the same email and password.'));
        }

        $request->session()->regenerate();

        return redirect()->intended(route('agent.applicant.chat'));
    }

    public function logout(Request $request)
    {
        Auth::guard('agent_applicant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('agent.applicant.login');
    }
}
