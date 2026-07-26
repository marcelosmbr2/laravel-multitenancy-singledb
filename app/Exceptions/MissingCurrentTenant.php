<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a tenant model is read or written without a current company.
 *
 * Deliberately not `Spatie\Multitenancy\Exceptions\NoCurrentTenant`: that one is thrown by the
 * `NeedsTenant` middleware for a request that legitimately has no tenant, and `bootstrap/app.php`
 * answers it with a redirect to the login screen. This one means the code queried a tenant model
 * from a context that has no tenant — a bug, which has to surface as one instead of quietly
 * bouncing an authenticated administrator back to the login page.
 *
 * The legitimate ways to reach tenant data without a current tenant are `Company::execute()` and
 * the `categories()` / `products()` relations of `App\Models\Company`.
 */
class MissingCurrentTenant extends RuntimeException
{
    public static function forQuery(string $model): self
    {
        return new self(
            "Tried to query [{$model}] with no current tenant. Wrap the call in Company::execute() ".
            'or read it through the relations of the company.'
        );
    }

    public static function forWrite(string $model): self
    {
        return new self(
            "Tried to write a [{$model}] with no current tenant. The row would have no company_id ".
            'and would be invisible to every tenant.'
        );
    }
}
