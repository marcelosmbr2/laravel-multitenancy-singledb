<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    /**
     * The global panel: every company, with the usage of its plan.
     *
     * Sharing one database makes these counts aggregates over the same tables, so they are all
     * loaded up front instead of one round trip per company.
     */
    public function index(): View
    {
        $companies = Company::with('plan')
            ->withCount(['employees', 'categories', 'products'])
            ->orderBy('name')
            ->get();

        $usage = $companies->mapWithKeys(fn (Company $company): array => [
            $company->id => [
                'employees' => $company->employees_count,
                'categories' => $company->categories_count,
                'products' => $company->products_count,
            ],
        ]);

        return view('admin.dashboard', [
            'companies' => $companies,
            'usage' => $usage,
        ]);
    }
}
