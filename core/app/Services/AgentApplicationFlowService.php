<?php

namespace App\Services;

use App\Models\AgentApplication;
use App\Support\AdminAudit;
use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class AgentApplicationFlowService
{
    public function __construct(
        private AgentMailService $mail,
        private AgentRecruitmentMail $recruitmentMail
    ) {
    }

    public function ensureViewToken(AgentApplication $application): string
    {
        if ($application->view_token) {
            return $application->view_token;
        }

        $token = Str::lower((string) Str::ulid());
        $application->update(['view_token' => $token]);

        return $token;
    }

    public function publicViewUrl(AgentApplication $application): string
    {
        return agentSiteUrl('application/view/' . $this->ensureViewToken($application));
    }

    public function scheduleInterview(
        AgentApplication $application,
        Carbon $interviewAt,
        int $adminId,
        ?string $zoomLink = null
    ): void {
        $application->loadMissing('applicant');
        $status = $application->flowStatus();

        $allowed = [
            AgentApplication::STATUS_REGISTERED,
            AgentApplication::STATUS_PENDING,
            AgentApplication::STATUS_CONFIRM_INFORMATION, // legacy leftover
            AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
            AgentApplication::STATUS_INTERVIEW_CONFIRMED,
            AgentApplication::STATUS_UNCONFIRMED,
            AgentApplication::STATUS_INTERVIEWING,
        ];

        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('This application cannot be scheduled for an interview right now.');
        }

        if ($interviewAt->lessThanOrEqualTo(now())) {
            throw new RuntimeException('Interview time must be in the future.');
        }

        // Keep one stable token per application so links never expire: every
        // link ever emailed resolves to the latest appointment the admin sent.
        $token = $application->interview_confirm_token ?: Str::lower((string) Str::ulid());
        $confirmUrl = agentSiteUrl('application/interview/' . $token);
        $declineUrl = agentSiteUrl('application/interview/' . $token . '/decline');
        $chatUrl = $this->publicViewUrl($application);

        $application->update([
            'status' => AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
            'interview_at' => $interviewAt,
            'interview_sent_at' => now(),
            'interview_confirmed_at' => null,
            'interview_declined_at' => null,
            'interview_confirm_token' => $token,
            'zoom_link' => filled($zoomLink) ? $zoomLink : null,
            'reviewed_by' => $adminId,
        ]);

        $this->recruitmentMail->interviewInvitation(
            $application->fresh(['applicant']),
            $interviewAt,
            $confirmUrl,
            $declineUrl,
            $chatUrl
        );

        AdminAudit::record('agent_application.interview_scheduled', $application, [
            'email' => $application->applicant?->email,
            'interview_at' => $interviewAt->toIso8601String(),
        ]);
    }

    public function confirmInterviewByToken(string $token): AgentApplication
    {
        $application = AgentApplication::query()
            ->where('interview_confirm_token', $token)
            ->first();

        if (!$application) {
            throw new RuntimeException('Invalid interview link.');
        }

        if ($application->status === AgentApplication::STATUS_INTERVIEW_CONFIRMED) {
            return $application;
        }

        if (!in_array($application->flowStatus(), [
            AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
            AgentApplication::STATUS_UNCONFIRMED,
        ], true)) {
            throw new RuntimeException('This interview can no longer be confirmed.');
        }

        // Atomic transition: email scanners / double clicks can hit this link several
        // times at once. Only the request that actually flips the row sends the email.
        $updated = AgentApplication::query()
            ->whereKey($application->getKey())
            ->whereIn('status', [
                AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
                AgentApplication::STATUS_INTERVIEWING,
                AgentApplication::STATUS_UNCONFIRMED,
            ])
            ->update([
                'status' => AgentApplication::STATUS_INTERVIEW_CONFIRMED,
                'interview_confirmed_at' => now(),
                'interview_declined_at' => null,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return $application->fresh();
        }

        try {
            $this->ensureViewToken($application);
            $this->recruitmentMail->interviewConfirmed($application->fresh(['applicant']));
        } catch (\Throwable $e) {
            report($e);
        }

        return $application->fresh();
    }

    public function declineInterviewByToken(string $token): AgentApplication
    {
        $application = AgentApplication::query()
            ->where('interview_confirm_token', $token)
            ->first();

        if (!$application) {
            throw new RuntimeException('Invalid interview link.');
        }

        if ($application->flowStatus() === AgentApplication::STATUS_UNCONFIRMED
            && $application->interview_declined_at) {
            return $application;
        }

        if (!in_array($application->flowStatus(), [
            AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
            AgentApplication::STATUS_INTERVIEW_CONFIRMED,
            AgentApplication::STATUS_UNCONFIRMED,
        ], true)) {
            throw new RuntimeException('This interview can no longer be declined.');
        }

        // Atomic transition (see confirmInterviewByToken): send the decline email once.
        $updated = AgentApplication::query()
            ->whereKey($application->getKey())
            ->where('status', $application->status)
            ->whereNull('interview_declined_at')
            ->update([
                'status' => AgentApplication::STATUS_UNCONFIRMED,
                'interview_declined_at' => now(),
                'interview_confirmed_at' => null,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return $application->fresh();
        }

        try {
            $this->recruitmentMail->interviewDeclined($application->fresh(['applicant']));
        } catch (\Throwable $e) {
            report($e);
        }

        AdminAudit::record('agent_application.interview_declined', $application, [
            'email' => $application->applicant?->email,
        ]);

        return $application->fresh();
    }
}
