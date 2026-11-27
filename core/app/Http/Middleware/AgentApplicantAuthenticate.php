<?php

namespace App\Http\Middleware;

use App\Models\AgentApplicant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgentApplicantAuthenticate
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::guard('agent_applicant')->check()) {
            return redirect()->route('agent.applicant.login');
        }

        $applicant = Auth::guard('agent_applicant')->user();

        if ($applicant->status === AgentApplicant::STATUS_REJECTED) {
            Auth::guard('agent_applicant')->logout();

            return redirect()
                ->route('agent.applicant.login')
                ->withErrors(['email' => __('This application was rejected. This email cannot apply again.')]);
        }

        if ($applicant->status === AgentApplicant::STATUS_APPROVED) {
            Auth::guard('agent_applicant')->logout();

            return redirect()
                ->route('toapp.agent.login')
                ->with('status', __('Your application was approved. Sign in with your agent account.'));
        }

        return $next($request);
    }
}
