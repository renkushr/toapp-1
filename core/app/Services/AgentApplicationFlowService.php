<?php

namespace App\Services;

use App\Models\AgentApplication;
use App\Support\AdminAudit;
use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class AgentApplicationFlowService
{
    public function __construct(private AgentMailService $mail)
    {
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

    public function confirmInformation(AgentApplication $application, int $adminId): void
    {
        $application->loadMissing('applicant');
        $status = $application->flowStatus();

        if (!in_array($status, [
            AgentApplication::STATUS_REGISTERED,
            AgentApplication::STATUS_PENDING, // legacy safety
        ], true)) {
            throw new RuntimeException('Information was already confirmed for this application.');
        }

        $email = strtolower(trim((string) $application->applicant?->email));
        if ($email === '' || str_ends_with($email, '@agents.pending')) {
            throw new RuntimeException('Applicant email is missing. Update the applicant email before confirming.');
        }

        $this->ensureViewToken($application);

        $application->update([
            'status' => AgentApplication::STATUS_CONFIRM_INFORMATION,
            'information_confirmed_at' => now(),
            'reviewed_by' => $adminId,
        ]);

        $this->mail->send(
            $email,
            $application->fullName(),
            'To-App received your agent application',
            '<p>Our team has confirmed that we received your application information.</p>'
            . '<p>We will contact you with the next steps for your interview.</p>'
        );

        AdminAudit::record('agent_application.confirm_information', $application, [
            'email' => $email,
        ]);
    }

    public function scheduleInterview(AgentApplication $application, Carbon $interviewAt, int $adminId): void
    {
        $application->loadMissing('applicant');
        $status = $application->flowStatus();

        $allowed = [
            AgentApplication::STATUS_CONFIRM_INFORMATION,
            AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
            AgentApplication::STATUS_UNCONFIRMED,
            AgentApplication::STATUS_INTERVIEWING, // legacy
        ];

        if (!in_array($status, $allowed, true)) {
            throw new RuntimeException('Confirm information first, then schedule the interview.');
        }

        $email = strtolower(trim((string) $application->applicant?->email));
        if ($email === '' || str_ends_with($email, '@agents.pending')) {
            throw new RuntimeException('Applicant email is missing.');
        }

        if ($interviewAt->lessThanOrEqualTo(now())) {
            throw new RuntimeException('Interview time must be in the future.');
        }

        $token = Str::lower((string) Str::ulid());
        $confirmUrl = agentSiteUrl('application/interview/' . $token);

        $application->update([
            'status' => AgentApplication::STATUS_INTERVIEW_CONFIRMATION,
            'interview_at' => $interviewAt,
            'interview_sent_at' => now(),
            'interview_confirmed_at' => null,
            'interview_confirm_token' => $token,
            'reviewed_by' => $adminId,
        ]);

        $when = $interviewAt->timezone(config('app.timezone', 'UTC'))->format('D, M j, Y · g:i A T');

        $this->mail->send(
            $email,
            $application->fullName(),
            'To-App interview schedule',
            '<p>Your interview has been scheduled.</p>'
            . '<p style="margin:16px 0;padding:14px 16px;border-radius:12px;background:#f5faff;border:1px solid #bfdbfe;">'
            . '<strong>Date &amp; time:</strong><br>' . e($when)
            . '</p>'
            . '<p><a href="' . e($confirmUrl) . '" style="display:inline-block;padding:12px 18px;border-radius:12px;background:#1268f3;color:#fff;text-decoration:none;font-weight:700;">Confirm interview</a></p>'
            . '<p style="color:#64748b;font-size:14px;">If you do not confirm, your status remains Unconfirmed and our team can send a new schedule.</p>'
        );

        AdminAudit::record('agent_application.interview_scheduled', $application, [
            'email' => $email,
            'interview_at' => $interviewAt->toIso8601String(),
        ]);
    }

    public function confirmInterviewByToken(string $token): AgentApplication
    {
        $application = AgentApplication::query()
            ->where('interview_confirm_token', $token)
            ->first();

        if (!$application) {
            throw new RuntimeException('Invalid or expired interview link.');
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

        $application->update([
            'status' => AgentApplication::STATUS_INTERVIEW_CONFIRMED,
            'interview_confirmed_at' => now(),
        ]);

        return $application;
    }
}
