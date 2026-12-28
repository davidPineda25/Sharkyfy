<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Infrastructure\Persistence\Eloquent\Models\ReviewModel;

class ReviewTest extends StoreTestCase
{
    public function test_a_second_review_replaces_the_first(): void
    {
        $this->product('Mug');
        $this->postJson('/api/v1/products/mug/reviews', ['rating' => 5, 'body' => 'Hi'])->assertUnauthorized();

        $this->actAs(Role::Customer);
        $this->postJson('/api/v1/products/mug/reviews', ['rating' => 6, 'body' => 'Hi'])->assertUnprocessable();
        $this->postJson('/api/v1/products/mug/reviews', ['rating' => 5, 'body' => 'Great'])->assertCreated();
        $this->postJson('/api/v1/products/mug/reviews', ['rating' => 3, 'body' => 'Fine'])->assertCreated();

        $this->getJson('/api/v1/products/mug/reviews')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.body', 'Fine')->assertJsonPath('data.0.is_mine', true)
            ->assertJsonPath('data.0.is_verified', false);
    }

    public function test_hidden_reviews_leave_the_page_and_the_average(): void
    {
        $product = $this->product('Mug');
        $user = $this->actAs(Role::Customer);
        $this->postJson('/api/v1/products/mug/reviews', ['rating' => 1, 'body' => 'Spam'])->assertCreated();
        $review = ReviewModel::first();

        $this->actAs(Role::Editor);
        $this->putJson("/api/v1/admin/reviews/{$review->id}/visibility", ['is_visible' => false])->assertNoContent();

        $this->getJson('/api/v1/products/mug/reviews')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/products/mug')->assertJsonPath('data.rating', null);
        $this->deleteJson("/api/v1/reviews/{$review->id}")->assertNotFound();
    }
}
