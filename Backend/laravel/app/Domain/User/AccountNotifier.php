<?php

namespace App\Domain\User;

interface AccountNotifier
{
    public function recoveryCode(User $user, string $code): void;
}
