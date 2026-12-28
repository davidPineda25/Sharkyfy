<?php

namespace App\Domain\User;

interface AccessTokens
{
    public function issue(int $userId): string;

    public function revokeAll(int $userId): void;
}
