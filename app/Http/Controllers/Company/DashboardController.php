<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * The company panel. The tenant is already current here: `SetCurrentTenantForUser` made it so
     * from the authenticated user, and the `tenant` middleware group asserted it.
     */
    public function index(Request $request): View
    {
        $company = $request->user()->company->load('plan');

        return view('company.dashboard', [
            'company' => $company,
            'employees' => $company->employees()->orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
            'products' => Product::with('category')->orderBy('name')->get(),
        ]);
    }
}
