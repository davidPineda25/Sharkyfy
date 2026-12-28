<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Moves a demo catalog that was seeded with the first palette to the current one. Real products are left alone. */
return new class extends Migration
{
    private const COLORS = [
        ['Goblin', '#F0788C', 'Foam', '#3CF8D5'],
        ['Trench', '#3B1526', 'Abyss', '#06526A'],
        ['Lemon', '#D9E23C', 'Mist', '#A5F2E3'],
        ['Lagoon', '#2F6BFF', 'Lagoon', '#147C87'],
        ['Coral', '#FF6A45', 'Reef', '#23AEA7'],
        ['Bone', '#EFE6DC', 'Pearl', '#F1FBF9'],
    ];

    private const CATEGORIES = [
        ['Sound', '#F59AA8', '#7FE9D8'],
        ['Desk', '#DDE84A', '#B9F3E8'],
        ['Outdoor', '#8FB4FF', '#5FD6CB'],
        ['Kitchen', '#FF9668', '#D6F7F0'],
    ];

    public function up(): void
    {
        foreach (self::CATEGORIES as [$name, $old, $new]) {
            DB::table('categories')->where('name', $name)->where('color_hex', $old)->update(['color_hex' => $new]);
        }

        foreach (self::COLORS as [$oldName, $oldHex, $newName, $newHex]) {
            $code = fn (string $sku) => preg_replace(
                '/^([A-Z]+)-'.strtoupper(substr($oldName, 0, 3)).'(?=-|$)/', '$1-'.strtoupper(substr($newName, 0, 3)), $sku
            );
            foreach (DB::table('product_variants')->where('color_name', $oldName)->where('color_hex', $oldHex)->get() as $variant) {
                DB::table('product_variants')->where('id', $variant->id)
                    ->update(['color_name' => $newName, 'color_hex' => $newHex, 'sku' => $code($variant->sku)]);

                foreach (DB::table('order_items')->where('product_variant_id', $variant->id)->get() as $item) {
                    DB::table('order_items')->where('id', $item->id)->update([
                        'sku' => $code($item->sku),
                        'variant_label' => str_replace($oldName, $newName, (string) $item->variant_label),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // The old colors are not worth bringing back.
    }
};
