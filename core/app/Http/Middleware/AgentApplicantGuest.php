<?php

namespace App\Http\Middleware;

use App\Models\AgentApplicant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgentApplicantGuest
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('agent_applicant')->check()) {
            $applicant = Auth::guard('agent_applicant')->user();

            if ($applicant->status === AgentApplicant::STATUS_APPROVED) {
                Auth::guard('agent_applicant')->logout();

                return redirect()->route('toapp.agent.login');
            }

            return redirect()->route('agent.applicant.chat');
        }

        return $next($request);
    }
}
