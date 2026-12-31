<?php

namespace App\Application\User;

use App\Domain\User\AccountNotifier;
use App\Domain\User\RecoveryCodes;
use App\Domain\User\UserRepository;

final readonly class SendRecoveryCode
{
    public function __construct(
        private UserRepository $users,
        private RecoveryCodes $codes,
        private AccountNotifier $notifier,
    ) {}

    /** Says nothing when there is no such account, so nobody can find out who has one. */
    public function handle(string $email): void
    {
        $user = $this->users->findByEmail($email);

        if ($user?->isActive) {
            $this->notifier->recoveryCode($user, $this->codes->issue($user->email));
        }
    }
}
