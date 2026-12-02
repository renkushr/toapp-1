<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AgentMailTestCommand extends Command
{
    protected $signature = 'toapp:agent-mail-test {to : Verified recipient email}';

    protected $description = 'Send a test email From agents@to-app.com (agent mail channel)';

    public function handle(): int
    {
        $to = strtolower(trim((string) $this->argument('to')));
        $from = agentMailFrom();
        $this->line('From: ' . $from['name'] . ' <' . $from['email'] . '>');
        $this->line('To:   ' . $to);

        $user = [
            'username' => explode('@', $to)[0],
            'email' => $to,
            'fullname' => explode('@', $to)[0],
        ];

        notifyAgent($user, 'DEFAULT', [
            'subject' => 'To-App Agent mail channel test',
            'message' => '<p>This message was sent with the <strong>agent</strong> From address ('
                . e($from['email'])
                . '), separate from info@to-app.com.</p>',
        ], ['email'], false);

        if (session('mail_error')) {
            $this->error((string) session('mail_error'));

            return self::FAILURE;
        }

        $this->info('Sent.');

        return self::SUCCESS;
    }
}
