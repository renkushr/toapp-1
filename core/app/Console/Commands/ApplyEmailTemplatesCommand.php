<?php

namespace App\Console\Commands;

use App\Models\GeneralSetting;
use App\Models\NotificationTemplate;
use Illuminate\Console\Command;

class ApplyEmailTemplatesCommand extends Command
{
    protected $signature = 'toapp:apply-email-templates {--send-test=}';

    protected $description = 'Apply the modern To-App email shell and core notification bodies';

    public function handle(): int
    {
        $global = $this->readTemplate('toapp_global_template.html');
        $bodies = [
            'EVER_CODE' => $this->readTemplate('bodies/ever_code.html'),
            'PASS_RESET_CODE' => $this->readTemplate('bodies/pass_reset_code.html'),
            'PASS_RESET_DONE' => $this->readTemplate('bodies/pass_reset_done.html'),
            'DEFAULT' => $this->readTemplate('bodies/default.html'),
        ];

        $settings = GeneralSetting::first();
        if (!$settings) {
            $this->error('GeneralSetting not found.');

            return self::FAILURE;
        }

        $settings->email_template = $global;
        $settings->save();
        cache()->forget('GeneralSetting');
        $this->info('Updated global email_template.');

        foreach ($bodies as $act => $body) {
            $template = NotificationTemplate::where('act', $act)->first();
            if (!$template) {
                $this->warn("Template {$act} not found, skipped.");
                continue;
            }
            $template->email_body = $body;
            if ($act === 'EVER_CODE') {
                $template->subject = 'Verify your email for To-App';
            } elseif ($act === 'PASS_RESET_CODE') {
                $template->subject = 'Your To-App password recovery code';
            } elseif ($act === 'PASS_RESET_DONE') {
                $template->subject = 'Your To-App password was changed';
            }
            $template->save();
            $this->info("Updated {$act}");
        }

        $to = trim((string) $this->option('send-test'));
        if ($to !== '') {
            $user = [
                'username' => explode('@', $to)[0],
                'email' => $to,
                'fullname' => explode('@', $to)[0],
            ];
            notify($user, 'EVER_CODE', ['code' => '482913'], ['email'], false);
            if (session('mail_error')) {
                $this->error((string) session('mail_error'));

                return self::FAILURE;
            }
            $this->info('Test EVER_CODE email sent to ' . $to);
        }

        return self::SUCCESS;
    }

    protected function readTemplate(string $relative): string
    {
        $path = resource_path('views/emails/' . ltrim($relative, '/'));
        if (!is_file($path)) {
            throw new \RuntimeException('Missing template file: ' . $path);
        }

        return trim((string) file_get_contents($path));
    }
}
