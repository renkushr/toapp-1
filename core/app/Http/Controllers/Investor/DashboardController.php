<?php

namespace App\Http\Controllers\Investor;

use App\Models\InvestorInvestment;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $investor = Auth::guard('investor')->user();

        $activeCount = InvestorInvestment::where('investor_id', $investor->id)
            ->where('status', InvestorInvestment::STATUS_ACTIVE)
            ->count();
        $activeTotal = (int) InvestorInvestment::where('investor_id', $investor->id)
            ->where('status', InvestorInvestment::STATUS_ACTIVE)
            ->sum('amount');
        $recent = InvestorInvestment::with('package')
            ->where('investor_id', $investor->id)
            ->latest('id')
            ->limit(5)
            ->get();

        return view('investor.dashboard', [
            'pageTitle' => 'Dashboard',
            'investor' => $investor,
            'activeCount' => $activeCount,
            'activeTotal' => $activeTotal,
            'recent' => $recent,
        ]);
    }
}
