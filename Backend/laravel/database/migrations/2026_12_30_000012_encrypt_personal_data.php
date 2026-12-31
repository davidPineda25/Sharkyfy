<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Phones and addresses are stored encrypted with APP_KEY. An encrypted value needs more room than the original. */
return new class extends Migration
{
    private const COLUMNS = [
        'users' => ['phone'],
        'addresses' => ['recipient', 'phone', 'line1', 'line2'],
        'orders' => ['shipping_address'],
    ];

    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->text('phone')->nullable()->change());
        Schema::table('addresses', function (Blueprint $table) {
            $table->text('recipient')->change();
            $table->text('phone')->change();
            $table->text('line1')->change();
            $table->text('line2')->nullable()->change();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->text('shipping_address')->change());

        // MySQL cannot undo a migration that stops halfway, so what is already encrypted is left alone.
        $this->rewrite(fn (string $value) => $this->decrypted($value) === null ? Crypt::encryptString($value) : $value);
    }

    public function down(): void
    {
        $this->rewrite(fn (string $value) => $this->decrypted($value) ?? $value);

        Schema::table('users', fn (Blueprint $table) => $table->string('phone', 30)->nullable()->change());
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('recipient', 120)->change();
            $table->string('phone', 30)->change();
            $table->string('line1', 160)->change();
            $table->string('line2', 160)->nullable()->change();
        });
        Schema::table('orders', fn (Blueprint $table) => $table->json('shipping_address')->change());
    }

    private function rewrite(Closure $change): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            DB::table($table)->select(['id', ...$columns])->chunkById(200, function ($rows) use ($table, $columns, $change) {
                foreach ($rows as $row) {
                    $values = array_filter(array_intersect_key((array) $row, array_flip($columns)), is_string(...));
                    if ($values !== []) {
                        DB::table($table)->where('id', $row->id)->update(array_map($change, $values));
                    }
                }
            });
        }
    }

    private function decrypted(string $value): ?string
    {
        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return null;
        }
    }
};
