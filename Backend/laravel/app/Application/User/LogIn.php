<?php

namespace App\Application\User;

use App\Domain\Shared\RuleViolation;
use App\Domain\User\AccessTokens;
use App\Domain\User\UserRepository;

final readonly class LogIn
{
    public function __construct(private UserRepository $users, private AccessTokens $tokens) {}

    /** @return string access token */
    public function handle(string $email, string $password): string
    {
        $user = $this->users->findByCredentials($email, $password);

        if ($user === null) {
            throw new RuleViolation('The email or password is not correct.');
        }
        if (! $user->isActive) {
            throw new RuleViolation('This account is disabled. Contact the store.');
        }

        return $this->tokens->issue($user->id);
    }
}
