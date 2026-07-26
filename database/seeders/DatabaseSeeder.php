<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Only the globally scoped seeders are listed here. `CompanySeeder` calls `TenantDataSeeder`
     * inside the context of each company it creates.
     */
    public function run(): void
    {
        $this->call([
            PlanSeeder::class,
            AdminSeeder::class,
            CompanySeeder::class,
        ]);
    }
}
