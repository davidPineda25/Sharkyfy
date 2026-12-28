<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Mail\TicketAnsweredMail;
use App\Infrastructure\Persistence\Eloquent\Models\OrderModel;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

class SupportTest extends StoreTestCase
{
    private const QUESTION = [
        'name' => 'Ana', 'email' => 'ana@example.com', 'topic' => 'shipping',
        'subject' => 'Where is it?', 'message' => 'My order has not arrived yet.',
    ];

    private function orderOf(UserModel $user): OrderModel
    {
        $order = OrderModel::create([
            'number' => 'SHK-1', 'user_id' => $user->id, 'status' => 'shipped', 'subtotal_cents' => 1, 'shipping_cents' => 0,
            'total_cents' => 1, 'shipping_address' => ['city' => 'Cali', 'line1' => 'Secret street 1'], 'placed_at' => now(),
        ]);
        $product = $this->product('Lamp');
        $order->items()->create([
            'product_id' => $product->id, 'product_variant_id' => $this->variantOf($product)->id,
            'product_name' => 'Lamp', 'sku' => 'L', 'unit_price_cents' => 1, 'quantity' => 1,
        ]);

        return $order;
    }

    public function test_a_guest_writes_and_receives_the_answer_by_mail(): void
    {
        Mail::fake();
        $number = $this->postJson('/api/v1/support/tickets', self::QUESTION)->assertCreated()->json('data.number');

        $this->actAs(Role::Editor);
        $this->postJson("/api/v1/admin/support/tickets/{$number}/messages", ['message' => 'It arrives tomorrow.'])
            ->assertOk()->assertJsonPath('data.status', 'answered')->assertJsonCount(2, 'data.messages');

        Mail::assertQueued(TicketAnsweredMail::class, fn ($mail) => $mail->hasTo('ana@example.com')
            && str_contains($mail->render(), 'It arrives tomorrow.'));
    }

    public function test_a_conversation_is_private_and_reopens_with_each_message(): void
    {
        Mail::fake();
        $owner = $this->actAs(Role::Customer);
        $number = $this->postJson('/api/v1/support/tickets', self::QUESTION)->json('data.number');
        $this->getJson("/api/v1/support/tickets/{$number}")->assertJsonPath('data.email', $owner->email);

        $this->actAs(Role::Customer);
        $this->getJson("/api/v1/support/tickets/{$number}")->assertNotFound();
        $this->postJson("/api/v1/support/tickets/{$number}/messages", ['message' => 'Hi'])->assertNotFound();

        $staff = $this->actAs(Role::Editor);
        $this->postJson("/api/v1/admin/support/tickets/{$number}/messages", ['message' => 'Done'])->assertOk();

        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/support/tickets/{$number}/messages", ['message' => 'Thanks'])->assertOk()
            ->assertJsonPath('data.status', 'open')->assertJsonPath('data.messages.1.author', 'Sharkyfy support');

        Sanctum::actingAs($staff);
        $this->postJson("/api/v1/admin/support/tickets/{$number}/close")->assertJsonPath('data.status', 'closed');
        Sanctum::actingAs($owner);
        $this->postJson("/api/v1/support/tickets/{$number}/messages", ['message' => 'One more'])->assertUnprocessable();
    }

    public function test_an_order_number_only_works_with_its_own_email(): void
    {
        $user = UserModel::factory()->create(['email' => 'ana@example.com']);
        $this->orderOf($user);

        $this->postJson('/api/v1/support/tickets', ['order_number' => 'shk-1'] + self::QUESTION)->assertCreated();
        $this->postJson('/api/v1/support/tickets', ['order_number' => 'SHK-1', 'email' => 'other@example.com'] + self::QUESTION)
            ->assertUnprocessable();
    }

    public function test_tracking_needs_the_email_and_hides_the_address(): void
    {
        $this->orderOf(UserModel::factory()->create(['email' => 'ana@example.com']));

        $this->postJson('/api/v1/orders/track', ['number' => 'SHK-1', 'email' => 'x@example.com'])->assertNotFound();
        $response = $this->postJson('/api/v1/orders/track', ['number' => 'shk-1', 'email' => 'Ana@example.com'])
            ->assertOk()->assertJsonPath('data.status', 'shipped')->assertJsonPath('data.city', 'Cali');
        $this->assertStringNotContainsString('Secret street', $response->content());
    }

    public function test_a_wishlist_merges_what_a_guest_saved(): void
    {
        $this->product('Lamp');
        $this->product('Chair');
        $this->actAs(Role::Customer);

        $this->postJson('/api/v1/wishlist', ['slugs' => ['lamp']])->assertOk();
        $this->assertEqualsCanonicalizing(['lamp', 'chair'], $this->postJson('/api/v1/wishlist', [
            'slugs' => ['chair', 'lamp', 'unknown'],
        ])->json('data'));
        $this->deleteJson('/api/v1/wishlist/lamp')->assertNoContent();
        $this->assertSame(['chair'], $this->getJson('/api/v1/wishlist')->json('data'));
    }

    public function test_the_newsletter_keeps_one_row_per_email(): void
    {
        $this->postJson('/api/v1/newsletter', ['email' => 'Ana@example.com'])->assertCreated();
        $this->postJson('/api/v1/newsletter', ['email' => 'ana@example.com'])->assertCreated();
        $this->postJson('/api/v1/newsletter', ['email' => 'nope'])->assertUnprocessable();

        $this->assertSame(1, DB::table('newsletter_subscribers')->count());
    }

    public function test_each_form_has_its_own_limit(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->postJson('/api/v1/orders/track', ['number' => 'SHK-0', 'email' => 'a@b.co'])->assertNotFound();
        }

        $this->postJson('/api/v1/newsletter', ['email' => 'a@b.co'])->assertSuccessful();
    }
}
