<?php

namespace App\Http\Controllers;

use App\Models\AgentApplication;
use App\Services\AgentApplicationFlowService;
use App\Services\AgentChatService;
use App\Services\AgentInterviewService;
use Illuminate\Http\Request;
use Throwable;

class AgentApplicationPublicController extends Controller
{
    public function view(string $token, AgentInterviewService $interviews, AgentChatService $chat)
    {
        $application = $this->applicationByToken($token);
        $conversation = null;
        $messages = collect();

        if ($this->chatOpen($application) && $application->applicant) {
            $conversation = $interviews->findOrCreateConversation($application->applicant);
            $messages = $conversation->messages()->with('attachments')->oldest('id')->get();
            $chat->markReadForRecipient($conversation, 'applicant');
        }

        $pageTitle = __('Application details');

        return view('Template::agent_application_view', compact('application', 'pageTitle', 'conversation', 'messages'));
    }

    public function chatSend(Request $request, string $token, AgentInterviewService $interviews, AgentChatService $chat)
    {
        $application = $this->applicationByToken($token);
        abort_unless($this->chatOpen($application) && $application->applicant, 404);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file'],
        ]);

        $chat->validateOutgoing($validated['message'] ?? null, $request->file('attachments'));
        $conversation = $interviews->findOrCreateConversation($application->applicant);
        $message = $chat->send(
            $conversation,
            'applicant',
            $application->applicant->id,
            $validated['message'] ?? null,
            $request->file('attachments', [])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $chat->payload($message),
            ]);
        }

        return back()->with('status', __('Message sent.'));
    }

    public function chatMessages(string $token, AgentInterviewService $interviews, AgentChatService $chat)
    {
        $application = $this->applicationByToken($token);
        abort_unless($this->chatOpen($application) && $application->applicant, 404);

        $conversation = $interviews->findOrCreateConversation($application->applicant);
        $since = request()->query('since');
        $query = $conversation->messages()->with('attachments')->oldest('id');
        if ($since) {
            $query->where('id', '>', (int) $since);
        }

        $messages = $query->get();
        $chat->markReadForRecipient($conversation, 'applicant');

        return response()->json([
            'messages' => $messages->map(fn ($message) => $chat->payload($message))->values(),
        ]);
    }

    private function applicationByToken(string $token): AgentApplication
    {
        return AgentApplication::query()
            ->with(['licenseStates', 'languages', 'files', 'applicant', 'primaryLicenseState'])
            ->where('view_token', $token)
            ->firstOrFail();
    }

    private function chatOpen(AgentApplication $application): bool
    {
        return $application->interview_sent_at !== null;
    }

    public function confirmInterview(string $token, AgentApplicationFlowService $flow)
    {
        try {
            $application = $flow->confirmInterviewByToken($token);
        } catch (Throwable $e) {
            return response()->view('Template::agent_interview_confirm', [
                'pageTitle' => __('Interview confirmation'),
                'ok' => false,
                'declined' => false,
                'message' => $e->getMessage(),
                'application' => null,
            ], 422);
        }

        return view('Template::agent_interview_confirm', [
            'pageTitle' => __('Interview confirmation'),
            'ok' => true,
            'declined' => false,
            'message' => __('Thank you. Your interview is confirmed.'),
            'application' => $application,
        ]);
    }

    public function declineInterview(string $token, AgentApplicationFlowService $flow)
    {
        try {
            $application = $flow->declineInterviewByToken($token);
        } catch (Throwable $e) {
            return response()->view('Template::agent_interview_confirm', [
                'pageTitle' => __('Interview response'),
                'ok' => false,
                'declined' => true,
                'message' => $e->getMessage(),
                'application' => null,
            ], 422);
        }

        return view('Template::agent_interview_confirm', [
            'pageTitle' => __('Interview response'),
            'ok' => true,
            'declined' => true,
            'message' => __('Thank you. We received your decline and will reschedule soon.'),
            'application' => $application,
        ]);
    }
}
