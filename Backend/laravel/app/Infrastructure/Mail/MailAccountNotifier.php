<?php

namespace App\Infrastructure\Mail;

use App\Domain\User\AccountNotifier;
use App\Domain\User\User;
use Illuminate\Support\Facades\Mail;

final class MailAccountNotifier implements AccountNotifier
{
    public function recoveryCode(User $user, string $code): void
    {
        $send = fn () => rescue(fn () => Mail::to($user->email)->queue(new RecoveryCodeMail($user->name, $code)));

        // Sent after the answer: the time it takes would tell which emails have an account.
        config('store.defer_mail') ? defer($send) : $send();
    }
}
