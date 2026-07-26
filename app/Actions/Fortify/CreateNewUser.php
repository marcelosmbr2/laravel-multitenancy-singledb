<?php

namespace App\Actions\Fortify;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registration is for companies only: it creates the tenant and returns the company owner, whom
 * Fortify then authenticates.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered company with its owner.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'company_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'plan' => ['required', 'string', Rule::exists(Plan::class, 'slug')],
            'password' => $this->passwordRules(),
        ])->validate();

        $plan = Plan::where('slug', $input['plan'])->firstOrFail();
        $slug = $this->uniqueSlug($input['company_name']);

        // A single transaction is enough now that the tenant has no database to provision: the
        // company and its owner are two rows of the same database.
        return DB::transaction(function () use ($input, $plan, $slug): User {
            $company = Company::create([
                'plan_id' => $plan->id,
                'name' => $input['company_name'],
                'slug' => $slug,
            ]);

            // Through the relation, so `company_id` never has to be mass assignable.
            return $company->users()->create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => Hash::make($input['password']),
                'role' => UserRole::Company,
            ]);
        });
    }

    /**
     * Build a slug that no other company holds yet.
     */
    private function uniqueSlug(string $companyName): string
    {
        $base = Str::slug($companyName) ?: 'company';
        $slug = $base;
        $suffix = 1;

        while (Company::where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$suffix;
        }

        return $slug;
    }
}
