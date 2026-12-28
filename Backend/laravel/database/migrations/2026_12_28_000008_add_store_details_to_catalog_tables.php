<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Real photos replace the 3D models: specifications, sale prices, photos per color and category covers. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('model_key');
            // List of {label, value}: material, size, care...
            $table->json('details')->nullable();
        });
        Schema::table('product_variants', function (Blueprint $table) {
            // Price before a discount. Null when the variant is not on sale.
            $table->unsignedBigInteger('compare_at_cents')->nullable();
        });
        Schema::table('product_images', function (Blueprint $table) {
            $table->string('color_name', 40)->nullable();
        });
        Schema::table('categories', function (Blueprint $table) {
            // Groups categories in the store menu.
            $table->string('department', 40)->nullable()->index();
            $table->string('image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['department']);
            $table->dropColumn(['department', 'image_path']);
        });
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn('color_name'));
        Schema::table('product_variants', fn (Blueprint $table) => $table->dropColumn('compare_at_cents'));
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('details');
            $table->string('model_key', 40)->nullable();
        });
    }
};
