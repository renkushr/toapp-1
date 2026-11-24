<?php

namespace App\Http\Controllers\Investor;

use App\Models\InvestorInvestment;
use App\Services\Investor\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioController extends Controller
{
    public function index(Request $request, PaymentService $payments)
    {
        $investor = Auth::guard('investor')->user();

        InvestorInvestment::query()
            ->where('investor_id', $investor->id)
            ->where('status', InvestorInvestment::STATUS_REQUESTED)
            ->whereNotNull('checkout_expires_at')
            ->where('checkout_expires_at', '<', now())
            ->each(fn (InvestorInvestment $item) => $payments->expireIfNeeded($item));

        $investments = InvestorInvestment::with('package')
            ->where('investor_id', $investor->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('investor.portfolio.index', [
            'pageTitle' => 'Portfolio',
            'investor' => $investor,
            'investments' => $investments,
        ]);
    }

    public function export(): StreamedResponse
    {
        $investor = Auth::guard('investor')->user();
        $filename = 'investor-portfolio-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($investor) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Package', 'Amount USD', 'Status', 'Provider', 'Requested at', 'Paid at']);

            InvestorInvestment::with('package')
                ->where('investor_id', $investor->id)
                ->latest('id')
                ->chunk(200, function ($rows) use ($out) {
                    foreach ($rows as $row) {
                        fputcsv($out, [
                            $row->reference,
                            $row->package?->name,
                            $row->amount,
                            $row->status,
                            $row->payment_provider,
                            optional($row->created_at)->toDateTimeString(),
                            optional($row->paid_at)->toDateTimeString(),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
