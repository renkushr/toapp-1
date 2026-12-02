<?php

namespace App\Services;

use App\Services\Mail\AmazonSesAccount;
use App\Services\Mail\AmazonSesApiClient;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use SendGrid;
use SendGrid\Mail\Mail;
use Throwable;

class AgentMailService
{
    /**
     * Send HTML email From agents@… using the configured delivery method (SES / SendGrid / SMTP / Mailjet).
     */
    public function send(string $toEmail, string $fullName, string $subject, string $messageHtml): void
    {
        $toEmail = strtolower(trim($toEmail));
        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Recipient email is missing or invalid.');
        }

        if (!gs('en')) {
            throw new RuntimeException('Email sending is disabled in Admin settings.');
        }

        $config = gs('mail_config');
        $method = strtolower((string) ($config->name ?? ''));
        $from = agentMailFrom();
        $shell = (string) (gs('email_template') ?: '{{message}}');
        $username = explode('@', $toEmail)[0] ?: $fullName;
        $html = str_replace(
            ['{{fullname}}', '{{username}}', '{{message}}'],
            [$fullName !== '' ? $fullName : $username, $username, $messageHtml],
            $shell
        );
        $toName = $fullName !== '' ? $fullName : $username;

        try {
            match ($method) {
                'ses' => $this->sendViaSes($config, $from, $toEmail, $toName, $subject, $html),
                'sendgrid' => $this->sendViaSendGrid($config, $from, $toEmail, $toName, $subject, $html),
                'smtp' => $this->sendViaSmtp($config, $from, $toEmail, $toName, $subject, $html),
                'mailjet' => $this->sendViaMailjet($config, $from, $toEmail, $toName, $subject, $html),
                default => throw new RuntimeException('Unsupported email method for Agent mail: ' . ($method !== '' ? $method : '(none)')),
            };
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Throwable $e) {
            $message = $e->getMessage();
            if ($method === 'ses') {
                $message = (new AmazonSesAccount())->humanizeSendError($message, $config);
            }
            throw new RuntimeException($message, 0, $e);
        }
    }

    protected function sendViaSes(object $config, array $from, string $toEmail, string $toName, string $subject, string $html): void
    {
        (new AmazonSesApiClient())->sendHtml(
            (string) ($config->region ?? 'ap-southeast-2'),
            (string) ($config->access_key ?? ''),
            (string) ($config->secret_key ?? ''),
            (string) $from['email'],
            (string) $from['name'],
            $toEmail,
            $toName,
            $subject,
            $html
        );
    }

    protected function sendViaSendGrid(object $config, array $from, string $toEmail, string $toName, string $subject, string $html): void
    {
        $appKey = trim((string) ($config->appkey ?? ''));
        if ($appKey === '') {
            throw new RuntimeException('SendGrid API key is missing in Admin email settings.');
        }

        $mail = new Mail();
        $mail->setFrom((string) $from['email'], (string) $from['name']);
        $mail->setSubject($subject);
        $mail->addTo($toEmail, $toName);
        $mail->addContent('text/html', $html);

        $response = (new SendGrid($appKey))->send($mail);
        if ($response->statusCode() < 200 || $response->statusCode() >= 300) {
            $body = json_decode((string) $response->body());
            $error = $body->errors[0]->message ?? ('SendGrid error HTTP ' . $response->statusCode());
            throw new RuntimeException($error);
        }
    }

    protected function sendViaSmtp(object $config, array $from, string $toEmail, string $toName, string $subject, string $html): void
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) ($config->host ?? '');
        $mail->SMTPAuth = !empty($config->username);
        $mail->Username = (string) ($config->username ?? '');
        $mail->Password = preg_replace('/[\s\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{3000}]+/u', '', (string) ($config->password ?? ''));
        $enc = strtolower((string) ($config->enc ?? 'tls'));
        if ($enc === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($enc === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPAutoTLS = false;
            $mail->SMTPSecure = false;
        }
        $mail->Port = (int) ($config->port ?? 587);
        $mail->CharSet = 'UTF-8';

        $fromEmail = (string) $from['email'];
        if (
            str_contains(strtolower((string) ($config->host ?? '')), 'gmail.com')
            && !empty($config->username)
            && strcasecmp($fromEmail, (string) $config->username) !== 0
        ) {
            $fromEmail = (string) $config->username;
        }

        $mail->setFrom($fromEmail, (string) $from['name']);
        $mail->addAddress($toEmail, $toName);
        $mail->addReplyTo($fromEmail, (string) $from['name']);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->send();
    }

    protected function sendViaMailjet(object $config, array $from, string $toEmail, string $toName, string $subject, string $html): void
    {
        $mj = new \Mailjet\Client(
            (string) ($config->public_key ?? ''),
            (string) ($config->secret_key ?? ''),
            true,
            ['version' => 'v3.1']
        );
        $response = $mj->post(\Mailjet\Resources::$Email, [
            'body' => [
                'Messages' => [[
                    'From' => [
                        'Email' => (string) $from['email'],
                        'Name' => (string) $from['name'],
                    ],
                    'To' => [[
                        'Email' => $toEmail,
                        'Name' => $toName,
                    ]],
                    'Subject' => $subject,
                    'HTMLPart' => $html,
                ]],
            ],
        ]);

        if (!$response->success()) {
            throw new RuntimeException('Mailjet send failed.');
        }
    }
}
