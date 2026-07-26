<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes the company of the authenticated user the current tenant.
 *
 * This is the mechanism that determines the current tenant in this application. A
 * `Spatie\Multitenancy\TenantFinder\TenantFinder` cannot be used for it: the package invokes the
 * finder from `Multitenancy::configureRequests()` during the service provider boot phase, before
 * the session is started, so there is no authenticated user to read yet.
 *
 * Appended to the `web` group, this instead runs after `StartSession`.
 */
class SetCurrentTenantForUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->user()?->company;

        if ($company instanceof Company) {
            $company->makeCurrent();
        } else {
            Company::forgetCurrent();
        }

        return $next($request);
    }
}
