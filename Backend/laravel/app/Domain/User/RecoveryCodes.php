<?php

namespace App\Domain\User;

interface RecoveryCodes
{
    /** Creates a code of six digits. The previous one of this email stops working. */
    public function issue(string $email): string;

    /** True only once, for the last code of this email, while it is recent and was not guessed too many times. */
    public function redeem(string $email, string $code): bool;
}
