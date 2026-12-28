<?php

namespace App\Domain\User;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $email,
        public readonly Role $role,
        public readonly bool $isActive,
    ) {}
}
