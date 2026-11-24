<?php

namespace App\Services\Investor;

use App\Models\InvestorAuditLog;
use App\Models\InvestorInvestment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;
use Stripe\Webhook;

class PaymentService
{
    public const PROVIDER_STRIPE = 'stripe';
    public const PROVIDER_PAYPAL = 'paypal';
    public const PROVIDER_TEST = 'test';

    /** Checkout session lifetime in seconds (option B). */
    public function sessionTtlSeconds(): int
    {
        // Stripe requires checkout session expiry between 30 minutes and 24 hours.
        return max(30, min(120, (int) config('toapp.investor_checkout_minutes', 60))) * 60;
    }

    public function allowedProviders(): array
    {
        $providers = [self::PROVIDER_STRIPE, self::PROVIDER_PAYPAL];
        if (investorTestPaymentsEnabled()) {
            $providers[] = self::PROVIDER_TEST;
        }

        return $providers;
    }

    public function startCheckout(InvestorInvestment $investment, string $provider): InvestorInvestment
    {
        abort_unless(in_array($provider, $this->allowedProviders(), true), 422, 'Unsupported payment provider.');
        abort_unless($investment->status === InvestorInvestment::STATUS_REQUESTED, 422, 'This investment cannot be paid.');

        if ($investment->checkout_expires_at && $investment->checkout_expires_at->isPast()) {
            $investment->markCheckoutExpired();
            abort(422, 'Checkout session expired. Please create a new request.');
        }

        return match ($provider) {
            self::PROVIDER_STRIPE => $this->startStripe($investment),
            self::PROVIDER_PAYPAL => $this->startPayPal($investment),
            self::PROVIDER_TEST => $this->startTestCheckout($investment),
            default => abort(422, 'Unsupported payment provider.'),
        };
    }

    /**
     * Fake checkout for end-to-end testing without Stripe/PayPal credentials.
     */
    protected function startTestCheckout(InvestorInvestment $investment): InvestorInvestment
    {
        abort_unless(investorTestPaymentsEnabled(), 403, 'Test payments are disabled.');

        $expiresAt = now()->addSeconds($this->sessionTtlSeconds());
        $confirmUrl = investorPortalUrl('payments/test/' . $investment->id . '/confirm');

        $investment->update([
            'payment_provider' => self::PROVIDER_TEST,
            'payment_session_id' => 'test_' . $investment->reference,
            'payment_url' => $confirmUrl,
            'checkout_expires_at' => $expiresAt,
            'payment_meta' => array_merge($investment->payment_meta ?? [], ['test' => true]),
        ]);

        InvestorAuditLog::record(
            'investment.checkout_started',
            'investor',
            $investment->investor_id,
            InvestorInvestment::class,
            $investment->id,
            ['provider' => 'test', 'expires_at' => $expiresAt->toIso8601String()]
        );

        return $investment->refresh();
    }

    public function expireIfNeeded(InvestorInvestment $investment): InvestorInvestment
    {
        if (
            $investment->status === InvestorInvestment::STATUS_REQUESTED
            && $investment->checkout_expires_at
            && $investment->checkout_expires_at->isPast()
        ) {
            $investment->markCheckoutExpired();
            InvestorAuditLog::record(
                'investment.checkout_expired',
                'system',
                null,
                InvestorInvestment::class,
                $investment->id,
                ['reference' => $investment->reference]
            );
            $investment->refresh();
        }

        return $investment;
    }

    public function markActive(InvestorInvestment $investment, array $meta = [], string $actorType = 'system', ?int $actorId = null): InvestorInvestment
    {
        if ($investment->status === InvestorInvestment::STATUS_ACTIVE) {
            return $investment;
        }

        $investment->update([
            'status' => InvestorInvestment::STATUS_ACTIVE,
            'paid_at' => now(),
            'payment_meta' => array_merge($investment->payment_meta ?? [], $meta),
        ]);

        InvestorAuditLog::record(
            'investment.paid',
            $actorType,
            $actorId,
            InvestorInvestment::class,
            $investment->id,
            array_merge(['reference' => $investment->reference, 'amount' => $investment->amount], $meta)
        );

        return $investment->refresh();
    }

