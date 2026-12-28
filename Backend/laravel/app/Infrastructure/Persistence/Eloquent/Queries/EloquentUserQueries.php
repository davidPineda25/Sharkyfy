<?php

namespace App\Infrastructure\Persistence\Eloquent\Queries;

use App\Application\Shared\Page;
use App\Application\User\UserQueries;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;

final class EloquentUserQueries implements UserQueries
{
    use BuildsPages;

    public function profile(int $userId): array
    {
        $user = UserModel::findOrFail($userId);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'birthday' => $user->birthday?->toDateString(),
            'role' => $user->getRoleNames()->first(),
            'permissions' => $user->getAllPermissions()->pluck('name')->all(),
        ];
    }

    public function all(?string $search, ?string $role, int $page): Page
    {
        $query = UserModel::with('roles')->withCount('orders')
            ->when($search, fn ($q) => $this->contains($q, ['name', 'email'], $search))
            ->when($role, fn ($q) => $q->whereHas('roles', fn ($q) => $q->where('name', $role)))
            ->orderBy('name')->orderBy('id');

        return $this->page($query, $page, 20, fn (UserModel $u) => [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->roles->first()?->name,
            'is_active' => $u->is_active,
            'orders_count' => $u->orders_count,
            'created_at' => $u->created_at->toIso8601String(),
        ]);
    }
}
