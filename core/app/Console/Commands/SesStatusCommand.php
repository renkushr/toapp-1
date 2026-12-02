<?php

namespace App\Console\Commands;

use App\Services\Mail\AmazonSesAccount;
use Illuminate\Console\Command;

class SesStatusCommand extends Command
{
    protected $signature = 'toapp:ses-status';

    protected $description = 'Show Amazon SES account status from Admin email settings';

    public function handle(AmazonSesAccount $ses): int
    {
        $config = gs('mail_config');
        $this->line('mail_config.name = ' . ($config->name ?? '(none)'));
        $this->line('email_from = ' . (gs('email_from') ?: '(empty)'));
        $this->line('agent_email_from = ' . (agentMailFrom()['email'] ?: '(empty)'));
        $this->line('email enabled (en) = ' . ((int) gs('en')));

        if (($config->name ?? '') !== 'ses') {
            $this->warn('Admin email method is not set to Amazon SES API.');

            return self::SUCCESS;
        }

        $status = $ses->statusFromMailConfig($config);
        if (!$status['ok']) {
            $this->error($status['error'] ?: 'Unable to read SES status.');

            return self::FAILURE;
        }

        $this->table(
            ['Field', 'Value'],
            [
                ['region', $status['region']],
                ['sending_enabled', $status['sending_enabled'] ? 'yes' : 'no'],
                ['sandbox', $status['sandbox'] ? 'YES' : 'no'],
                ['max_24h', $status['max_24h']],
                ['sent_24h', $status['sent_24h']],
                ['max_rate', $status['max_rate']],
                ['domains', implode(', ', $status['domains']) ?: '-'],
                ['emails', implode(', ', $status['emails']) ?: '-'],
            ]
        );

        if ($status['sandbox']) {
            $this->warn('Still in SES sandbox — request Production access in AWS Console.');
        } else {
            $this->info('SES looks production-capable for this region.');
        }

        return self::SUCCESS;
    }
}
