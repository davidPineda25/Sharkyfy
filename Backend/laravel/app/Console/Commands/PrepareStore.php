<?php

namespace App\Console\Commands;

use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoExtrasSeeder;
use Database\Seeders\DemoReviewSeeder;
use Database\Seeders\RetireFirstDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDOException;

class PrepareStore extends Command
{
    protected $signature = 'store:prepare';

    protected $description = 'Create the database, its tables and, the first time, the demo data. Safe to repeat';

    private const NEW_DEMO = [
        RetireFirstDemoSeeder::class, DemoCatalogSeeder::class, DemoReviewSeeder::class, DemoExtrasSeeder::class,
    ];

    public function handle(): int
    {
        try {
            // Without --force Laravel would ask before creating a missing database.
            $this->call('migrate', ['--force' => true]);

            if (ProductModel::withTrashed()->doesntExist()) {
                DB::transaction(fn () => $this->call('db:seed', ['--force' => true]));
            } else {
                // New versions may add permissions.
                $this->callSilently('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
            }
            if (app()->isLocal() && RetireFirstDemoSeeder::isNeeded()) {
                $this->line('  Replacing the first demo products with the new catalog...');
                DB::transaction(function () {
                    foreach (self::NEW_DEMO as $seeder) {
                        $this->callSilently('db:seed', ['--class' => $seeder, '--force' => true]);
                    }
                });
            }
            $this->info('  Database ready: '.ProductModel::count().' products in "'.DB::getDatabaseName().'".');

            return self::SUCCESS;
        } catch (PDOException $e) {
            $this->error($e->getMessage());
            $this->line(match ($e->errorInfo[1] ?? null) {
                1045 => 'MySQL refused the account. Set DB_USERNAME and DB_PASSWORD in Backend/laravel/.env to the ones you use in HeidiSQL.',
                2002 => 'MySQL is not running. Press "Start All" in Laragon.',
                default => 'Check the DB_ values in Backend/laravel/.env.',
            });

            return self::FAILURE;
        }
    }
}
