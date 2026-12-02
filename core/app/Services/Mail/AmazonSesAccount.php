<?php

namespace App\Services\Mail;

use GuzzleHttp\Client;
use Throwable;

/**
 * Read-only SES account helpers (SigV4) for admin status + better error context.
 */
class AmazonSesAccount
{
    public function statusFromMailConfig(?object $config = null): array
    {
        $config = $config ?: gs('mail_config');
        $region = trim((string) ($config->region ?? 'ap-southeast-2')) ?: 'ap-southeast-2';
        $accessKey = trim((string) ($config->access_key ?? ''));
        $secretKey = trim((string) ($config->secret_key ?? ''));

        $base = [
            'ok' => false,
            'configured' => $accessKey !== '' && $secretKey !== '',
            'region' => $region,
            'sandbox' => null,
            'sending_enabled' => null,
            'max_24h' => null,
            'sent_24h' => null,
            'max_rate' => null,
            'emails' => [],
            'domains' => [],
            'error' => null,
        ];

        if (!$base['configured']) {
            $base['error'] = 'SES access key / secret key is missing.';

            return $base;
        }

        try {
            $quota = $this->call($region, $accessKey, $secretKey, [
                'Action' => 'GetSendQuota',
                'Version' => '2010-12-01',
            ]);
            $enabled = $this->call($region, $accessKey, $secretKey, [
                'Action' => 'GetAccountSendingEnabled',
                'Version' => '2010-12-01',
            ]);
            $emails = $this->call($region, $accessKey, $secretKey, [
                'Action' => 'ListIdentities',
                'Version' => '2010-12-01',
                'IdentityType' => 'EmailAddress',
                'MaxItems' => '100',
            ]);
            $domains = $this->call($region, $accessKey, $secretKey, [
                'Action' => 'ListIdentities',
                'Version' => '2010-12-01',
                'IdentityType' => 'Domain',
                'MaxItems' => '100',
            ]);

            $max24 = (float) ($this->xmlValue($quota, 'Max24HourSend') ?? 0);
            $base['ok'] = true;
            $base['max_24h'] = $max24;
            $base['sent_24h'] = (float) ($this->xmlValue($quota, 'SentLast24Hours') ?? 0);
            $base['max_rate'] = (float) ($this->xmlValue($quota, 'MaxSendRate') ?? 0);
            $base['sending_enabled'] = strtolower((string) ($this->xmlValue($enabled, 'Enabled') ?? '')) === 'true';
            // SES sandbox accounts are capped at 200 messages / 24h.
            $base['sandbox'] = $max24 > 0 && $max24 <= 200;
            $base['emails'] = $this->xmlMembers($emails);
            $base['domains'] = $this->xmlMembers($domains);
        } catch (Throwable $e) {
            $base['error'] = $e->getMessage();
        }

        return $base;
    }

    public function humanizeSendError(string $message, ?object $config = null): string
    {
        $status = $this->statusFromMailConfig($config);
        $message = trim($message);

        if (stripos($message, 'not verified') !== false || stripos($message, 'MessageRejected') !== false) {
            if ($status['sandbox']) {
                return $message
                    . ' AWS SES is still in sandbox mode for region '
                    . ($status['region'] ?? 'ap-southeast-2')
                    . '. You can only send to verified addresses until production access is approved.'
                    . ' Request production access in AWS Console → SES → Account dashboard.';
            }
        }

        return $message;
    }

    protected function call(string $region, string $accessKeyId, string $secretAccessKey, array $params): string
    {
        $host = 'email.' . $region . '.amazonaws.com';
        $endpoint = 'https://' . $host . '/';
        $service = 'ses';
        $amzDate = gmdate('Ymd\THis\Z');
        $dateStamp = gmdate('Ymd');
        $payload = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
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
            if (preg_match('/<Message>(.*?)<\/Message>/s', $body, $m)) {
                throw new \RuntimeException(html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_XML1));
            }
            throw new \RuntimeException('SES API error HTTP ' . $status);
        }

        return $body;
    }

    protected function signingKey(string $secretKey, string $dateStamp, string $region, string $service): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);

        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }

    protected function xmlValue(string $xml, string $tag): ?string
    {
        if (preg_match('/<' . preg_quote($tag, '/') . '>(.*?)<\/' . preg_quote($tag, '/') . '>/s', $xml, $m)) {
            return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_XML1);
        }

        return null;
    }

    protected function xmlMembers(string $xml): array
    {
        preg_match_all('/<member>(.*?)<\/member>/s', $xml, $m);

        return array_values(array_filter(array_map(
            fn ($v) => html_entity_decode(trim($v), ENT_QUOTES | ENT_XML1),
            $m[1] ?? []
        )));
    }
}
