<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 24)->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->index();
            $table->char('currency', 3)->default('COP');
            $table->unsignedBigInteger('subtotal_cents');
            $table->unsignedBigInteger('shipping_cents');
            $table->unsignedBigInteger('total_cents');
            // Copy of the address at purchase time: editing an address must not rewrite old orders.
            $table->json('shipping_address');
            $table->string('notes', 500)->nullable();
            $table->timestamp('placed_at')->index();
            $table->timestamps();
            $table->index(['user_id', 'placed_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            // Copy of what was bought, so catalog edits do not alter history.
            $table->string('product_name', 120);
            $table->string('variant_label', 100)->nullable();
            $table->string('sku', 60);
            $table->unsignedBigInteger('unit_price_cents');
            $table->unsignedInteger('quantity');
            $table->unique(['order_id', 'product_variant_id']);
        });

        Schema::create('order_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->timestamp('created_at');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('reference', 80)->unique();
            $table->string('method', 20);
            $table->string('status', 20)->index();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3)->default('COP');
            $table->string('failure_reason', 160)->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();
        });

        // Ledger of every stock change: who, why and for which order.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('quantity');
            $table->unsignedInteger('stock_after');
            $table->string('reason', 20);
            $table->string('note', 160)->nullable();
            $table->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_status_changes');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
