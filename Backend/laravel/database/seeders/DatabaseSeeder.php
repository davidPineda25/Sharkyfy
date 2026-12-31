<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Demo products, accounts and orders never reach a real environment.
        if (app()->environment('local', 'demo')) {
            $this->call([
                DemoUserSeeder::class, DemoCatalogSeeder::class, DemoActivitySeeder::class, DemoReviewSeeder::class,
                DemoExtrasSeeder::class,
            ]);
        }
    }
}
