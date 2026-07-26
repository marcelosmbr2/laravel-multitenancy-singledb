<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Company;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Employee;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/*
 * `fortify.home` points here. It only redirects, so that each role lands on its own dashboard.
 */
Route::get('/dashboard', DashboardController::class)
    ->middleware('auth')
    ->name('dashboard');

/*
 * The global panel. No `tenant` middleware group on purpose: an administrator has no tenant of
 * their own and switches between companies as they browse, which `EnsureValidTenantSession` would
 * reject with a 401.
 */
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/companies/{company}', [Admin\CompanyController::class, 'show'])->name('companies.show');
    });

Route::middleware(['auth', 'role:company', 'tenant'])
    ->prefix('company')
    ->name('company.')
    ->group(function () {
        Route::get('/', [Company\DashboardController::class, 'index'])->name('dashboard');
    });

Route::middleware(['auth', 'role:employee', 'tenant'])
    ->prefix('employee')
    ->name('employee.')
    ->group(function () {
        Route::get('/', [Employee\DashboardController::class, 'index'])->name('dashboard');
    });
