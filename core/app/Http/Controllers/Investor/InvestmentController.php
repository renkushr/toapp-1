<?php

namespace App\Http\Controllers\Investor;

use App\Models\InvestorAuditLog;
use App\Models\InvestorInvestment;
use App\Models\InvestorPackage;
use App\Services\Investor\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class InvestmentController extends Controller
{
    public function store(Request $request, InvestorPackage $package, PaymentService $payments)
    {
        abort_unless($package->status, 404);

        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:100'],
            'payment_provider' => ['required', Rule::in($payments->allowedProviders())],
        ]);

        $amount = (int) $data['amount'];
        if ($amount % 100 !== 0) {
            return back()->withErrors(['amount' => 'Amount must be a multiple of 100 USD.'])->withInput();
        }
        if (!$package->acceptsAmount($amount)) {
            return back()->withErrors(['amount' => 'Amount is outside the allowed range for this package.'])->withInput();
        }

        $investor = Auth::guard('investor')->user();

        $investment = InvestorInvestment::create([
            'reference' => InvestorInvestment::makeReference(),
            'investor_id' => $investor->id,
            'investor_package_id' => $package->id,
            'amount' => $amount,
            'status' => InvestorInvestment::STATUS_REQUESTED,
        ]);

        InvestorAuditLog::record(
            'investment.requested',
            'investor',
            $investor->id,
            InvestorInvestment::class,
            $investment->id,
            ['amount' => $amount, 'package_id' => $package->id]
        );

        try {
            $investment = $payments->startCheckout($investment, $data['payment_provider']);
        } catch (\Throwable $e) {
            $investment->update([
                'status' => InvestorInvestment::STATUS_FAILED,
                'failed_at' => now(),
                'failure_reason' => $e->getMessage(),
            ]);

            return back()->withErrors(['payment_provider' => $e->getMessage()])->withInput();
        }

        return redirect()->away($investment->payment_url);
    }
}
