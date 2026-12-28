<?php

namespace App\Application\User;

use App\Domain\Shared\RuleViolation;
use App\Domain\User\UserRepository;

final readonly class UpdateProfile
{
    public function __construct(private UserRepository $users) {}

    /** @param array{name: string, email: string, phone: ?string, birthday: ?string} $profile */
    public function handle(int $userId, array $profile): void
    {
        if ($this->users->emailExists($profile['email'], $userId)) {
            throw new RuleViolation('Another account already uses this email.');
        }
        $this->users->updateProfile($userId, $profile);
    }
}
