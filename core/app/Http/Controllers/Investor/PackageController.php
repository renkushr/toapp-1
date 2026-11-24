<?php

namespace App\Http\Controllers\Investor;

use App\Models\InvestorPackage;
use Illuminate\Routing\Controller;

class PackageController extends Controller
{
    public function index()
    {
        $packages = InvestorPackage::active()->orderBy('sort_order')->orderBy('name')->get();

        return view('investor.packages.index', [
            'pageTitle' => 'Packages',
            'packages' => $packages,
        ]);
    }

    public function show(InvestorPackage $package)
    {
        abort_unless($package->status, 404);

        return view('investor.packages.show', [
            'pageTitle' => $package->name,
            'package' => $package,
        ]);
    }
}
