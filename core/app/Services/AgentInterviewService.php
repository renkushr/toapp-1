<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentApplicant;
use App\Models\AgentApplication;
use App\Models\AgentConversation;
use App\Support\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class AgentInterviewService
{
    public function __construct(private AgentRecruitmentMail $recruitmentMail)
    {
    }

    public function findOrCreateConversation(AgentApplicant $applicant): AgentConversation
    {
        $existing = AgentConversation::query()
            ->where('type', 'interview')
            ->where('applicant_id', $applicant->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return AgentConversation::create([
            'type' => 'interview',
            'agent_id' => null,
            'user_id' => null,
            'applicant_id' => $applicant->id,
            'last_message_at' => now(),
        ]);
    }

    /**
     * @return array{agent: Agent, temporary_password: string}
     */
    public function approve(AgentApplication $application, int $adminId, ?float $feePercent = 0, ?string $temporaryPassword = null): array
    {
        if ($application->isTerminalApproved()) {
            throw new RuntimeException('Application already approved.');
        }

        if ($application->isRejected()) {
            throw new RuntimeException('Rejected applications cannot be approved.');
        }

        if ($application->flowStatus() !== AgentApplication::STATUS_INTERVIEW_CONFIRMED) {
            throw new RuntimeException('Confirm the interview before creating the agent account.');
        }

        $application->loadMissing(['applicant', 'primaryLicenseState']);
        $applicant = $application->applicant;
        if (!$applicant) {
            throw new RuntimeException('Applicant account missing.');
        }

        if (Agent::where('email', $applicant->email)->exists()) {
            throw new RuntimeException('An agent with this email already exists.');
        }

        $primaryLicense = strtoupper(trim((string) str($application->license_number)->before(',')));
        if ($primaryLicense === '') {
            $primaryLicense = strtoupper(trim($application->license_number));
        }

        if (Agent::where('license_no', $primaryLicense)->exists()) {
            throw new RuntimeException('An agent with this license number already exists.');
        }

        $temporaryPassword = $this->acceptedTemporaryPassword($temporaryPassword);
        $agent = null;
        $username = null;

        DB::transaction(function () use (
            $application,
            $applicant,
            $adminId,
            $feePercent,
            $primaryLicense,
            $temporaryPassword,
            &$agent,
            &$username
        ) {
            $username = $this->uniqueUsername($applicant->email, $application->fullName());

            $agent = Agent::create([
                'name' => $application->fullName(),
                'email' => $applicant->email,
                'username' => $username,
                'license_no' => $primaryLicense,
                'fee_percent' => $feePercent ?? 0,
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'status' => true,
            ]);

            $application->update([
                'status' => AgentApplication::STATUS_AGENT_CONFIRMED,
                'approved_at' => now(),
                'reviewed_by' => $adminId,
            ]);

            $applicant->update([
                'status' => AgentApplicant::STATUS_APPROVED,
                'agent_id' => $agent->id,
                'password' => Hash::make(Str::random(64)),
            ]);

            AdminAudit::record('agent_application.approved', $application, [
                'agent_id' => $agent->id,
                'email' => $agent->email,
                'username' => $agent->username,
            ]);
        });

        $primaryState = $application->primaryLicenseState;
        $primaryLabel = $primaryState
            ? trim($primaryState->code . ' — ' . $primaryState->name)
            : '—';

        $this->recruitmentMail->agentAccepted(
            $application->fresh(['applicant']),
            (string) $username,
            $temporaryPassword,
            route('toapp.agent.login'),
            $primaryLabel
        );

        return [
            'agent' => $agent,
            'temporary_password' => $temporaryPassword,
        ];
    }

    private function acceptedTemporaryPassword(?string $password): string
    {
        $password = trim((string) $password);
        if ($password === '') {
            return $this->generateTemporaryPassword();
        }

        if (!preg_match('/^[A-Za-z0-9]{8,64}$/', $password)) {
            throw new RuntimeException('Temporary password must be 8–64 letters or numbers.');
        }

        return $password;
    }

    public function generateTemporaryPassword(int $length = 12): string
    {
        // Readable single-use password (no ambiguous chars).
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
    }

    private function uniqueUsername(string $email, string $fullName): string
    {
        $base = Str::slug(Str::before($email, '@')) ?: Str::slug($fullName) ?: 'agent';
        $base = Str::limit(preg_replace('/[^A-Za-z0-9_\-]/', '', $base) ?: 'agent', 60, '');
        $candidate = $base;
        $i = 1;

        while (Agent::where('username', $candidate)->exists()) {
            $candidate = Str::limit($base, 55, '') . $i;
            $i++;
        }

        return $candidate;
    }
}
