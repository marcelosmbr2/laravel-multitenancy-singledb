<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SetCurrentTenantForUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Multitenancy\Exceptions\NoCurrentTenant;
use Spatie\Multitenancy\Http\Middleware\EnsureValidTenantSession;
use Spatie\Multitenancy\Http\Middleware\NeedsTenant;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Determines the current tenant from the authenticated user. Must run after StartSession,
        // which appending to the `web` group guarantees.
        $middleware->appendToGroup('web', SetCurrentTenantForUser::class);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // For routes that cannot work without a tenant. `EnsureValidTenantSession` pins the session
        // to the first tenant it sees and returns 401 on a mismatch, so it must NOT be applied to
        // the admin panel, where an administrator switches tenants as they browse companies.
        $middleware->group('tenant', [
            NeedsTenant::class,
            EnsureValidTenantSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->render(function (NoCurrentTenant $e, Request $request) {
            return redirect()
                ->route('login')
                ->with('status', 'Please sign in with a company account to access that page.');
        });
    })->create();
