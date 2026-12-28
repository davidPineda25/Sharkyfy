<?php

namespace App\Application\User;

use App\Application\Shared\Page;

interface UserQueries
{
    /** @return array<string, mixed> the signed-in user with role and permissions */
    public function profile(int $userId): array;

    public function all(?string $search, ?string $role, int $page): Page;
}
