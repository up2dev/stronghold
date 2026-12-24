<?php

namespace Tests\Feature;

use App\Data\Models\Auth\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Rivet\Data\Models\Auth\Role;
use Rivet\Mail\BaseMail;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_an_administrator_manages_the_users(): void
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/user', [
            'email' => 'Jane@Example.test', 'name' => 'Doe', 'surname' => 'Jane', 'roles' => [['uid' => 'ADMIN']],
        ])->assertCreated()->assertJsonPath('data.login', 'jane@example.test')->json('data.id');

        $this->putJson("/api/user/{$id}", ['email' => 'jane.doe@example.test', 'is_active' => false, 'roles' => []])
            ->assertOk()
            ->assertJsonPath('data.login', 'jane.doe@example.test')
            ->assertJsonPath('data.name', 'Doe')
            ->assertJsonPath('data.is_active', false);

        $this->assertSame(0, User::find($id)->roles()->count());

        $this->getJson('/api/user?filters=surname:eq(Jane)')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/user/{$id}")->assertOk();
        $this->getJson("/api/user/{$id}")->assertNotFound();
    }

    public function test_a_role_can_be_given_by_id(): void
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/user', [
            'email' => 'jane@example.test', 'roles' => [['id' => Role::firstWhere('uid', 'ADMIN')->id]],
        ])->assertCreated()->json('data.id');

        $this->assertSame(['ADMIN'], User::find($id)->roles->pluck('uid')->all());
    }

    public function test_an_email_is_used_once(): void
    {
        $this->actingAsAdmin();

        $this->postJson('/api/user', ['email' => 'admin@example.test'])
            ->assertStatus(400)
            ->assertJsonPath('data.fields.email.0', 'Cette valeur du champ email est déjà utilisée.');
    }

    public function test_a_user_logs_in_with_their_email(): void
    {
        $user = $this->createUser();
        $this->assertNull($user->fresh()->logged_at);

        $token = $this->postJson('/api/auth/login', ['login' => 'User@example.test', 'password' => 'Passw0rd!'])
            ->assertOk()->json('data.token');

        $this->assertNotNull($user->fresh()->logged_at);
        $this->withToken($token)->getJson('/api/auth?with=roles.permissions')
            ->assertOk()->assertJsonMissingPath('data.password');
    }

    public function test_a_user_edits_their_profile_without_their_rights(): void
    {
        $user = $this->createUser();

        $this->actingAs($user, 'sanctum')->putJson('/api/auth', [
            'email' => 'new@example.test', 'name' => 'Doe', 'is_active' => false,
            'password' => 'stolen', 'roles' => [['uid' => 'ADMIN']],
        ])->assertOk()->assertJsonPath('data.login', 'new@example.test');

        $this->assertTrue($user->fresh()->is_active);
        $this->assertSame(0, $user->roles()->count());
    }

    public function test_an_administrator_sends_a_password_link(): void
    {
        $this->actingAsAdmin();
        $user = $this->createUser();

        $this->putJson("/api/user/{$user->id}/pwd/renew")->assertOk();
        $this->putJson('/api/user/999/pwd/renew')->assertNotFound();

        Mail::assertSent(BaseMail::class, fn (BaseMail $mail) => $mail->hasTo('user@example.test')
            && $mail->viewData['subject'] === 'Mot de passe oublié');
    }

    public function test_an_administrator_resets_the_second_factor_of_another_user(): void
    {
        $admin = $this->actingAsAdmin();
        $user = $this->createUser();
        $user->twoFactorMethods()->create(['method' => 'email', 'confirmed_at' => now()]);

        $this->deleteJson("/api/user/{$admin->id}/2fa")->assertForbidden();
        $this->deleteJson('/api/user/999/2fa')->assertNotFound();
        $this->deleteJson("/api/user/{$user->id}/2fa")->assertOk();

        $this->assertFalse($user->hasTwoFactorMethod());
    }

    public function test_listing_the_users_costs_a_fixed_number_of_queries(): void
    {
        $this->actingAsAdmin();
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->getJson('/api/user?limit=0')->assertOk();

            return count(DB::getQueryLog());
        };

        $before = $count();
        array_map(fn (int $i) => $this->createUser("user{$i}@example.test"), range(1, 5));

        $this->assertSame($before, $count());
    }

    public function test_the_messages_and_emails_follow_the_language_of_the_front(): void
    {
        $this->createUser();
        $forgot = fn (string $locale) => $this->withHeader('Accept-Language', $locale)
            ->postJson('/api/auth/pwd/forgot', ['login' => 'user@example.test'])->json('data');

        $this->assertSame('The password renewal email was sent.', $forgot('en-US,en;q=0.9'));
        $this->assertSame("L'email de réinitialisation du mot de passe a été envoyé.", $forgot('fr-FR'));
        $this->assertSame("L'email de réinitialisation du mot de passe a été envoyé.", $forgot('de'));

        $this->assertSame(
            ['Password forgotten.', 'Mot de passe oublié', 'Mot de passe oublié'],
            Mail::sent(BaseMail::class)->map(fn (BaseMail $mail) => $mail->viewData['subject'])->all()
        );
    }
}
