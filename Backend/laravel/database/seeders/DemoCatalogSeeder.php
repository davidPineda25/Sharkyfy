<?php

namespace Database\Seeders;

use App\Application\Catalog\SaveCategory;
use App\Application\Catalog\SaveProduct;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    public function run(SaveCategory $saveCategory, SaveProduct $saveProduct): void
    {
        if (ProductModel::exists()) {
            return;
        }

        $categories = [];
        foreach ([
            ['Sound', 'Headphones, speakers and vinyl.', '#F59AA8'],
            ['Desk', 'Tools for the place where you work.', '#DDE84A'],
            ['Outdoor', 'Made to leave the house with you.', '#8FB4FF'],
            ['Kitchen', 'Better mornings, one cup at a time.', '#FF9668'],
        ] as $position => [$name, $description, $color]) {
            $categories[$name] = $saveCategory->handle(null, [
                'name' => $name, 'description' => $description, 'color_hex' => $color, 'position' => $position,
            ]);
        }

        foreach (array_reverse($this->products()) as $p) {
            $variants = [];
            foreach ($p['colors'] as [$colorName, $hex]) {
                foreach ($p['sizes'] ?? [null => $p['price']] as $size => $price) {
                    $variants[] = [
                        'sku' => strtoupper(implode('-', array_filter([
                            $p['code'], substr($colorName, 0, 3), preg_replace('/[^0-9A-Za-z]/', '', (string) $size),
                        ]))),
                        'color_name' => $colorName,
                        'color_hex' => $hex,
                        'size' => $size === '' ? null : $size,
                        'price_cents' => $price * 100,
                        'stock' => $p['stock'][count($variants) % count($p['stock'])],
                    ];
                }
            }

            $saveProduct->handle(null, [
                'name' => $p['name'],
                'tagline' => $p['tagline'],
                'description' => $p['description'],
                'status' => 'active',
                'model_key' => $p['model'],
                'is_featured' => $p['featured'] ?? false,
                'category_ids' => array_map(fn ($name) => $categories[$name], $p['categories']),
                'variants' => $variants,
            ]);
        }
    }

    /** @return list<array<string, mixed>> prices in whole pesos */
    private function products(): array
    {
        return [
            [
                'code' => 'MAKO', 'name' => 'Mako Headphones', 'model' => 'headphones', 'featured' => true,
                'tagline' => 'Closed-back, wireless, very quiet inside',
                'description' => "Soft oval cups that seal without squeezing, and a headband that spreads the weight so you forget it is there.\n\nUp to 38 hours per charge. Folds flat. Comes with a cable for the days you forget to charge.",
                'categories' => ['Sound'], 'price' => 489000, 'stock' => [18, 9, 4],
                'colors' => [['Goblin', '#F0788C'], ['Trench', '#3B1526'], ['Lemon', '#D9E23C']],
            ],
            [
                'code' => 'SONAR', 'name' => 'Sonar Speaker', 'model' => 'speaker', 'featured' => true,
                'tagline' => 'A small speaker with a wide voice',
                'description' => "One full-range driver and a passive radiator at the back. Put it near a wall and the low end doubles.\n\nSplash resistant, 14 hours of battery, pairs with a second one for stereo.",
                'categories' => ['Sound', 'Outdoor'], 'price' => 259000, 'stock' => [22, 15, 0],
                'colors' => [['Lagoon', '#2F6BFF'], ['Coral', '#FF6A45'], ['Bone', '#EFE6DC']],
            ],
            [
                'code' => 'EDDY', 'name' => 'Eddy Turntable', 'model' => 'turntable',
                'tagline' => 'Belt drive, two speeds, no fuss',
                'description' => "A heavy platter, a straight arm and a built-in preamp, so it plugs into any speaker.\n\nArrives calibrated: place the platter, drop the needle and play.",
                'categories' => ['Sound'], 'price' => 879000, 'stock' => [6, 3],
                'colors' => [['Lemon', '#D9E23C'], ['Trench', '#3B1526']],
            ],
            [
                'code' => 'NAUT', 'name' => 'Nautilus Keyboard', 'model' => 'keyboard', 'featured' => true,
                'tagline' => 'Compact, tactile, pleasantly loud',
                'description' => "A 65% layout with arrows, in a solid case that does not flex. Switches are hot-swappable, so you can change the feel without soldering.\n\nWorks over cable or Bluetooth with three devices.",
                'categories' => ['Desk'], 'price' => 425000, 'stock' => [11, 7, 5],
                'colors' => [['Lagoon', '#2F6BFF'], ['Goblin', '#F0788C'], ['Bone', '#EFE6DC']],
            ],
            [
                'code' => 'ANGL', 'name' => 'Angler Lamp', 'model' => 'lamp', 'featured' => true,
                'tagline' => 'A warm light that leans in',
                'description' => "Named after the fish that carries its own lamp. The arm bends where you need it and stays there.\n\nThree brightness levels, touch dimmer on the base, warm 2700 K light.",
                'categories' => ['Desk'], 'price' => 198000, 'stock' => [14, 20, 8],
                'colors' => [['Coral', '#FF6A45'], ['Lemon', '#D9E23C'], ['Trench', '#3B1526']],
            ],
            [
                'code' => 'KELP', 'name' => 'Kelp Planter', 'model' => 'planter',
                'tagline' => 'Ribbed ceramic with a hidden tray',
                'description' => "The ribs run from base to rim and hide a drainage tray, so you can water without a plate underneath.\n\nFits a 12 cm nursery pot. The plant is not included.",
                'categories' => ['Desk', 'Kitchen'], 'price' => 84000, 'stock' => [30, 26, 17],
                'colors' => [['Bone', '#EFE6DC'], ['Coral', '#FF6A45'], ['Lagoon', '#2F6BFF']],
            ],
            [
                'code' => 'TIDAL', 'name' => 'Tidal Bottle', 'model' => 'bottle', 'featured' => true,
                'tagline' => 'Cold for a day, hot until lunch',
                'description' => "Double-wall steel with a powder coat that keeps its grip when wet. The loop on the cap holds a finger or a carabiner.\n\nDoes not sweat, does not leak, fits a bike cage in the 500 ml size.",
                'categories' => ['Outdoor', 'Kitchen'], 'price' => 0, 'stock' => [40, 32, 25, 3],
                'sizes' => ['500 ml' => 89000, '750 ml' => 109000],
                'colors' => [['Lemon', '#D9E23C'], ['Lagoon', '#2F6BFF'], ['Goblin', '#F0788C']],
            ],
            [
                'code' => 'DEPTH', 'name' => 'Depth Watch', 'model' => 'watch', 'featured' => true,
                'tagline' => 'A diver you can wear to dinner',
                'description' => "Automatic movement, 200 m water resistance and a bezel that clicks properly.\n\nSapphire crystal and a rubber strap that takes a standard 20 mm replacement.",
                'categories' => ['Outdoor'], 'price' => 1290000, 'stock' => [5, 2, 6],
                'colors' => [['Trench', '#3B1526'], ['Coral', '#FF6A45'], ['Lagoon', '#2F6BFF']],
            ],
            [
                'code' => 'POLAR', 'name' => 'Polar Shades', 'model' => 'sunglasses',
                'tagline' => 'Thick frame, polarized lens',
                'description' => "Bio-acetate frame with spring hinges. The polarized lens cuts glare from water and wet roads.\n\n100% UVA and UVB protection. Includes a soft pouch.",
                'categories' => ['Outdoor'], 'price' => 176000, 'stock' => [13, 19, 10],
                'colors' => [['Goblin', '#F0788C'], ['Trench', '#3B1526'], ['Lemon', '#D9E23C']],
            ],
            [
                'code' => 'DORSAL', 'name' => 'Dorsal Skateboard', 'model' => 'skateboard',
                'tagline' => 'Seven plies of maple, ready to ride',
                'description' => "A complete board: medium concave, aluminium trucks and 54 mm wheels that forgive rough streets.\n\nAssembled and adjusted before it ships.",
                'categories' => ['Outdoor'], 'price' => 0, 'stock' => [8, 6, 9, 4],
                'sizes' => ['8.0 in' => 329000, '8.25 in' => 339000],
                'colors' => [['Coral', '#FF6A45'], ['Lagoon', '#2F6BFF']],
            ],
            [
                'code' => 'REEF', 'name' => 'Reef Mug', 'model' => 'mug',
                'tagline' => 'A generous handle and 350 ml of coffee',
                'description' => "Stoneware with a thick wall that holds the heat, and a round handle that fits three fingers.\n\nDishwasher and microwave safe.",
                'categories' => ['Kitchen'], 'price' => 46000, 'stock' => [50, 44, 38, 29],
                'colors' => [['Coral', '#FF6A45'], ['Lemon', '#D9E23C'], ['Goblin', '#F0788C'], ['Lagoon', '#2F6BFF']],
            ],
            [
                'code' => 'GEYS', 'name' => 'Geyser Kettle', 'model' => 'kettle',
                'tagline' => 'Slow, precise pour for filter coffee',
                'description' => "The gooseneck spout gives you a thin, steady stream, and the handle stays cool.\n\n0.9 litres, works on gas, electric and induction.",
                'categories' => ['Kitchen'], 'price' => 215000, 'stock' => [12, 5, 9],
                'colors' => [['Bone', '#EFE6DC'], ['Trench', '#3B1526'], ['Goblin', '#F0788C']],
            ],
        ];
    }
}
