<?php

namespace App\Domain\User;

interface UserRepository
{
    public function find(int $id): ?User;

    public function findByEmail(string $email): ?User;

    public function emailExists(string $email, ?int $exceptId = null): bool;

    public function register(string $name, string $email, string $plainPassword): User;

    /** Null when the email is unknown or the password is wrong. */
    public function findByCredentials(string $email, string $plainPassword): ?User;

    /** @param array{name: string, email: string, phone: ?string, birthday: ?string} $profile */
    public function updateProfile(int $id, array $profile): void;

    public function passwordMatches(int $id, string $plainPassword): bool;

    public function changePassword(int $id, string $plainPassword): void;

    public function changeRole(int $id, Role $role): void;

    public function setActive(int $id, bool $isActive): void;
}
