<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentApplicant;
use App\Models\AgentApplication;
use App\Models\AgentConversation;
use App\Support\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AgentInterviewService
{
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

    public function approve(AgentApplication $application, int $adminId, ?float $feePercent = 0): Agent
    {
        if ($application->status === AgentApplication::STATUS_APPROVED) {
            throw new RuntimeException('Application already approved.');
        }

        if ($application->status === AgentApplication::STATUS_REJECTED) {
            throw new RuntimeException('Rejected applications cannot be approved.');
        }

        $application->loadMissing('applicant');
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

        $agent = null;

        DB::transaction(function () use ($application, $applicant, $adminId, $feePercent, $primaryLicense, &$agent) {
            $username = $this->uniqueUsername($applicant->email, $application->fullName());

            $agent = Agent::create([
                'name' => $application->fullName(),
                'email' => $applicant->email,
                'username' => $username,
                'license_no' => $primaryLicense,
                'fee_percent' => $feePercent ?? 0,
                'password' => $applicant->password, // already hashed
                'status' => true,
            ]);

            $application->update([
                'status' => AgentApplication::STATUS_APPROVED,
                'approved_at' => now(),
                'reviewed_by' => $adminId,
            ]);

            $applicant->update([
                'status' => AgentApplicant::STATUS_APPROVED,
                'agent_id' => $agent->id,
            ]);

            AdminAudit::record('agent_application.approved', $application, [
                'agent_id' => $agent->id,
                'email' => $agent->email,
                'username' => $agent->username,
            ]);
        });

        return $agent;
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
