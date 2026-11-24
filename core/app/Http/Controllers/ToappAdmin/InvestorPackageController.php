<?php

namespace App\Http\Controllers\ToappAdmin;

use App\Models\InvestorPackage;
use App\Support\AdminAudit;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class InvestorPackageController extends Controller
{
    public function index()
    {
        $packages = InvestorPackage::orderBy('sort_order')->orderBy('name')->paginate(20);

        return view('toapp_admin.investor.packages.index', [
            'pageTitle' => 'Investor Packages',
            'packages' => $packages,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $package = InvestorPackage::create($data);

        AdminAudit::record('investor.package_created', $package, $data);

        return back()->with('status', 'Package created.');
    }

    public function update(Request $request, InvestorPackage $package)
    {
        $data = $this->validated($request);
        $package->update($data);

        AdminAudit::record('investor.package_updated', $package, $data);

        return back()->with('status', 'Package updated.');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'min_amount' => ['required', 'integer', 'min:100'],
            'max_amount' => ['nullable', 'integer', 'min:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'status' => ['nullable', 'boolean'],
        ]);

        foreach (['min_amount', 'max_amount'] as $field) {
            if (isset($data[$field]) && $data[$field] !== null && ((int) $data[$field]) % 100 !== 0) {
                throw ValidationException::withMessages([
                    $field => ucfirst(str_replace('_', ' ', $field)) . ' must be a multiple of 100 USD.',
                ]);
            }
        }

        if (!empty($data['max_amount']) && $data['max_amount'] < $data['min_amount']) {
            throw ValidationException::withMessages([
                'max_amount' => 'Max amount must be greater than or equal to min amount.',
            ]);
        }

        $data['status'] = $request->boolean('status');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
