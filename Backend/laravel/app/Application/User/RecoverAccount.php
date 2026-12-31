<?php

namespace App\Application\User;

use App\Domain\Shared\RuleViolation;
use App\Domain\User\AccessTokens;
use App\Domain\User\RecoveryCodes;
use App\Domain\User\UserRepository;

final readonly class RecoverAccount
{
    public function __construct(
        private UserRepository $users,
        private RecoveryCodes $codes,
        private AccessTokens $tokens,
    ) {}

    /** Changes the password, signs out every session and returns a new token. */
    public function handle(string $email, string $code, string $password): string
    {
        $user = $this->users->findByEmail($email);

        if (! $user?->isActive || ! $this->codes->redeem($user->email, $code)) {
            throw new RuleViolation('This code is not correct or has expired. Check it, or ask for a new one.');
        }
        $this->users->changePassword($user->id, $password);
        $this->tokens->revokeAll($user->id);

        return $this->tokens->issue($user->id);
    }
}
