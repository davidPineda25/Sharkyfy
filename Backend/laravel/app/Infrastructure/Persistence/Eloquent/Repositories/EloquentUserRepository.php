<?php

namespace App\Infrastructure\Persistence\Eloquent\Repositories;

use App\Domain\User\Role;
use App\Domain\User\User;
use App\Domain\User\UserRepository;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Support\Facades\Hash;

final class EloquentUserRepository implements UserRepository
{
    public function find(int $id): ?User
    {
        $model = UserModel::find($id);

        return $model ? $this->toDomain($model) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $model = UserModel::where('email', mb_strtolower($email))->first();

        return $model ? $this->toDomain($model) : null;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return UserModel::where('email', mb_strtolower($email))
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }

    public function register(string $name, string $email, string $plainPassword): User
    {
        $model = UserModel::create([
            'name' => $name,
            'email' => mb_strtolower($email),
            'password' => $plainPassword,
            'is_active' => true,
        ]);
        $model->assignRole(Role::Customer->value);

        return $this->toDomain($model);
    }

    public function findByCredentials(string $email, string $plainPassword): ?User
    {
        $model = UserModel::where('email', mb_strtolower($email))->first();

        return $model && Hash::check($plainPassword, $model->password) ? $this->toDomain($model) : null;
    }

    public function updateProfile(int $id, array $profile): void
    {
        UserModel::findOrFail($id)->update(['email' => mb_strtolower($profile['email'])] + $profile);
    }

    public function passwordMatches(int $id, string $plainPassword): bool
    {
        return Hash::check($plainPassword, UserModel::findOrFail($id)->password);
    }

    public function changePassword(int $id, string $plainPassword): void
    {
        UserModel::findOrFail($id)->update(['password' => $plainPassword]);
    }

    public function changeRole(int $id, Role $role): void
    {
        UserModel::findOrFail($id)->syncRoles([$role->value]);
    }

    public function setActive(int $id, bool $isActive): void
    {
        UserModel::findOrFail($id)->update(['is_active' => $isActive]);
    }

    private function toDomain(UserModel $model): User
    {
        return new User(
            $model->id, $model->name, $model->email,
            Role::from($model->getRoleNames()->first() ?? Role::Customer->value), $model->is_active,
        );
    }
}
