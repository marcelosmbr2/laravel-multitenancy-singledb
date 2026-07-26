<?php

use App\Exceptions\MissingCurrentTenant;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Scopes\TenantScope;
use App\Models\User;
use Illuminate\Database\QueryException;

/**
 * Seed one category and one product for the given company.
 */
function seedCatalogue(Company $company, string $sku): void
{
    $company->execute(function () use ($company, $sku): void {
        $category = Category::create(['name' => "{$company->name} Category"]);

        Product::create([
            'category_id' => $category->id,
            'sku' => $sku,
            'name' => "{$company->name} Widget",
            'price' => 10.00,
            'quantity' => 5,
        ]);
    });
}

test('each company only reads its own rows of the shared table', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    seedCatalogue($acme, 'ACME-1');
    seedCatalogue($globex, 'GLOBEX-1');

    expect($acme->execute(fn () => Product::pluck('sku')->all()))->toBe(['ACME-1'])
        ->and($globex->execute(fn () => Product::pluck('sku')->all()))->toBe(['GLOBEX-1'])
        // Both live in the same table, which is exactly what the scope hides.
        ->and(Product::withoutGlobalScope(TenantScope::class)->count())->toBe(2);
});

test('writing stamps the row with the current tenant', function () {
    $acme = createCompany('Acme');

    seedCatalogue($acme, 'ACME-1');

    $product = Product::withoutGlobalScope(TenantScope::class)->firstWhere('sku', 'ACME-1');

    expect($product->company_id)->toBe($acme->id)
        ->and($acme->categories()->first()->company_id)->toBe($acme->id);
});

test('a row of another company cannot be reached by its id', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    seedCatalogue($acme, 'ACME-1');
    seedCatalogue($globex, 'GLOBEX-1');

    $globexProduct = $globex->products()->firstWhere('sku', 'GLOBEX-1');

    expect($acme->execute(fn () => Product::find($globexProduct->id)))->toBeNull();
});

test('reading a tenant model without a current company is refused', function () {
    createCompany('Acme');

    expect(Company::checkCurrent())->toBeFalse();

    Product::count();
})->throws(MissingCurrentTenant::class);

test('writing a tenant model without a current company is refused', function () {
    createCompany('Acme');

    Category::create(['name' => 'Orphan']);
})->throws(MissingCurrentTenant::class);

test('a product cannot be filed under the category of another company', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    seedCatalogue($globex, 'GLOBEX-1');

    // The composite foreign key of `products` requires the category to belong to the same company.
    $acme->execute(fn () => Product::create([
        'category_id' => $globex->categories()->value('id'),
        'sku' => 'ACME-1',
        'name' => 'Stolen Widget',
        'price' => 1.00,
        'quantity' => 1,
    ]));
})->throws(QueryException::class);

test('a company reads across tenants through its relations', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    seedCatalogue($acme, 'ACME-1');
    seedCatalogue($globex, 'GLOBEX-1');

    // No current tenant here: the relation carries the `company_id` itself.
    expect($acme->products()->pluck('sku')->all())->toBe(['ACME-1'])
        ->and($globex->products()->pluck('sku')->all())->toBe(['GLOBEX-1'])
        ->and($acme->productsCount())->toBe(1)
        ->and($acme->categoriesCount())->toBe(1);
});

test('two companies may use the same sku', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    seedCatalogue($acme, 'WIDGET-1');
    seedCatalogue($globex, 'WIDGET-1');

    expect(Product::withoutGlobalScope(TenantScope::class)->where('sku', 'WIDGET-1')->count())->toBe(2);
});

test('the current tenant comes from the authenticated user', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    expect(Company::checkCurrent())->toBeFalse();

    $this->actingAs(User::factory()->employee($acme)->create())
        ->get(route('employee.dashboard'))
        ->assertOk();

    expect(Company::current()->is($acme))->toBeTrue();

    // A fresh session, as a real second visitor would have. Reusing the first one is refused by
    // `EnsureValidTenantSession` — see the dedicated test below.
    $this->flushSession();

    $this->actingAs(User::factory()->company($globex)->create())
        ->get(route('company.dashboard'))
        ->assertOk();

    expect(Company::current()->is($globex))->toBeTrue();
});

test('a session pinned to one tenant cannot be reused for another', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    $this->actingAs(User::factory()->employee($acme)->create())
        ->get(route('employee.dashboard'))
        ->assertOk();

    // Same session, another tenant: `EnsureValidTenantSession` stops it.
    $this->actingAs(User::factory()->employee($globex)->create())
        ->get(route('employee.dashboard'))
        ->assertUnauthorized();
});

test('an employee only sees the catalogue of their own company', function () {
    $acme = createCompany('Acme');
    $globex = createCompany('Globex', 'premium');

    seedCatalogue($acme, 'ACME-1');
    seedCatalogue($globex, 'GLOBEX-1');

    $this->actingAs(User::factory()->employee($acme)->create())
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSee('ACME-1')
        ->assertDontSee('GLOBEX-1');

    $this->flushSession();

    $this->actingAs(User::factory()->employee($globex)->create())
        ->get(route('employee.dashboard'))
        ->assertOk()
        ->assertSee('GLOBEX-1')
        ->assertDontSee('ACME-1');
});

test('an administrator has no current tenant of their own', function () {
    createCompany('Acme');

    $this->actingAs(User::factory()->create())
        ->get(route('admin.dashboard'))
        ->assertOk();

    expect(Company::checkCurrent())->toBeFalse();
});
