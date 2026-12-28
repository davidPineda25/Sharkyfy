<?php

namespace App\Application\User;

use App\Domain\Shared\RuleViolation;
use App\Domain\User\AccessTokens;
use App\Domain\User\UserRepository;

final readonly class RegisterUser
{
    public function __construct(private UserRepository $users, private AccessTokens $tokens) {}

    /** @return string access token */
    public function handle(string $name, string $email, string $password): string
    {
        if ($this->users->emailExists($email)) {
            throw new RuleViolation('An account with this email already exists.');
        }

        return $this->tokens->issue($this->users->register($name, $email, $password)->id);
    }
}
