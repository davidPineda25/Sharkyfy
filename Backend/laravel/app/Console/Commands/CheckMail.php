<?php

namespace App\Console\Commands;

use App\Infrastructure\Mail\RecoveryCodeMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class CheckMail extends Command
{
    protected $signature = 'store:mail {email : Address that receives the sample}';

    protected $description = 'Send a sample email and show what the mail server answers';

    public function handle(): int
    {
        try {
            Mail::to($this->argument('email'))->send(new RecoveryCodeMail('there', '123456'));
        } catch (TransportExceptionInterface $e) {
            $this->error('The email was not sent. The mail server said:');
            $this->line($e->getMessage());

            return self::FAILURE;
        }

        $this->info(config('mail.default') === 'log'
            ? 'MAIL_MAILER is "log", so the email was only written to storage/logs/laravel.log.'
            : 'Sent. If it does not arrive in a minute, look in the spam folder.');

        return self::SUCCESS;
    }
}