    public function markFailed(InvestorInvestment $investment, string $reason, array $meta = []): InvestorInvestment
    {
        if (in_array($investment->status, [InvestorInvestment::STATUS_ACTIVE, InvestorInvestment::STATUS_FAILED], true)) {
            return $investment;
        }

        $investment->update([
            'status' => InvestorInvestment::STATUS_FAILED,
            'failed_at' => now(),
            'failure_reason' => $reason,
            'payment_meta' => array_merge($investment->payment_meta ?? [], $meta),
        ]);

        InvestorAuditLog::record(
            'investment.failed',
            'system',
            null,
            InvestorInvestment::class,
            $investment->id,
            ['reference' => $investment->reference, 'reason' => $reason]
        );

        return $investment->refresh();
    }

    public function handleStripeWebhook(string $payload, ?string $signature): void
    {
        $secret = (string) config('toapp.investor_stripe_webhook_secret');
        Stripe::setApiKey((string) config('toapp.investor_stripe_secret'));

        if ($secret) {
            $event = Webhook::constructEvent($payload, (string) $signature, $secret);
        } else {
            $event = json_decode($payload);
        }

        $type = is_object($event) ? ($event->type ?? null) : null;
        $session = is_object($event) ? ($event->data->object ?? null) : null;

        if ($type === 'checkout.session.completed' && $session) {
            $investmentId = (int) ($session->client_reference_id ?? 0);
            $investment = InvestorInvestment::find($investmentId);
            if ($investment && ($session->payment_status ?? '') === 'paid') {
                $this->markActive($investment, [
                    'stripe_session_id' => $session->id ?? null,
                    'stripe_payment_intent' => $session->payment_intent ?? null,
                ]);
            }
        }

        if ($type === 'checkout.session.expired' && $session) {
            $investmentId = (int) ($session->client_reference_id ?? 0);
            $investment = InvestorInvestment::find($investmentId);
            if ($investment && $investment->status === InvestorInvestment::STATUS_REQUESTED) {
                $investment->markCheckoutExpired();
                InvestorAuditLog::record(
                    'investment.checkout_expired',
                    'system',
                    null,
                    InvestorInvestment::class,
                    $investment->id,
                    ['provider' => 'stripe', 'session_id' => $session->id ?? null]
                );
            }
        }
    }

    public function capturePayPalOrder(InvestorInvestment $investment, string $orderId): InvestorInvestment
    {
        $token = $this->paypalAccessToken();
        $base = $this->paypalBaseUrl();

        $response = Http::withToken($token)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post($base . '/v2/checkout/orders/' . $orderId . '/capture');

        if (!$response->successful()) {
            Log::warning('PayPal capture failed', ['body' => $response->body(), 'order' => $orderId]);
            return $this->markFailed($investment, 'PayPal capture failed', ['paypal_order_id' => $orderId, 'body' => $response->json()]);
        }

        $data = $response->json();
        $status = $data['status'] ?? '';
        if ($status !== 'COMPLETED') {
            return $this->markFailed($investment, 'PayPal status: ' . $status, ['paypal_order_id' => $orderId, 'body' => $data]);
        }

        return $this->markActive($investment, [
            'paypal_order_id' => $orderId,
            'paypal_capture' => $data,
        ]);
    }

