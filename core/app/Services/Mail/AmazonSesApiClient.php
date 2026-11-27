<?php

namespace App\Services\Mail;

use GuzzleHttp\Client;
use RuntimeException;

/**
 * Send email via Amazon SES HTTPS API (SigV4) — works when SMTP ports are blocked.
 */
class AmazonSesApiClient
{
    public function sendHtml(
        string $region,
        string $accessKeyId,
        string $secretAccessKey,
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $html
    ): void {
        $region = trim($region) ?: 'ap-southeast-2';
        $accessKeyId = trim($accessKeyId);
        $secretAccessKey = trim($secretAccessKey);

        if ($accessKeyId === '' || $secretAccessKey === '') {
            throw new RuntimeException('SES API access key / secret key is missing.');
        }

        $host = 'email.' . $region . '.amazonaws.com';
        $endpoint = 'https://' . $host . '/';
        $service = 'ses';
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');

        $raw = $this->buildRawMessage($fromEmail, $fromName, $toEmail, $toName, $subject, $html);
        $payload = http_build_query([
            'Action' => 'SendRawEmail',
            'Version' => '2010-12-01',
            'Source' => $this->formatAddress($fromEmail, $fromName),
            'Destinations.member.1' => $toEmail,
            'RawMessage.Data' => base64_encode($raw),
        ], '', '&', PHP_QUERY_RFC3986);

        $payloadHash = hash('sha256', $payload);
        $canonicalHeaders = "content-type:application/x-www-form-urlencoded\n"
            . "host:{$host}\n"
            . "x-amz-date:{$amzDate}\n";
        $signedHeaders = 'content-type;host;x-amz-date';
        $canonicalRequest = "POST\n/\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";

        $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);
        $signature = hash_hmac(
            'sha256',
            $stringToSign,
            $this->signingKey($secretAccessKey, $dateStamp, $region, $service)
        );

        $authorization = 'AWS4-HMAC-SHA256 '
            . "Credential={$accessKeyId}/{$credentialScope}, "
            . "SignedHeaders={$signedHeaders}, "
            . "Signature={$signature}";

        $response = (new Client(['timeout' => 20]))->post($endpoint, [
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Host' => $host,
                'X-Amz-Date' => $amzDate,
                'Authorization' => $authorization,
            ],
            'body' => $payload,
            'http_errors' => false,
        ]);

        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        if ($status < 200 || $status >= 300) {
            $message = $this->extractErrorMessage($body) ?: ('SES API error HTTP ' . $status);
            throw new RuntimeException($message);
        }
    }

    protected function buildRawMessage(
        string $fromEmail,
        string $fromName,
        string $toEmail,
        string $toName,
        string $subject,
        string $html
    ): string {
        $boundary = 'ToApp_' . bin2hex(random_bytes(8));
        $altBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));

        $headers = [
            'From: ' . $this->encodeAddress($fromEmail, $fromName),
            'To: ' . $this->encodeAddress($toEmail, $toName),
            'Reply-To: ' . $this->encodeAddress($fromEmail, $fromName),
            'Subject: ' . $this->encodeHeader($subject),
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body = "--{$boundary}\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($altBody))
            . "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--{$boundary}--\r\n";

        return implode("\r\n", $headers) . "\r\n\r\n" . $body;
    }

    protected function formatAddress(string $email, string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return $email;
        }

        return sprintf('%s <%s>', $name, $email);
    }

    protected function encodeAddress(string $email, string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return $email;
        }

        return $this->encodeHeader($name) . ' <' . $email . '>';
    }

    protected function encodeHeader(string $value): string
    {
        if (preg_match('/^[\x20-\x7E]+$/', $value)) {
            return $value;
        }

        return '=?UTF-8?B?' . base64_encode($value) . '?=';
    }

    protected function signingKey(string $secretKey, string $dateStamp, string $region, string $service): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);

        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    protected function extractErrorMessage(string $body): ?string
    {
        if (preg_match('/<Message>(.*?)<\/Message>/s', $body, $m)) {
            return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_XML1);
        }

        return null;
    }
}
