<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        // Demo data never reaches a real environment.
        if (app()->isLocal()) {
            $this->call([DemoUserSeeder::class, DemoCatalogSeeder::class]);
        }
    }
}
