<?php

namespace App\Infrastructure\Auth;

use App\Domain\User\RecoveryCodes;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DatabaseRecoveryCodes implements RecoveryCodes
{
    private const MAX_ATTEMPTS = 5;

    public function issue(string $email): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->table()->updateOrInsert(['email' => $email], [
            'token' => $this->hash($code), 'attempts' => 0, 'created_at' => now(),
        ]);

        return $code;
    }

    public function redeem(string $email, string $code): bool
    {
        // The attempt is counted before looking, so guesses sent at the same time cannot pass the limit.
        $counted = $this->table()->where('email', $email)
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->where('created_at', '>', now()->subMinutes(config('store.recovery_code_minutes')))
            ->increment('attempts');

        return $counted && $this->table()->where('email', $email)->where('token', $this->hash($code))->delete();
    }

    /** Six digits are quick to guess from a plain hash, so it also needs the key of the application. */
    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, config('app.key'));
    }

    private function table(): Builder
    {
        return DB::table('password_reset_tokens');
    }
}
