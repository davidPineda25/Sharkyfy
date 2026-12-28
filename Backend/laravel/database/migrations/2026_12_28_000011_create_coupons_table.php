<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('kind', 10);
            // A percentage from 1 to 100, or an amount in cents.
            $table->unsignedBigInteger('value');
            $table->unsignedBigInteger('min_subtotal_cents')->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->boolean('once_per_customer')->default(true);
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // The code is copied, so editing a coupon does not rewrite old orders.
            $table->string('coupon_code', 30)->nullable()->index();
            $table->unsignedBigInteger('discount_cents')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['coupon_code']);
            $table->dropColumn(['coupon_code', 'discount_cents']);
        });
        Schema::dropIfExists('coupons');
    }
};
