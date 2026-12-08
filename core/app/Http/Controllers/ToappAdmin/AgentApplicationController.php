<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentApplicant;
use App\Models\AgentApplication;
use App\Models\AgentLicenseState;
use App\Models\AgentPasswordResetRequest;
use App\Services\AgentApplicationFlowService;
use App\Services\AgentChatService;
use App\Services\AgentInterviewService;
use App\Services\AgentRecruitmentMail;
use App\Support\AdminAudit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Throwable;

class AgentApplicationController extends Controller
{
    public function __construct(
        private AgentChatService $chatService,
        private AgentInterviewService $interviewService,
        private AgentApplicationFlowService $flowService,
        private AgentRecruitmentMail $recruitmentMail
    ) {
    }

    public function index(Request $request)
    {
        $states = AgentLicenseState::query()->orderBy('sort_order')->orderBy('name')->get();
        $stateCode = strtoupper(trim((string) $request->get('state', '')));

        $selectedState = $stateCode !== ''
            ? $states->first(fn ($s) => strtoupper((string) $s->code) === $stateCode)
            : null;

        $counts = AgentApplication::query()
            ->selectRaw('primary_license_state_id, status, count(*) as total')
            ->whereNotNull('primary_license_state_id')
            ->groupBy('primary_license_state_id', 'status')
            ->get()
            ->groupBy('primary_license_state_id');

        $stateCards = $states->map(function (AgentLicenseState $state) use ($counts) {
            $rows = $counts->get($state->id, collect());
            $red = 0;
            $green = 0;
            foreach ($rows as $row) {
                $status = (string) $row->status;
                $normalized = match ($status) {
                    'pending' => AgentApplication::STATUS_REGISTERED,
                    'interviewing' => AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
                    'approved' => AgentApplication::STATUS_AGENT_CONFIRMED,
                    default => $status,
                };
                if (in_array($normalized, [AgentApplication::STATUS_AGENT_CONFIRMED, AgentApplication::STATUS_APPROVED], true)) {
                    $green += (int) $row->total;
                } elseif ($normalized !== AgentApplication::STATUS_REJECTED
                    && $normalized !== AgentApplication::STATUS_INTERVIEW_CONFIRMED) {
                    $red += (int) $row->total;
                }
            }

            return [
                'id' => $state->id,
                'code' => $state->code,
                'name' => $state->name,
                'red' => $red,
                'green' => $green,
            ];
        });

        if (!$selectedState) {
            $firstWithApps = $stateCards->first(fn ($c) => ($c['red'] + $c['green']) > 0);
            $selectedState = $firstWithApps
                ? $states->firstWhere('id', $firstWithApps['id'])
                : $states->first();
        }

        $sort = $request->query('sort') === 'newest' ? 'newest' : 'oldest';
        $statusOptions = [
            'all' => __('All statuses'),
            AgentApplication::STATUS_REGISTERED => __('Registered'),
            AgentApplication::STATUS_CONFIRM_INFORMATION => __('Confirm information'),
            AgentApplication::STATUS_INTERVIEW_CONFIRMATION => __('Interview confirmation'),
            AgentApplication::STATUS_UNCONFIRMED => __('Unconfirmed'),
            AgentApplication::STATUS_INTERVIEW_CONFIRMED => __('Interview confirmed'),
            AgentApplication::STATUS_AGENT_CONFIRMED => __('Agent confirmed'),
            AgentApplication::STATUS_REJECTED => __('Rejected'),
        ];
        $status = (string) $request->query('status', 'all');
        if (!array_key_exists($status, $statusOptions)) {
            $status = 'all';
        }
        $resetOnly = $request->query('reset') === 'pending';

        $applications = collect();
        $pendingResetCount = 0;
        if ($selectedState) {
            $query = AgentApplication::query()
                ->with([
                    'applicant.agent.pendingPasswordResetRequest',
                    'primaryLicenseState',
                    'licenseStates',
                    'languages',
                    'files',
                ])
                ->where('primary_license_state_id', $selectedState->id);

            if ($status !== 'all') {
                $query->whereIn('status', $this->statusFilterValues($status));
            }

            if ($sort === 'newest') {
                $query->orderByDesc('created_at')->orderByDesc('id');
            } else {
                $query->orderBy('created_at')->orderBy('id');
            }

            $applications = $query->get();
            $pendingResetCount = $applications
                ->filter(fn (AgentApplication $application) => (bool) $application->applicant?->agent?->pendingPasswordResetRequest)
                ->count();

            if ($resetOnly) {
                $applications = $applications
                    ->filter(fn (AgentApplication $application) => (bool) $application->applicant?->agent?->pendingPasswordResetRequest)
                    ->values();
            }
        }

        return view('toapp_admin.agent_applications.index', [
            'pageTitle' => __('Agent Applications'),
            'states' => $stateCards,
            'selectedState' => $selectedState,
            'applications' => $applications,
            'sort' => $sort,
            'status' => $status,
            'statusOptions' => $statusOptions,
            'resetOnly' => $resetOnly,
            'pendingResetCount' => $pendingResetCount,
            'listQuery' => array_filter([
                'sort' => $sort !== 'oldest' ? $sort : null,
                'status' => $status !== 'all' ? $status : null,
                'reset' => $resetOnly ? 'pending' : null,
            ]),
        ]);
    }

