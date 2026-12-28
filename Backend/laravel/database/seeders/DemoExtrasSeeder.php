<?php

namespace Database\Seeders;

use App\Application\Promotion\SaveCoupon;
use App\Application\Support\OpenTicket;
use App\Application\Support\ReplyToTicket;
use App\Domain\Support\Ticket;
use App\Domain\Support\TicketNotifier;
use App\Infrastructure\Persistence\Eloquent\Models\CouponModel;
use App\Infrastructure\Persistence\Eloquent\Models\SupportTicketModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Database\Seeder;

/** Two coupons and a few support conversations. */
class DemoExtrasSeeder extends Seeder
{
    public function run(SaveCoupon $saveCoupon): void
    {
        if (CouponModel::doesntExist()) {
            $saveCoupon->handle(null, ['code' => 'WELCOME10', 'kind' => 'percent', 'value' => 10]);
            $saveCoupon->handle(null, [
                'code' => 'HOME50', 'kind' => 'amount', 'value' => 5_000_000, 'min_subtotal_cents' => 60_000_000,
                'once_per_customer' => false,
            ]);
        }
        if (SupportTicketModel::exists()) {
            return;
        }

        app()->instance(TicketNotifier::class, new class implements TicketNotifier
        {
            public function answered(Ticket $ticket, string $answer): void {}
        });
        $editor = UserModel::where('email', 'editor@sharkyfy.test')->value('id');

        foreach ([
            ['laura', 'shipping', 'Can I change the delivery address?', 'My order has not shipped yet and I will be at work that day. Can you send it to my office instead?',
                'Of course. Reply with the new address and we will change it before it leaves the warehouse.'],
            ['customer', 'returns', 'The suitcase is bigger than I need', 'It is great, but I would prefer the cabin size. How do I exchange it?', null],
            ['sofia', 'product', 'Does the lounge chair come assembled?', 'I live alone and want to know if I will need help with it.', null],
        ] as [$shopper, $topic, $subject, $message, $answer]) {
            $user = UserModel::where('email', "{$shopper}@sharkyfy.test")->first();
            if ($user === null) {
                continue;
            }
            $ticket = app(OpenTicket::class)->handle($user->id, [
                'name' => $user->name, 'email' => $user->email, 'topic' => $topic, 'subject' => $subject, 'message' => $message,
            ]);
            if ($answer !== null && $editor !== null) {
                app(ReplyToTicket::class)->asStaff($ticket->number, $editor, $answer);
            }
        }
    }
}
