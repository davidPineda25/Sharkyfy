<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use Illuminate\Http\UploadedFile;

/** What changes when the store runs as a public demo (APP_ENV=demo). */
class PublicDemoTest extends StoreTestCase
{
    public function test_it_is_not_loaded_with_the_password_of_the_documentation(): void
    {
        $this->app->detectEnvironment(fn () => 'demo');

        $this->artisan('store:prepare')->expectsOutputToContain('STORE_DEMO_PASSWORD')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_the_tasks_of_the_host_need_its_secret(): void
    {
        $this->withToken('')->getJson('/api/v1/host/release-unpaid')->assertUnauthorized();

        $this->withToken('')->postJson('/api/v1/host/prepare')->assertUnauthorized();

        config(['store.cron_secret' => 'the-secret']);
        $this->withToken('other')->getJson('/api/v1/host/release-unpaid')->assertUnauthorized();
        $this->withToken('the-secret')->getJson('/api/v1/host/release-unpaid')->assertOk();
    }

    public function test_photos_are_refused_where_they_would_be_lost(): void
    {
        config(['store.keeps_uploads' => false]);
        $product = $this->product('Lamp');
        $this->actAs(Role::Admin);

        $this->postJson("/api/v1/admin/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('a.jpg', 900, 900)])
            ->assertUnprocessable()->assertJsonPath('message', 'This public demo does not keep new photos.');
        $this->assertDatabaseCount('product_images', 0);
    }
}