    /**
     * @return list<string>
     */
    private function statusFilterValues(string $status): array
    {
        return match ($status) {
            AgentApplication::STATUS_REGISTERED => [
                AgentApplication::STATUS_REGISTERED,
                AgentApplication::STATUS_PENDING,
            ],
            AgentApplication::STATUS_INTERVIEW_CONFIRMATION => [
                AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
                AgentApplication::STATUS_INTERVIEWING,
            ],
            AgentApplication::STATUS_AGENT_CONFIRMED => [
                AgentApplication::STATUS_AGENT_CONFIRMED,
                AgentApplication::STATUS_APPROVED,
            ],
            default => [$status],
        };
    }

    public function show(AgentApplication $application)
    {
        // Keep detail page as fallback; board is primary.
        $application->load(['applicant.agent', 'licenseStates', 'languages', 'files', 'reviewer', 'primaryLicenseState']);

        return view('toapp_admin.agent_applications.show', compact('application'));
    }

    public function summary(AgentApplication $application)
    {
        $application->load(['applicant', 'licenseStates', 'languages', 'files', 'primaryLicenseState']);

        return response()->json([
            'id' => $application->id,
            'name' => $application->displayName(),
            'email' => $application->applicant?->email,
            'phone' => $application->displayValue($application->phone),
            'dob' => optional($application->date_of_birth)->format('Y-m-d'),
            'address' => $application->displayAddress(),
            'license_number' => $application->displayLicenseNumber(),
            'license_expiry' => optional($application->license_expiry)->format('Y-m-d'),
            'primary_state' => $application->primaryLicenseState
                ? $application->primaryLicenseState->code . ' — ' . $application->primaryLicenseState->name
                : null,
            'states' => $application->licenseStates->map(fn ($s) => $s->code . ' — ' . $s->name)->values(),
            'languages' => $application->languages->pluck('name')->values(),
            'files' => $application->files->map(fn ($f) => [
                'name' => $f->original_name,
                'url' => $f->url(),
                'size_kb' => round(($f->size ?: 0) / 1024, 1),
            ])->values(),
            'status' => $application->statusLabel(),
            'interview_at' => optional($application->interview_at)->timezone(config('app.timezone'))->format('Y-m-d H:i'),
            'zoom_link' => $application->zoom_link,
        ]);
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

    public function scheduleInterview(Request $request, AgentApplication $application)
    {
        $data = $request->validate([
            'interview_date' => ['required', 'date'],
            'interview_time' => ['required', 'date_format:H:i'],
            'zoom_link' => ['nullable', 'url', 'max:500'],
        ]);

        try {
            $interviewAt = Carbon::parse($data['interview_date'] . ' ' . $data['interview_time'], 'America/Los_Angeles');
            $this->flowService->scheduleInterview(
                $application,
                $interviewAt,
                (int) auth('admin')->id(),
                $data['zoom_link'] ?? null
            );
        } catch (Throwable $e) {
            return back()->withErrors(['interview_date' => $e->getMessage()])->withInput();
        }

        return back()->with('status', __('Interview invitation sent from agents@to-app.com.'));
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
            'temporary_password' => ['nullable', 'string', 'min:8', 'max:64', 'regex:/^[A-Za-z0-9]+$/'],
        ]);

        try {
            $result = $this->interviewService->approve(
                $application,
                (int) auth('admin')->id(),
                isset($data['fee_percent']) ? (float) $data['fee_percent'] : 0.0,
                $data['temporary_password'] ?? null
            );
        } catch (Throwable $e) {
            return back()->withErrors(['fee_percent' => $e->getMessage()]);
        }

        return redirect()
            ->route('toapp.admin.agents.edit', $result['agent'])
            ->with('status', __('Agent account created. Temporary password emailed. Set ZIP coverage next.'));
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

    public function sendPasswordReset(AgentApplication $application)
    {
        $application->loadMissing('applicant.agent');
        $agent = $application->applicant?->agent;
        if (!$agent) {
            return back()->withErrors(['reset' => __('Create the agent account before sending a password reset.')]);
        }

        $requestRow = AgentPasswordResetRequest::query()
            ->where('agent_id', $agent->id)
            ->pending()
            ->latest('id')
            ->first();

        if (!$requestRow) {
            // Allow admin to force-send even without pending request.
            $requestRow = AgentPasswordResetRequest::create([
                'agent_id' => $agent->id,
                'status' => AgentPasswordResetRequest::STATUS_PENDING,
                'requested_at' => now(),
            ]);
        }

        $temporaryPassword = $this->interviewService->generateTemporaryPassword();
        $agent->update([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
        ]);

        $this->recruitmentMail->passwordReset(
            $agent->email,
            $agent->name,
            $agent->username,
            $temporaryPassword,
            route('toapp.agent.login')
        );

        $requestRow->update([
            'status' => AgentPasswordResetRequest::STATUS_SENT,
            'processed_at' => now(),
            'processed_by' => auth('admin')->id(),
        ]);

        AdminAudit::record('agent.password_reset_sent', $agent, [
            'application_id' => $application->id,
        ]);

        return back()->with('status', __('Temporary password emailed to the agent.'));
    }
}
