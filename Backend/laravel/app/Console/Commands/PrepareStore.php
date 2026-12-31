<?php

namespace App\Console\Commands;

use App\Infrastructure\Persistence\Eloquent\Models\AddressModel;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Database\Seeders\DemoCatalogSeeder;
use Database\Seeders\DemoExtrasSeeder;
use Database\Seeders\DemoReviewSeeder;
use Database\Seeders\RetireFirstDemoSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Contracts\Encryption\DecryptException;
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
        if (app()->environment('demo') && in_array(config('store.demo_password'), [null, '', 'sharky123'], true)) {
            $this->error('Set STORE_DEMO_PASSWORD first. The usual password is public, and the demo accounts include the administrator.');

            return self::FAILURE;
        }

        try {
            // Without --force Laravel would ask before creating a missing database.
            $this->call('migrate', ['--force' => true]);

            if (ProductModel::withTrashed()->doesntExist()) {
                DB::transaction(fn () => $this->call('db:seed', ['--force' => true]));
            } else {
                // New versions may add permissions.
                $this->callSilently('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true]);
            }
            if (! $this->canReadPersonalData()) {
                $this->error('The phones and addresses in this database were encrypted with another APP_KEY.');
                $this->line('Copy the APP_KEY line from Backend/laravel/.env of the copy that created them into the .env of this one.');
                $this->line('To start over with new demo data instead (it deletes everything): php artisan migrate:fresh --seed');

                return self::FAILURE;
            }
            if (app()->environment('local', 'demo') && RetireFirstDemoSeeder::isNeeded()) {
                $this->line('  Replacing the first demo products with the new catalog...');
                DB::transaction(function () {
                    foreach (self::NEW_DEMO as $seeder) {
                        $this->callSilently('db:seed', ['--class' => $seeder, '--force' => true]);
                    }
                });
            }
            if (app()->environment('local', 'demo') && DemoCatalogSeeder::isOutdated()) {
                $this->line('  Adding the new demo products...');
                DB::transaction(function () {
                    $this->callSilently('db:seed', ['--class' => DemoCatalogSeeder::class, '--force' => true]);
                    $this->callSilently('db:seed', ['--class' => DemoReviewSeeder::class, '--force' => true]);
                });
            }
            $this->info('  Database ready: '.ProductModel::count().' products in "'.DB::getDatabaseName().'".');

            return self::SUCCESS;
        } catch (PDOException $e) {
            $this->error($e->getMessage());
            $this->line(app()->environment('demo') ? 'Check the DB_ variables of the host.' : match ($e->errorInfo[1] ?? null) {
                1045 => 'MySQL refused the account. Set DB_USERNAME and DB_PASSWORD in Backend/laravel/.env to the ones you use in HeidiSQL.',
                2002 => 'MySQL is not running. Press "Start All" in Laragon.',
                default => 'Check the DB_ values in Backend/laravel/.env.',
            });

            return self::FAILURE;
        }
    }

    private function canReadPersonalData(): bool
    {
        try {
            AddressModel::first()?->phone;
            OrderModel::first()?->shipping_address;
            UserModel::whereNotNull('phone')->first()?->phone;

            return true;
        } catch (DecryptException) {
            return false;
        }
    }
}
