<?php

namespace App\Http\Controllers\Investor;

use App\Models\InvestorInvestment;
use App\Services\Investor\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

class PaymentController extends Controller
{
    public function stripeSuccess(Request $request, InvestorInvestment $investment, PaymentService $payments)
    {
        $this->authorizeInvestment($investment);
        $payments->expireIfNeeded($investment);

        $sessionId = $request->query('session_id') ?: $investment->payment_session_id;
        if ($sessionId && $investment->status === InvestorInvestment::STATUS_REQUESTED) {
            Stripe::setApiKey((string) config('toapp.investor_stripe_secret'));
            $session = StripeSession::retrieve($sessionId);
            if (($session->payment_status ?? '') === 'paid') {
                $payments->markActive($investment, [
                    'stripe_session_id' => $session->id,
                    'stripe_payment_intent' => $session->payment_intent ?? null,
                    'source' => 'return_url',
                ]);
            }
        }

        return redirect()->route('investor.portfolio.index')
            ->with('status', $investment->fresh()->status === InvestorInvestment::STATUS_ACTIVE
                ? 'Payment received. Your package is now active.'
                : 'Payment is still processing. Refresh shortly or contact support.');
    }

    public function paypalReturn(Request $request, InvestorInvestment $investment, PaymentService $payments)
    {
        $this->authorizeInvestment($investment);
        $payments->expireIfNeeded($investment);

        $orderId = $request->query('token') ?: $investment->payment_session_id;
        if ($orderId && $investment->status === InvestorInvestment::STATUS_REQUESTED) {
            $payments->capturePayPalOrder($investment, $orderId);
        }

        return redirect()->route('investor.portfolio.index')
            ->with('status', $investment->fresh()->status === InvestorInvestment::STATUS_ACTIVE
                ? 'Payment received. Your package is now active.'
                : 'PayPal payment was not completed.');
    }

    public function cancel(InvestorInvestment $investment, PaymentService $payments)
    {
        $this->authorizeInvestment($investment);
        $payments->expireIfNeeded($investment);

        if ($investment->status === InvestorInvestment::STATUS_REQUESTED) {
            $investment->update([
                'status' => InvestorInvestment::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'failure_reason' => 'Cancelled at checkout',
            ]);
        }

        return redirect()->route('investor.portfolio.index')
            ->with('status', 'Checkout was cancelled. You can request the package again anytime.');
    }

    public function testConfirm(InvestorInvestment $investment, PaymentService $payments)
    {
        abort_unless(investorTestPaymentsEnabled(), 403, 'Test payments are disabled.');
        $this->authorizeInvestment($investment);
        $payments->expireIfNeeded($investment);

        if ($investment->status === InvestorInvestment::STATUS_REQUESTED) {
            $payments->markActive($investment, [
                'source' => 'test_confirm',
                'provider' => PaymentService::PROVIDER_TEST,
            ]);
        }

        return redirect()->route('investor.portfolio.index')
            ->with('status', 'Test payment recorded. Package is active.');
    }

    public function stripeWebhook(Request $request, PaymentService $payments)
    {
        $payments->handleStripeWebhook(
            $request->getContent(),
            $request->header('Stripe-Signature')
        );

        return response()->json(['ok' => true]);
    }

    protected function authorizeInvestment(InvestorInvestment $investment): void
    {
        abort_unless(
            (int) $investment->investor_id === (int) Auth::guard('investor')->id(),
            403
        );
    }
}
