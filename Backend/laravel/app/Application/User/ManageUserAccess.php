<?php

namespace App\Application\User;

use App\Domain\Shared\NotFound;
use App\Domain\Shared\RuleViolation;
use App\Domain\User\AccessTokens;
use App\Domain\User\Role;
use App\Domain\User\UserRepository;

final readonly class ManageUserAccess
{
    public function __construct(private UserRepository $users, private AccessTokens $tokens) {}

    public function handle(int $actorId, int $userId, Role $role, bool $isActive): void
    {
        // Also guarantees that at least one administrator always remains.
        if ($actorId === $userId) {
            throw new RuleViolation('You cannot change your own role or disable your own account.');
        }
        if ($this->users->find($userId) === null) {
            throw new NotFound('User not found.');
        }

        $this->users->changeRole($userId, $role);
        $this->users->setActive($userId, $isActive);

        if (! $isActive) {
            $this->tokens->revokeAll($userId);
        }
    }
}
