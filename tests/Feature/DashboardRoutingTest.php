<?php

use App\Models\User;

test('the shared dashboard route sends an administrator to the admin panel', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('admin.dashboard'));
});

test('the shared dashboard route sends a company owner to the company panel', function () {
    $company = createCompany('Acme');

    $this->actingAs(User::factory()->company($company)->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('company.dashboard'));
});

test('the shared dashboard route sends an employee to the employee panel', function () {
    $company = createCompany('Acme');

    $this->actingAs(User::factory()->employee($company)->create())
        ->get(route('dashboard'))
        ->assertRedirect(route('employee.dashboard'));
});

test('logging in lands on the dashboard of the role', function () {
    $company = createCompany('Acme');
    $owner = User::factory()->company($company)->create();

    $this->post(route('login'), [
        'email' => $owner->email,
        'password' => 'password',
    ])->assertRedirect(config('fortify.home'));

    $this->get(config('fortify.home'))->assertRedirect(route('company.dashboard'));
});

test('an employee cannot reach the admin panel', function () {
    $company = createCompany('Acme');

    $this->actingAs(User::factory()->employee($company)->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('a company owner cannot reach the employee panel', function () {
    $company = createCompany('Acme');

    $this->actingAs(User::factory()->company($company)->create())
        ->get(route('employee.dashboard'))
        ->assertForbidden();
});

test('an administrator cannot reach the company panel', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('company.dashboard'))
        ->assertForbidden();
});

test('guests are redirected to the login screen', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('company.dashboard'))->assertRedirect(route('login'));
    $this->get(route('employee.dashboard'))->assertRedirect(route('login'));
});
