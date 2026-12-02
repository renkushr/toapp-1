<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Http\Controllers\Controller;
use App\Models\AgentApplicant;
use App\Models\AgentApplication;
use App\Services\AgentApplicationFlowService;
use App\Services\AgentChatService;
use App\Services\AgentInterviewService;
use App\Support\AdminAudit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

class AgentApplicationController extends Controller
{
    public function __construct(
        private AgentChatService $chatService,
        private AgentInterviewService $interviewService,
        private AgentApplicationFlowService $flowService
    ) {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $status = trim((string) $request->get('status', ''));

        $applications = AgentApplication::query()
            ->with(['applicant', 'licenseStates', 'languages'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('license_number', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%")
                        ->orWhereHas('applicant', fn ($a) => $a->where('email', 'like', "%{$q}%"));
                });
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('toapp_admin.agent_applications.index', compact('applications', 'q', 'status'));
    }

    public function show(AgentApplication $application)
    {
        $application->load(['applicant', 'licenseStates', 'languages', 'files', 'reviewer']);

        return view('toapp_admin.agent_applications.show', compact('application'));
    }

    public function chat(AgentApplication $application)
    {
        $application->load(['applicant', 'licenseStates', 'languages']);
        abort_unless($application->applicant, 404);

        $conversation = $this->interviewService->findOrCreateConversation($application->applicant);

        $messages = $conversation->messages()->with('attachments')->oldest('id')->get();
        $this->chatService->markReadForRecipient($conversation, 'admin');

        return view('toapp_admin.agent_applications.chat', [
            'application' => $application,
            'conversation' => $conversation,
            'messages' => $messages,
        ]);
    }

    public function confirmInformation(AgentApplication $application)
    {
        try {
            $this->flowService->confirmInformation($application, (int) auth('admin')->id());
        } catch (Throwable $e) {
            return back()->withErrors(['flow' => $e->getMessage()]);
        }

        return back()->with('status', __('Information confirmed. Email sent to the applicant from agents@to-app.com.'));
    }

    public function scheduleInterview(Request $request, AgentApplication $application)
    {
        $data = $request->validate([
            'interview_date' => ['required', 'date'],
            'interview_time' => ['required', 'date_format:H:i'],
        ]);

        try {
            $interviewAt = Carbon::parse($data['interview_date'] . ' ' . $data['interview_time'], config('app.timezone'));
            $this->flowService->scheduleInterview($application, $interviewAt, (int) auth('admin')->id());
        } catch (Throwable $e) {
            return back()->withErrors(['interview_date' => $e->getMessage()])->withInput();
        }

        return back()->with('status', __('Interview schedule sent to the applicant from agents@to-app.com.'));
    }

    public function sendChat(Request $request, AgentApplication $application)
    {
        abort_unless($application->applicant, 404);

        $conversation = $this->interviewService->findOrCreateConversation($application->applicant);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file'],
        ]);

        $this->chatService->validateOutgoing($validated['message'] ?? null, $request->file('attachments'));

        $message = $this->chatService->send(
            $conversation,
            'admin',
            (int) auth('admin')->id(),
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

    public function chatMessages(AgentApplication $application)
    {
        abort_unless($application->applicant, 404);
        $conversation = $this->interviewService->findOrCreateConversation($application->applicant);
        $since = request()->query('since');

        $query = $conversation->messages()->with('attachments')->oldest('id');
        if ($since) {
            $query->where('id', '>', (int) $since);
        }

        $messages = $query->get();
        $this->chatService->markReadForRecipient($conversation, 'admin');

        return response()->json([
            'messages' => $messages->map(fn ($m) => $this->chatService->payload($m))->values(),
        ]);
    }

    public function approve(Request $request, AgentApplication $application)
    {
        $data = $request->validate([
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $agent = $this->interviewService->approve(
                $application,
                (int) auth('admin')->id(),
                isset($data['fee_percent']) ? (float) $data['fee_percent'] : 0.0
            );
        } catch (Throwable $e) {
            return back()->withErrors(['fee_percent' => $e->getMessage()]);
        }

        return redirect()
            ->route('toapp.admin.agents.edit', $agent)
            ->with('status', __('Applicant approved. Set ZIP coverage, then the agent can sign in with the same email/password.'));
    }

    public function reject(Request $request, AgentApplication $application)
    {
        $data = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($application->isRejected()) {
            return back()->withErrors(['rejection_reason' => __('Application is already rejected.')]);
        }

        if ($application->isTerminalApproved()) {
            return back()->withErrors(['rejection_reason' => __('Approved applications cannot be rejected.')]);
        }

        $application->update([
            'status' => AgentApplication::STATUS_REJECTED,
            'rejection_reason' => $data['rejection_reason'] ?? null,
            'rejected_at' => now(),
            'reviewed_by' => auth('admin')->id(),
        ]);

        $application->applicant?->update([
            'status' => AgentApplicant::STATUS_REJECTED,
        ]);

        AdminAudit::record('agent_application.rejected', $application, [
            'email' => $application->applicant?->email,
            'reason' => $data['rejection_reason'] ?? null,
        ]);

        return back()->with('status', __('Application rejected. This email cannot apply again.'));
    }
}
