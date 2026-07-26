<?php

namespace App\Models\Concerns;

use App\Exceptions\MissingCurrentTenant;
use App\Models\Company;
use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Makes a model belong to the current tenant: reads are scoped to it, writes are stamped with it.
 *
 * Both halves are strict on purpose. A read without a current company is refused by
 * `App\Models\Scopes\TenantScope`, and a write without one would create a row that no tenant can
 * ever see again, so it is refused here.
 *
 * `Company::execute()` is the way to run something in the context of another tenant; the relations
 * on `App\Models\Company` are the way to read across tenants from the admin panel.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            $model->company_id ??= Company::current()?->getKey()
                ?? throw MissingCurrentTenant::forWrite($model::class);
        });
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
