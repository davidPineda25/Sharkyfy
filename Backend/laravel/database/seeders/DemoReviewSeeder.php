<?php

namespace Database\Seeders;

use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\ProductModel;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Sample reviews for the demo catalog, written by sample shoppers. Products that already have reviews are skipped. */
class DemoReviewSeeder extends Seeder
{
    private const SHOPPERS = [
        'Camila Torres', 'Mateo Gil', 'Valentina Rojas', 'Julian Ospina', 'Daniela Pardo',
        'Nicolas Vega', 'Paula Cardenas', 'Tomas Herrera', 'Isabel Navarro', 'Samuel Leon',
    ];

    private const BODIES = [
        5 => [
            'Exactly like the photos. It arrived well packed and a day early.',
            'Better quality than I expected at this price. I would buy it again.',
            'I use it every day and it still looks new.',
            'The color is even nicer in person.',
            'Bought it as a gift and ended up ordering another one for me.',
            'Simple, solid and well made. Nothing to complain about.',
            'Great finish. You can tell someone cared about the details.',
            'It was the last piece missing at home. Very happy with it.',
        ],
        4 => [
            'Very good overall. The instructions could be clearer.',
            'Nice materials. Delivery took one day more than promised.',
            'It does what it says. I would love to see more colors.',
            'Good purchase. A bit bigger than I imagined, so check the measurements.',
            'Comfortable and well built. One star less because of the packaging.',
        ],
        3 => [
            'It is fine, although the tone is a little darker than on my screen.',
            'Does the job. I expected a slightly thicker material.',
        ],
    ];

    public function run(): void
    {
        $password = Hash::make(config('store.demo_password'));
        $userIds = array_map(function (string $name) use ($password) {
            $user = UserModel::firstOrCreate(['email' => Str::slug($name, '.').'@sharkyfy.test'], [
                'name' => $name, 'password' => $password, 'is_active' => true,
            ]);
            $user->syncRoles([Role::Customer->value]);

            return $user->id;
        }, self::SHOPPERS);

        $products = ProductModel::whereDoesntHave('reviews')
            ->whereHas('variants', fn ($q) => $q->where('sku', 'like', 'SF1%'))->orderBy('slug')->get();

        $rows = [];
        foreach ($products as $product) {
            // The slug decides everything, so every install shows the same reviews.
            $seed = crc32($product->slug);
            $total = $seed % 7;
            for ($i = 0; $i < $total; $i++) {
                $roll = ($seed >> ($i + 3)) % 10;
                $rating = $roll < 6 ? 5 : ($roll < 9 ? 4 : 3);
                $at = now()->subDays(($seed >> $i) % 90 + 1)->subMinutes($seed % 600);
                $rows[] = [
                    'user_id' => $userIds[($seed + $i) % count($userIds)],
                    'product_id' => $product->id,
                    'rating' => $rating,
                    'body' => self::BODIES[$rating][(($seed >> 5) + $i) % count(self::BODIES[$rating])],
                    'is_visible' => true, 'created_at' => $at, 'updated_at' => $at,
                ];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            ReviewModel::insert($chunk);
        }
    }
}
