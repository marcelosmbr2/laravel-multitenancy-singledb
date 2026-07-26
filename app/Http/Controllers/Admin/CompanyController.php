<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Scopes\TenantScope;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyController extends Controller
{
    /**
     * Read the tenant data of an arbitrary company.
     *
     * An administrator has no current tenant, so `Category::orderBy(...)` would be refused by
     * `App\Models\Scopes\TenantScope`. The relations of the company read the same shared tables
     * with an explicit `company_id` instead.
     */
    public function show(Company $company): View
    {
        $company->load('plan', 'users');

        return view('admin.companies.show', [
            'company' => $company,
            'categories' => $company->categories()->orderBy('name')->get(),
            'products' => $company->products()
                // The eager load goes through `Category` again, so it needs the scope dropped too.
                ->with(['category' => fn (BelongsTo $category) => $category->withoutGlobalScope(TenantScope::class)])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
