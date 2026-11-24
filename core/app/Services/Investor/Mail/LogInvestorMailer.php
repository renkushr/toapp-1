<?php

namespace App\Services\Investor\Mail;

use App\Models\InvestorInvitation;
use Illuminate\Support\Facades\Log;

/**
 * Dev / dry-run mailer: logs the invitation payload and never hits the network.
 */
class LogInvestorMailer implements InvestorMailer
{
    public function sendInvitationCode(InvestorInvitation $invitation): void
    {
        Log::info('Investor invitation email (log driver)', [
            'driver' => 'log',
            'to' => $invitation->email,
            'name' => $invitation->name,
            'code' => $invitation->code,
            'expires_at' => optional($invitation->expires_at)?->toIso8601String(),
            'signup_url' => investorPortalUrl('register'),
        ]);
    }
}
