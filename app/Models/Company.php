<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Scopes\TenantScope;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Spatie\Multitenancy\Concerns\UsesMultitenancyConfig;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Models\Concerns\ImplementsTenant;

/**
 * A company is the tenant of this application. Every company shares the same database: its
 * categories and products are told apart by their `company_id`.
 */
#[Fillable(['plan_id', 'name', 'slug', 'document', 'phone'])]
class Company extends Model implements IsTenant
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    use ImplementsTenant;

    // `ImplementsTenant` reads the package config through this concern. It used to come in with
    // `UsesLandlordConnection`, which a single-database application has no use for.
    use UsesMultitenancyConfig;

    /**
     * Every tenant shares the one database of the application.
     *
     * Only here to honour the `IsTenant` contract: with `switch_tenant_tasks` empty there is no
     * connection to point at another database, so nothing in the request cycle calls this.
     */
    public function getDatabaseName(): string
    {
        return DB::connection()->getDatabaseName();
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Every login attached to this company: the company user itself and its employees.
     *
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function employees(): HasMany
    {
        return $this->users()->where('role', UserRole::Employee);
    }

    /**
     * The categories of this company, read without the tenant scope.
     *
     * This is how the admin panel reads the data of an arbitrary company: one plain query against
     * the shared table, no current tenant needed. `App\Models\Scopes\TenantScope` is dropped
     * because the `company_id` of the relation already constrains the rows to this company.
     *
     * @return HasMany<Category, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class)->withoutGlobalScope(TenantScope::class);
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->withoutGlobalScope(TenantScope::class);
    }

    public function employeesCount(): int
    {
        return $this->employees()->count();
    }

    public function productsCount(): int
    {
        return $this->products()->count();
    }

    public function categoriesCount(): int
    {
        return $this->categories()->count();
    }

    public function remainingEmployees(): int
    {
        return max(0, $this->plan->max_employees - $this->employeesCount());
    }

    public function remainingProducts(): int
    {
        return max(0, $this->plan->max_products - $this->productsCount());
    }

    public function canAddEmployee(): bool
    {
        return $this->remainingEmployees() > 0;
    }

    public function canAddProduct(): bool
    {
        return $this->remainingProducts() > 0;
    }
}
