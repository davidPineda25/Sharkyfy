<?php

namespace Database\Seeders;

use App\Application\Address\SaveAddress;
use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    /** Every demo account uses this password. */
    public const PASSWORD = 'sharky123';

    public function run(SaveAddress $addresses): void
    {
        $people = [
            ['Ada Admin', 'admin@sharkyfy.test', Role::Admin],
            ['Eli Editor', 'editor@sharkyfy.test', Role::Editor],
            ['Cam Customer', 'customer@sharkyfy.test', Role::Customer],
            ['Laura Mejia', 'laura@sharkyfy.test', Role::Customer],
            ['Andres Rios', 'andres@sharkyfy.test', Role::Customer],
            ['Sofia Duarte', 'sofia@sharkyfy.test', Role::Customer],
        ];

        foreach ($people as [$name, $email, $role]) {
            $user = UserModel::firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => self::PASSWORD, 'is_active' => true,
            ]);
            $user->syncRoles([$role->value]);

            if ($role === Role::Customer && $user->addresses()->doesntExist()) {
                $addresses->handle($user->id, null, [
                    'label' => 'Home',
                    'recipient' => $name,
                    'phone' => '300 555 0100',
                    'line1' => 'Calle 85 # 11-53',
                    'line2' => 'Apt 402',
                    'city' => 'Bogota',
                    'state' => 'Cundinamarca',
                    'postal_code' => '110221',
                ]);
            }
        }
    }
}