    protected function startStripe(InvestorInvestment $investment): InvestorInvestment
    {
        $secret = (string) config('toapp.investor_stripe_secret');
        abort_unless($secret, 503, 'Stripe is not configured.');

        Stripe::setApiKey($secret);
        $expiresAt = now()->addSeconds($this->sessionTtlSeconds());

        $session = StripeSession::create([
            'mode' => 'payment',
            'client_reference_id' => (string) $investment->id,
            'customer_email' => $investment->investor->email,
            'success_url' => investorPortalUrl('payments/stripe/' . $investment->id . '/success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => investorPortalUrl('payments/' . $investment->id . '/cancel'),
            'expires_at' => $expiresAt->getTimestamp(),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'usd',
                    'unit_amount' => $investment->amount * 100,
                    'product_data' => [
                        'name' => $investment->package->name,
                        'description' => 'To-App Investor · ' . $investment->reference,
                    ],
                ],
            ]],
            'metadata' => [
                'investment_id' => $investment->id,
                'reference' => $investment->reference,
            ],
        ]);

        $investment->update([
            'payment_provider' => self::PROVIDER_STRIPE,
            'payment_session_id' => $session->id,
            'payment_url' => $session->url,
            'checkout_expires_at' => $expiresAt,
            'payment_meta' => array_merge($investment->payment_meta ?? [], ['stripe_session' => $session->id]),
        ]);

        InvestorAuditLog::record(
            'investment.checkout_started',
            'investor',
            $investment->investor_id,
            InvestorInvestment::class,
            $investment->id,
            ['provider' => 'stripe', 'session_id' => $session->id, 'expires_at' => $expiresAt->toIso8601String()]
        );

        return $investment->refresh();
    }

    protected function startPayPal(InvestorInvestment $investment): InvestorInvestment
    {
        abort_unless(config('toapp.investor_paypal_client_id') && config('toapp.investor_paypal_secret'), 503, 'PayPal is not configured.');

        $token = $this->paypalAccessToken();
        $base = $this->paypalBaseUrl();
        $expiresAt = now()->addSeconds($this->sessionTtlSeconds());

        $response = Http::withToken($token)
            ->withHeaders([
                'Content-Type' => 'application/json',
                'PayPal-Request-Id' => $investment->reference . '-' . time(),
            ])
            ->post($base . '/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => $investment->reference,
                    'description' => $investment->package->name,
                    'custom_id' => (string) $investment->id,
                    'amount' => [
                        'currency_code' => 'USD',
                        'value' => number_format($investment->amount, 2, '.', ''),
                    ],
                ]],
                'application_context' => [
                    'brand_name' => 'To-App Investor',
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => investorPortalUrl('payments/paypal/' . $investment->id . '/return'),
                    'cancel_url' => investorPortalUrl('payments/' . $investment->id . '/cancel'),
                ],
            ]);

        abort_unless($response->successful(), 502, 'Could not create PayPal order.');

        $data = $response->json();
        $approve = collect($data['links'] ?? [])->firstWhere('rel', 'approve');
        abort_unless($approve && !empty($approve['href']), 502, 'PayPal approve URL missing.');

        $investment->update([
            'payment_provider' => self::PROVIDER_PAYPAL,
            'payment_session_id' => $data['id'] ?? null,
            'payment_url' => $approve['href'],
            'checkout_expires_at' => $expiresAt,
            'payment_meta' => array_merge($investment->payment_meta ?? [], ['paypal_order' => $data['id'] ?? null]),
        ]);

        InvestorAuditLog::record(
            'investment.checkout_started',
            'investor',
            $investment->investor_id,
            InvestorInvestment::class,
            $investment->id,
            ['provider' => 'paypal', 'order_id' => $data['id'] ?? null, 'expires_at' => $expiresAt->toIso8601String()]
        );

        return $investment->refresh();
    }

    protected function paypalAccessToken(): string
    {
        $base = $this->paypalBaseUrl();
        $response = Http::asForm()
            ->withBasicAuth(
                (string) config('toapp.investor_paypal_client_id'),
                (string) config('toapp.investor_paypal_secret')
            )
            ->post($base . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        abort_unless($response->successful() && $response->json('access_token'), 502, 'PayPal auth failed.');

        return (string) $response->json('access_token');
    }

    protected function paypalBaseUrl(): string
    {
        return config('toapp.investor_paypal_mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
}
