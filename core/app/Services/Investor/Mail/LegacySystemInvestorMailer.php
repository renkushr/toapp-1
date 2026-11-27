<?php

namespace App\Services\Investor\Mail;

use App\Models\InvestorInvitation;
use App\Services\Mail\AmazonSesApiClient;
use Illuminate\Support\Facades\Log;
use Mailjet\Client;
use Mailjet\Resources;
use PHPMailer\PHPMailer\PHPMailer;
use SendGrid;
use SendGrid\Mail\Mail as SendGridMail;

/**
 * Production mailer: same mail_config as the main To-App notifier
 * (php / smtp / ses / sendgrid / mailjet).
 */
class LegacySystemInvestorMailer implements InvestorMailer
{
    public function sendInvitationCode(InvestorInvitation $invitation): void
    {
        $signupUrl = investorPortalUrl('register');

        $subject = 'Your To-App Investor invitation code';
        $body = '<p>Hello ' . e($invitation->name) . ',</p>'
            . '<p>You have been invited to join the To-App Investor portal.</p>'
            . '<p><strong>Email:</strong> ' . e($invitation->email) . '<br>'
            . '<strong>Code:</strong> ' . e($invitation->code) . '</p>'
            . '<p>This code can be used once and expires on '
            . e(optional($invitation->expires_at)->timezone(config('app.timezone'))->format('M d, Y H:i T'))
            . '.</p>'
            . '<p><a href="' . e($signupUrl) . '">Create your investor account</a></p>'
            . '<p>If you did not expect this email, you can ignore it.</p>';

        try {
            $this->dispatchRawEmail($invitation->email, $invitation->name, $subject, $body);
        } catch (\Throwable $e) {
            Log::warning('Investor invitation email failed', [
                'driver' => 'legacy',
                'email' => $invitation->email,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    protected function dispatchRawEmail(string $to, string $toName, string $subject, string $html): void
    {
        if (!gs('en')) {
            Log::info('Investor invite email skipped (email notifications disabled)', [
                'driver' => 'legacy',
                'to' => $to,
                'subject' => $subject,
            ]);
            return;
        }

        $config = gs('mail_config');
        $method = strtolower((string) ($config->name ?? 'php'));
        $fromName = gs('email_from_name') ?: gs('site_name') ?: 'To-App';
        $fromEmail = gs('email_from') ?: config('mail.from.address');

        match ($method) {
            'smtp' => $this->sendSmtp($config, $fromEmail, $fromName, $to, $toName, $subject, $html),
            'ses' => $this->sendSesApi($config, $fromEmail, $fromName, $to, $toName, $subject, $html),
            'sendgrid' => $this->sendSendGrid($config, $fromEmail, $fromName, $to, $toName, $subject, $html),
            'mailjet' => $this->sendMailjet($config, $fromEmail, $fromName, $to, $toName, $subject, $html),
            default => $this->sendPhpMail($fromEmail, $fromName, $to, $subject, $html),
        };
    }

    protected function sendSesApi(object $config, string $fromEmail, string $fromName, string $to, string $toName, string $subject, string $html): void
    {
        (new AmazonSesApiClient())->sendHtml(
            (string) ($config->region ?? 'ap-southeast-2'),
            (string) ($config->access_key ?? ''),
            (string) ($config->secret_key ?? ''),
            $fromEmail,
            $fromName,
            $to,
            $toName,
            $subject,
            $html
        );
    }

    protected function sendSmtp(object $config, string $fromEmail, string $fromName, string $to, string $toName, string $subject, string $html): void
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $config->host ?? '';
        $mail->SMTPAuth = !empty($config->username);
        $mail->Username = $config->username ?? '';
        $mail->Password = preg_replace('/[\s\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{3000}]+/u', '', (string) ($config->password ?? ''));
        if (($config->enc ?? '') === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif (($config->enc ?? '') === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPAutoTLS = false;
            $mail->SMTPSecure = false;
        }
        $mail->Port = (int) ($config->port ?? 587);
        $mail->CharSet = 'UTF-8';

        if (
            str_contains(strtolower((string) ($config->host ?? '')), 'gmail.com')
            && !empty($config->username)
            && strcasecmp($fromEmail, (string) $config->username) !== 0
        ) {
            $fromEmail = (string) $config->username;
        }

        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to, $toName);
        $mail->addReplyTo($fromEmail, $fromName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));
        $mail->send();
    }

    protected function sendSendGrid(object $config, string $fromEmail, string $fromName, string $to, string $toName, string $subject, string $html): void
    {
        $sendgridMail = new SendGridMail();
        $sendgridMail->setFrom($fromEmail, $fromName);
        $sendgridMail->setSubject($subject);
        $sendgridMail->addTo($to, $toName);
        $sendgridMail->addContent('text/html', $html);

        $response = (new SendGrid((string) ($config->appkey ?? '')))->send($sendgridMail);
        if ($response->statusCode() != 202) {
            $body = json_decode($response->body());
            $message = $body->errors[0]->message ?? ('SendGrid error HTTP ' . $response->statusCode());
            throw new \RuntimeException($message);
        }
    }

    protected function sendMailjet(object $config, string $fromEmail, string $fromName, string $to, string $toName, string $subject, string $html): void
    {
        $mj = new Client((string) ($config->public_key ?? ''), (string) ($config->secret_key ?? ''), true, ['version' => 'v3.1']);
        $response = $mj->post(Resources::$Email, [
            'body' => [
                'Messages' => [[
                    'From' => ['Email' => $fromEmail, 'Name' => $fromName],
                    'To' => [['Email' => $to, 'Name' => $toName]],
                    'Subject' => $subject,
                    'TextPart' => strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html)),
                    'HTMLPart' => $html,
                ]],
            ],
        ]);

        if (!$response->success()) {
            throw new \RuntimeException('Mailjet send failed');
        }
    }

    protected function sendPhpMail(string $fromEmail, string $fromName, string $to, string $subject, string $html): void
    {
        // Docker/prod usually has no sendmail — prefer configured providers above.
        $headers = "From: {$fromName} <{$fromEmail}>\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=utf-8\r\n";
        $ok = @mail($to, $subject, $html, $headers);
        if (!$ok) {
            throw new \RuntimeException('Could not send email via PHP mail(). Configure SMTP/SendGrid/Mailjet in email settings.');
        }
    }
}
