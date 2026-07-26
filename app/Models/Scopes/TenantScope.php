<?php

namespace App\Models\Scopes;

use App\Exceptions\MissingCurrentTenant;
use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Constrains every query of a tenant model to the rows of the current company.
 *
 * This is what replaces the database switching of a database-per-tenant setup: all tenants share
 * one database, and isolation is a `where company_id = ?` that nobody can forget to write.
 *
 * Without a current tenant the query is refused rather than left unfiltered, so a missing tenant
 * can never turn into a silent read across every company.
 */
class TenantScope implements Scope
{
    /**
     * @throws MissingCurrentTenant
     */
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = Company::current() ?? throw MissingCurrentTenant::forQuery($model::class);

        $builder->where($model->qualifyColumn('company_id'), $tenant->getKey());
    }
}
