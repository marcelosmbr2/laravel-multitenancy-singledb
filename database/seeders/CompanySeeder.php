<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Plan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates the two example tenants with their users and catalogues.
 */
class CompanySeeder extends Seeder
{
    /**
     * @var list<array{name: string, slug: string, plan: string, employees: int}>
     */
    private const COMPANIES = [
        ['name' => 'Acme', 'slug' => 'acme', 'plan' => 'basic', 'employees' => 3],
        ['name' => 'Globex', 'slug' => 'globex', 'plan' => 'premium', 'employees' => 4],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::COMPANIES as $definition) {
            $company = Company::updateOrCreate(['slug' => $definition['slug']], [
                'plan_id' => Plan::where('slug', $definition['plan'])->value('id'),
                'name' => $definition['name'],
                'document' => fake()->numerify('##.###.###/####-##'),
                'phone' => fake()->numerify('+55 11 9####-####'),
            ]);

            $this->seedUsers($company, $definition['employees']);

            // The catalogue is seeded with the company current, which is what stamps `company_id`
            // on every category and product it creates.
            $company->execute(fn () => $this->call(TenantDataSeeder::class));

            $this->command?->info("Seeded {$company->name} ({$company->slug})");
        }
    }

    /**
     * The users are created through the relation, which fills `company_id` without it having to be
     * mass assignable on the model.
     */
    private function seedUsers(Company $company, int $employees): void
    {
        $company->users()->updateOrCreate(['email' => "owner@{$company->slug}.test"], [
            'name' => "{$company->name} Owner",
            'role' => UserRole::Company,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        foreach (range(1, $employees) as $index) {
            $company->users()->updateOrCreate(['email' => "employee{$index}@{$company->slug}.test"], [
                'name' => "{$company->name} Employee {$index}",
                'role' => UserRole::Employee,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
        }
    }
}
