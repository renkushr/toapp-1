<?php

namespace App\Services\Investor;

use App\Models\Admin;
use App\Models\AdminNotification;
use App\Models\InvestorAuditLog;
use App\Models\InvestorInvitation;
use App\Services\Investor\Mail\InvestorMailer;

class InvitationService
{
    public function __construct(private InvestorMailer $mailer)
    {
    }

    public function create(string $name, string $email, Admin $admin): InvestorInvitation
    {
        $email = strtolower(trim($email));

        $open = InvestorInvitation::query()
            ->where('email', $email)
            ->whereIn('status', [
                InvestorInvitation::STATUS_PENDING,
                InvestorInvitation::STATUS_RESEND_REQUESTED,
                InvestorInvitation::STATUS_EXPIRED,
            ])
            ->latest('id')
            ->first();

        if ($open && $open->status !== InvestorInvitation::STATUS_USED) {
            $invitation = $open;
            $invitation->name = $name;
            $invitation->created_by_admin_id = $invitation->created_by_admin_id ?: $admin->id;
        } else {
            $invitation = new InvestorInvitation([
                'name' => $name,
                'email' => $email,
                'created_by_admin_id' => $admin->id,
            ]);
        }

        $invitation->code = InvestorInvitation::generateCode();
        $invitation->status = InvestorInvitation::STATUS_PENDING;
        $invitation->expires_at = now()->addDays(7);
        $invitation->resend_requested_at = null;
        $invitation->send_count = (int) $invitation->send_count + 1;
        $invitation->save();

        $this->mailer->sendInvitationCode($invitation);

        InvestorAuditLog::record(
            'invitation.created',
            'admin',
            $admin->id,
            InvestorInvitation::class,
            $invitation->id,
            ['email' => $email, 'code' => $invitation->code]
        );

        return $invitation;
    }

    public function resend(InvestorInvitation $invitation, Admin $admin): InvestorInvitation
    {
        abort_if($invitation->status === InvestorInvitation::STATUS_USED, 422, 'Invitation already used.');
        abort_if($invitation->status === InvestorInvitation::STATUS_REVOKED, 422, 'Invitation was revoked.');

        $oldCode = $invitation->code;
        $invitation->refreshCode(7);
        $invitation->resent_by_admin_id = $admin->id;
        $invitation->save();

        $this->mailer->sendInvitationCode($invitation);

        InvestorAuditLog::record(
            'invitation.resent',
            'admin',
            $admin->id,
            InvestorInvitation::class,
            $invitation->id,
            ['old_code' => $oldCode, 'new_code' => $invitation->code]
        );

        return $invitation;
    }

    public function requestResend(string $email): InvestorInvitation
    {
        $email = strtolower(trim($email));

        $invitation = InvestorInvitation::query()
            ->where('email', $email)
            ->whereIn('status', [
                InvestorInvitation::STATUS_PENDING,
                InvestorInvitation::STATUS_RESEND_REQUESTED,
                InvestorInvitation::STATUS_EXPIRED,
            ])
            ->latest('id')
            ->first();

        abort_unless($invitation, 404, 'No invitation found for this email.');
        abort_if($invitation->status === InvestorInvitation::STATUS_USED, 422, 'This invitation was already used.');
        abort_if($invitation->status === InvestorInvitation::STATUS_REVOKED, 422, 'This invitation was revoked.');
        abort_unless($invitation->isExpired() || $invitation->status === InvestorInvitation::STATUS_EXPIRED, 422, 'This code is still valid. Please use it to sign up.');

        $invitation->status = InvestorInvitation::STATUS_RESEND_REQUESTED;
        $invitation->resend_requested_at = now();
        $invitation->save();

        $notice = new AdminNotification();
        $notice->user_id = 0;
        $notice->title = 'Investor resend requested: ' . $invitation->email;
        $notice->click_url = adminPortalUrl('investor/invitations?status=' . InvestorInvitation::STATUS_RESEND_REQUESTED);
        $notice->save();

        InvestorAuditLog::record(
            'invitation.resend_requested',
            'investor',
            null,
            InvestorInvitation::class,
            $invitation->id,
            ['email' => $email]
        );

        return $invitation;
    }
}
