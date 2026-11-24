<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Models\InvestorAuditLog;
use App\Models\InvestorInvestment;
use App\Services\Investor\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestorInvestmentController extends Controller
{
    public function index(Request $request, PaymentService $payments)
    {
        InvestorInvestment::query()
            ->where('status', InvestorInvestment::STATUS_REQUESTED)
            ->whereNotNull('checkout_expires_at')
            ->where('checkout_expires_at', '<', now())
            ->limit(100)
            ->get()
            ->each(fn (InvestorInvestment $item) => $payments->expireIfNeeded($item));

        $investments = InvestorInvestment::with(['investor', 'package'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = '%' . $request->search . '%';
                $q->where(function ($inner) use ($search) {
                    $inner->where('reference', 'like', $search)
                        ->orWhereHas('investor', fn ($i) => $i->where('email', 'like', $search));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('toapp_admin.investor.investments.index', [
            'pageTitle' => 'Investor Investments',
            'investments' => $investments,
        ]);
    }

    public function show(InvestorInvestment $investment)
    {
        $investment->load(['investor', 'package']);
        $logs = InvestorAuditLog::query()
            ->where('subject_type', InvestorInvestment::class)
            ->where('subject_id', $investment->id)
            ->latest('id')
            ->limit(50)
            ->get();

        return view('toapp_admin.investor.investments.show', [
            'pageTitle' => $investment->reference,
            'investment' => $investment,
            'logs' => $logs,
        ]);
    }

    public function export(): StreamedResponse
    {
        $filename = 'investor-investments-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Reference', 'Investor', 'Email', 'Package', 'Amount USD', 'Status', 'Provider', 'Requested', 'Paid']);
            InvestorInvestment::with(['investor', 'package'])->latest('id')->chunk(200, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->reference,
                        $row->investor?->fullName(),
                        $row->investor?->email,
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
