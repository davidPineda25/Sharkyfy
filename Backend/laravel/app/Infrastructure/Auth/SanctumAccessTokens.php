<?php

namespace App\Infrastructure\Auth;

use App\Domain\User\AccessTokens;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;

final class SanctumAccessTokens implements AccessTokens
{
    public function issue(int $userId): string
    {
        return UserModel::findOrFail($userId)
            ->createToken('storefront', expiresAt: now()->addDays(config('store.session_days')))
            ->plainTextToken;
    }

    public function revokeAll(int $userId): void
    {
        UserModel::findOrFail($userId)->tokens()->delete();
    }
}
