<?php

namespace App\Application\User;

use App\Domain\Shared\RuleViolation;
use App\Domain\User\AccessTokens;
use App\Domain\User\UserRepository;

final readonly class ChangePassword
{
    public function __construct(private UserRepository $users, private AccessTokens $tokens) {}

    /** Signs out every other session and returns a new token for this one. */
    public function handle(int $userId, string $current, string $new): string
    {
        if (! $this->users->passwordMatches($userId, $current)) {
            throw new RuleViolation('Your current password is not correct.');
        }
        $this->users->changePassword($userId, $new);
        $this->tokens->revokeAll($userId);

        return $this->tokens->issue($userId);
    }
}
