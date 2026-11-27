<?php

namespace App\Http\Controllers\AgentApplicant;

use App\Models\AgentApplication;
use App\Services\AgentChatService;
use App\Services\AgentInterviewService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class InterviewChatController extends Controller
{
    public function __construct(
        private AgentChatService $chatService,
        private AgentInterviewService $interviewService
    ) {
    }

    public function show()
    {
        $applicant = Auth::guard('agent_applicant')->user();
        $application = $applicant->application;
        $conversation = $this->interviewService->findOrCreateConversation($applicant);

        if ($application && $application->status === AgentApplication::STATUS_PENDING) {
            $application->update(['status' => AgentApplication::STATUS_INTERVIEWING]);
        }

        $messages = $conversation->messages()->with('attachments')->oldest('id')->get();
        $this->chatService->markReadForRecipient($conversation, 'applicant');

        return view('agent_applicant.chat', [
            'pageTitle' => __('Interview chat'),
            'applicant' => $applicant,
            'application' => $application,
            'conversation' => $conversation,
            'messages' => $messages,
        ]);
    }

    public function send(Request $request)
    {
        $applicant = Auth::guard('agent_applicant')->user();
        $conversation = $this->interviewService->findOrCreateConversation($applicant);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file'],
        ]);

        $this->chatService->validateOutgoing($validated['message'] ?? null, $request->file('attachments'));

        $message = $this->chatService->send(
            $conversation,
            'applicant',
            $applicant->id,
            $validated['message'] ?? null,
            $request->file('attachments', [])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $this->chatService->payload($message),
            ]);
        }

        return back()->with('status', __('Message sent.'));
    }

    public function messages()
    {
        $applicant = Auth::guard('agent_applicant')->user();
        $conversation = $this->interviewService->findOrCreateConversation($applicant);
        $since = request()->query('since');

        $query = $conversation->messages()->with('attachments')->oldest('id');
        if ($since) {
            $query->where('id', '>', (int) $since);
        }

        $messages = $query->get();
        $this->chatService->markReadForRecipient($conversation, 'applicant');

        return response()->json([
            'messages' => $messages->map(fn ($m) => $this->chatService->payload($m))->values(),
        ]);
    }
}
