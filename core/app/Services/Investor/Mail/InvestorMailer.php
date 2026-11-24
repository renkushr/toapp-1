<?php

namespace App\Services\Investor\Mail;

use App\Models\InvestorInvitation;

interface InvestorMailer
{
    /**
     * Send (or queue) an invitation code email.
     *
     * @throws \Throwable when delivery fails and the caller should surface the error
     */
    public function sendInvitationCode(InvestorInvitation $invitation): void;
}
