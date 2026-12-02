<?php

namespace App\Http\Controllers;

use App\Models\AgentApplication;
use App\Services\AgentApplicationFlowService;
use Illuminate\Http\Request;
use Throwable;

class AgentApplicationPublicController extends Controller
{
    public function view(string $token)
    {
        $application = AgentApplication::query()
            ->with(['licenseStates', 'languages', 'files', 'applicant'])
            ->where('view_token', $token)
            ->firstOrFail();

        $pageTitle = __('Application details');

        return view('Template::agent_application_view', compact('application', 'pageTitle'));
    }

    public function confirmInterview(string $token, AgentApplicationFlowService $flow)
    {
        try {
            $application = $flow->confirmInterviewByToken($token);
        } catch (Throwable $e) {
            return response()->view('Template::agent_interview_confirm', [
                'pageTitle' => __('Interview confirmation'),
                'ok' => false,
                'message' => $e->getMessage(),
                'application' => null,
            ], 422);
        }

        return view('Template::agent_interview_confirm', [
            'pageTitle' => __('Interview confirmation'),
            'ok' => true,
            'message' => __('Thank you. Your interview is confirmed.'),
            'application' => $application,
        ]);
    }
}
