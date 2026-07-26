<?php

use App\Models\Company;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Current tenant
|--------------------------------------------------------------------------
|
| The current tenant is bound in the container, which outlives a single request. Forgetting it
| between tests keeps a company made current by one test from scoping the queries of the next.
|
*/

afterEach(function () {
    Company::forgetCurrent();
});

/**
 * Create a company with a plan.
 */
function createCompany(string $name = 'Acme', string $planSlug = 'basic'): Company
{
    $plan = Plan::firstWhere('slug', $planSlug) ?? Plan::factory()->{$planSlug}()->create();

    return Company::factory()->named($name)->create(['plan_id' => $plan->id]);
}

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});
