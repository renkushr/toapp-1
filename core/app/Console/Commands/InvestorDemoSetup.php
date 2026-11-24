<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\InvestorInvitation;
use App\Models\InvestorPackage;
use App\Services\Investor\InvitationService;
use Illuminate\Console\Command;

class InvestorDemoSetup extends Command
{
    protected $signature = 'investor:demo-setup
        {--email=investor.demo@to-app.com : Invitation email}
        {--name=Demo Investor : Invitation name}
        {--skip-email : Do not send the invitation email}';

    protected $description = 'Create a sample investor package + invitation for end-to-end testing';

    public function handle(InvitationService $invitations): int
    {
        $admin = Admin::query()->orderBy('id')->first();
        if (!$admin) {
            $this->error('No admin account found. Create an admin first.');

            return self::FAILURE;
        }

        $package = InvestorPackage::query()->firstOrCreate(
            ['name' => 'Demo Growth Package'],
            [
                'description' => 'Sample investor package for testing. Amounts must be multiples of $100.',
                'min_amount' => 100,
                'max_amount' => 5000,
                'status' => true,
                'sort_order' => 1,
            ]
        );

        $email = strtolower(trim((string) $this->option('email')));
        $name = trim((string) $this->option('name'));

        if ($this->option('skip-email')) {
            $invitation = InvestorInvitation::query()
                ->where('email', $email)
                ->whereIn('status', [
                    InvestorInvitation::STATUS_PENDING,
                    InvestorInvitation::STATUS_RESEND_REQUESTED,
                    InvestorInvitation::STATUS_EXPIRED,
                ])
                ->latest('id')
                ->first() ?: new InvestorInvitation([
                    'email' => $email,
                    'created_by_admin_id' => $admin->id,
                ]);

            $invitation->name = $name;
            $invitation->code = InvestorInvitation::generateCode();
            $invitation->status = InvestorInvitation::STATUS_PENDING;
            $invitation->expires_at = now()->addDays(7);
            $invitation->resend_requested_at = null;
            $invitation->send_count = (int) $invitation->send_count + 1;
            $invitation->created_by_admin_id = $invitation->created_by_admin_id ?: $admin->id;
            $invitation->save();
        } else {
            try {
                $invitation = $invitations->create($name, $email, $admin);
            } catch (\Throwable $e) {
                $this->warn('Email send failed: ' . $e->getMessage());
                $this->warn('Creating invitation without email…');

                $invitation = InvestorInvitation::query()
                    ->where('email', $email)
                    ->latest('id')
                    ->first();

                if (!$invitation) {
                    return self::FAILURE;
                }
            }
        }

        $portal = investorPortalUrl();
        $this->newLine();
        $this->info('Investor demo data ready');
        $this->line('Portal:      ' . $portal);
        $this->line('Register:    ' . investorPortalUrl('register'));
        $this->line('Package:     ' . $package->name . ' (id ' . $package->id . ')');
        $this->line('Invite name: ' . $invitation->name);
        $this->line('Invite email:' . $invitation->email);
        $this->line('Invite code: ' . $invitation->code);
        $this->line('Expires:     ' . optional($invitation->expires_at)->toDateTimeString());
        $this->newLine();
        $this->comment('1) Open register URL');
        $this->comment('2) Sign up with the email + code above (password min 8 chars)');
        $this->comment('3) Open Packages → Demo Growth Package → Test pay');
        $this->comment('4) Confirm on the test payment page → Portfolio shows Active');
        $this->newLine();
        $this->comment('Env tip: INVESTOR_ROUTE_MODE=path , INVESTOR_ALLOW_TEST_PAYMENTS=true');

        return self::SUCCESS;
    }
}
