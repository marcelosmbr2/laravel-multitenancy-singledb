<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\PlanSeeder;

beforeEach(function () {
    $this->seed(PlanSeeder::class);
});

/**
 * @return array<string, string>
 */
function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'company_name' => 'Initech',
        'plan' => 'basic',
        'name' => 'Peter Gibbons',
        'email' => 'peter@initech.test',
        'password' => 'password-of-the-test',
        'password_confirmation' => 'password-of-the-test',
    ], $overrides);
}

test('registration screen can be rendered', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Register your company')
        ->assertSee('Basic')
        ->assertSee('Premium');
});

test('registering a company creates the tenant and its owner', function () {
    $this->post(route('register'), registrationPayload())
        ->assertRedirect(config('fortify.home'));

    $company = Company::firstWhere('slug', 'initech');

    expect($company)->not->toBeNull()
        ->and($company->plan->slug)->toBe('basic');

    // A brand new tenant starts with an empty catalogue.
    $company->execute(function (): void {
        expect(Category::count())->toBe(0)
            ->and(Product::count())->toBe(0);
    });

    $owner = User::firstWhere('email', 'peter@initech.test');

    expect($owner->role)->toBe(UserRole::Company)
        ->and($owner->company_id)->toBe($company->id);

    $this->assertAuthenticatedAs($owner);
});

test('a registered company owner lands on the company dashboard', function () {
    $this->post(route('register'), registrationPayload());

    $this->get(config('fortify.home'))->assertRedirect(route('company.dashboard'));

    $this->get(route('company.dashboard'))
        ->assertOk()
        ->assertSee('Initech');
});

test('two companies with the same name get distinct slugs', function () {
    $this->post(route('register'), registrationPayload());

    $this->post(route('logout'));

    $this->post(route('register'), registrationPayload([
        'email' => 'samir@initech.test',
    ]));

    $slugs = Company::orderBy('id')->pluck('slug');

    expect($slugs->all())->toBe(['initech', 'initech-2'])
        ->and($slugs->unique())->toHaveCount(2);
});

test('registration requires a company name', function () {
    $this->post(route('register'), registrationPayload(['company_name' => '']))
        ->assertSessionHasErrors('company_name');

    expect(Company::count())->toBe(0);
    $this->assertGuest();
});

test('registration requires a known plan', function () {
    $this->post(route('register'), registrationPayload(['plan' => 'enterprise']))
        ->assertSessionHasErrors('plan');

    expect(Company::count())->toBe(0);
    $this->assertGuest();
});

test('registration requires a matching password confirmation', function () {
    $this->post(route('register'), registrationPayload([
        'password_confirmation' => 'a-different-password',
    ]))->assertSessionHasErrors('password');

    expect(Company::count())->toBe(0);
    $this->assertGuest();
});

test('registration requires a unique email address', function () {
    $existing = User::factory()->create();

    $this->post(route('register'), registrationPayload(['email' => $existing->email]))
        ->assertSessionHasErrors('email');

    expect(Company::count())->toBe(0);
});
