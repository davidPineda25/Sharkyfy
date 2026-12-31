<?php

namespace Tests\Feature;

use App\Domain\User\Role;
use App\Http\SessionCookie;
use App\Infrastructure\Persistence\Eloquent\Models\UserModel;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class UserTest extends StoreTestCase
{
    public function test_a_person_registers_logs_in_and_logs_out(): void
    {
        $this->postJson('/api/v1/auth/register', ['name' => 'Ana', 'email' => 'Ana@Mail.test', 'password' => 'secret123'])
            ->assertCreated();
        $login = $this->postJson('/api/v1/auth/login', ['email' => 'ana@mail.test', 'password' => 'secret123'])
            ->assertNoContent();
        $token = $login->getCookie(SessionCookie::NAME)->getValue();
        $sent = $login->getCookie(SessionCookie::NAME, decrypt: false);
        $this->assertTrue($sent->isHttpOnly());
        $this->assertSame('strict', $sent->getSameSite());
        $this->assertStringNotContainsString($token, $sent->getValue(), 'The cookie travels encrypted.');

        $this->withCredentials()->withCookie(SessionCookie::NAME, $token);
        $this->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.role', 'customer')->assertJsonPath('data.permissions', []);
        $this->postJson('/api/v1/auth/logout')->assertNoContent()->assertCookieExpired(SessionCookie::NAME);

        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_session_cookie_that_was_not_encrypted_by_the_store_is_ignored(): void
    {
        $token = UserModel::factory()->create()->createToken('storefront')->plainTextToken;

        $this->withCredentials()->withUnencryptedCookie(SessionCookie::NAME, $token)
            ->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_phones_and_addresses_are_encrypted_in_the_database(): void
    {
        $user = $this->actAs(Role::Customer);
        $this->putJson('/api/v1/me', ['name' => 'Ana', 'email' => $user->email, 'phone' => '300 555 0199', 'birthday' => null])
            ->assertOk()->assertJsonPath('data.phone', '300 555 0199');
        $this->postJson('/api/v1/addresses', [
            'label' => 'Home', 'recipient' => 'Ana Ruiz', 'phone' => '300 555 0199', 'line1' => 'Calle 1', 'city' => 'Cali', 'state' => 'Valle',
        ])->assertCreated();
        $this->getJson('/api/v1/addresses')->assertJsonPath('data.0.line1', 'Calle 1');

        $address = DB::table('addresses')->first();
        $this->assertStringNotContainsString('555', DB::table('users')->where('id', $user->id)->value('phone'));
        $this->assertStringNotContainsString('Calle', $address->line1);
        $this->assertSame('Ana Ruiz', Crypt::decryptString($address->recipient));
    }

    public function test_data_saved_before_the_encryption_is_encrypted_once_and_can_go_back(): void
    {
        $user = UserModel::factory()->create();
        $phone = fn () => DB::table('users')->where('id', $user->id)->value('phone');
        DB::table('users')->where('id', $user->id)->update(['phone' => '300 555 0199']);
        $migration = require database_path('migrations/2026_12_30_000012_encrypt_personal_data.php');

        $migration->up();
        $migration->up();
        $this->assertNotSame('300 555 0199', $phone());
        $this->assertSame('300 555 0199', $user->fresh()->phone);

        $migration->down();
        $this->assertSame('300 555 0199', $phone());
    }

    public function test_registration_cannot_choose_a_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Ana', 'email' => 'ana@mail.test', 'password' => 'secret123', 'role' => 'admin',
        ])->assertCreated();

        $this->assertSame(['customer'], UserModel::first()->getRoleNames()->all());
    }

    public function test_wrong_password_and_disabled_accounts_are_rejected(): void
    {
        $user = UserModel::factory()->create();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'nope'])->assertUnprocessable();

        $user->update(['is_active' => false]);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_an_admin_changes_access_but_not_their_own(): void
    {
        $admin = $this->actAs(Role::Admin);
        $other = UserModel::factory()->create();
        $other->assignRole('customer');
        $other->createToken('phone');

        $this->putJson("/api/v1/admin/users/{$other->id}/access", ['role' => 'editor', 'is_active' => false])->assertNoContent();
        $this->assertSame(['editor'], $other->fresh()->getRoleNames()->all());
        $this->assertSame(0, $other->tokens()->count(), 'Disabling an account ends its sessions.');

        $this->putJson("/api/v1/admin/users/{$admin->id}/access", ['role' => 'customer', 'is_active' => true])->assertUnprocessable();
    }

    public function test_changing_the_password_closes_other_sessions(): void
    {
        $user = $this->actAs(Role::Customer);
        $user->createToken('old phone');

        $this->putJson('/api/v1/me/password', ['current_password' => 'wrong', 'password' => 'newsecret1'])->assertUnprocessable();
        $this->putJson('/api/v1/me/password', ['current_password' => 'password', 'password' => 'newsecret1'])
            ->assertNoContent()->assertCookie(SessionCookie::NAME);
        $this->assertSame(1, $user->tokens()->count());
    }

    public function test_addresses_are_private_and_keep_one_default(): void
    {
        $data = ['label' => 'Home', 'recipient' => 'A', 'phone' => '1', 'line1' => 'B', 'city' => 'C', 'state' => 'D'];
        $this->actAs(Role::Customer);
        $foreign = $this->postJson('/api/v1/addresses', $data)->assertCreated()->json('data.id');

        $this->actAs(Role::Customer);
        $this->putJson("/api/v1/addresses/{$foreign}", $data)->assertNotFound();
        $this->deleteJson("/api/v1/addresses/{$foreign}")->assertNotFound();

        $first = $this->postJson('/api/v1/addresses', $data)->assertJsonPath('data.is_default', true)->json('data.id');
        $second = $this->postJson('/api/v1/addresses', $data + ['is_default' => true])->json('data.id');
        $this->getJson('/api/v1/addresses')->assertJsonPath('data.0.id', $second)->assertJsonPath('data.1.is_default', false);

        $this->deleteJson("/api/v1/addresses/{$second}")->assertNoContent();
        $this->getJson('/api/v1/addresses')->assertJsonPath('data.0.id', $first)->assertJsonPath('data.0.is_default', true);
    }
}
