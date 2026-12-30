<?php

namespace Tests\Feature;

use App\Data\Models\Auth\User;
use App\Notifications\TwoFactorReset;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Minishlink\WebPush\VAPID;
use NotificationChannels\WebPush\Events\NotificationSent;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    public function test_a_user_is_notified_when_an_administrator_removes_their_second_factor(): void
    {
        $user = $this->createUser();
        $this->actingAsAdmin();

        $this->deleteJson("/api/user/{$user->id}/2fa")->assertOk();

        $this->assertSame('two_factor_reset', $user->notifications()->sole()->type);
    }

    public function test_the_notifications_follow_the_language_of_the_front(): void
    {
        $user = $this->createUser();
        $user->notify(new TwoFactorReset);
        $this->actingAs($user, 'sanctum');

        $title = fn (string $locale) => $this->withHeader('Accept-Language', $locale)
            ->getJson('/api/auth/notification')->assertOk()->json('data.0.title');

        $this->assertSame('Double authentification retirée', $title('fr'));
        $this->assertSame('Two-factor authentication removed', $title('en'));
    }

    public function test_a_user_without_role_reads_and_deletes_their_notifications(): void
    {
        $user = $this->createUser();
        foreach (range(1, 3) as $ignored) {
            $user->notify(new TwoFactorReset);
        }
        $this->actingAs($user, 'sanctum');

        $this->assertNull($this->getJson('/api/auth/notification')->assertJsonCount(3, 'data')->json('data.0.read_at'));

        $this->putJson('/api/auth/notification/read')->assertOk();
        $this->assertSame(0, $user->unreadNotifications()->count());

        $this->deleteJson("/api/auth/notification/{$user->notifications()->first()->id}")->assertOk();
        $this->getJson('/api/auth/notification')->assertJsonCount(2, 'data');

        $this->deleteJson('/api/auth/notification')->assertOk();
        $this->getJson('/api/auth/notification')->assertJsonCount(0, 'data');
    }

    public function test_the_notifications_of_another_user_are_out_of_reach(): void
    {
        $owner = $this->createUser('owner@example.test');
        $owner->notify(new TwoFactorReset);
        $this->actingAsAdmin();

        $this->getJson('/api/auth/notification')->assertJsonCount(0, 'data');
        $this->deleteJson("/api/auth/notification/{$owner->notifications()->first()->id}")->assertNotFound();
        $this->putJson('/api/auth/notification/read')->assertOk();
        $this->deleteJson('/api/auth/notification')->assertOk();

        $this->assertSame(1, $owner->unreadNotifications()->count());
    }

    public function test_a_device_receives_the_notifications_in_its_language(): void
    {
        Http::fake(['*' => Http::response(status: 201)]);
        $message = null;
        Event::listen(function (NotificationSent $event) use (&$message) {
            $message = $event->message->toArray();
        });
        $user = $this->subscribe();

        $user->notify(new TwoFactorReset);

        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://fcm.googleapis.com/'));
        $this->assertSame('Two-factor authentication removed', $message['title']);
        $this->assertSame(['unread' => 1], $message['data']);
    }

    public function test_a_device_that_unsubscribed_is_forgotten(): void
    {
        Http::fake(['*' => Http::response(status: 410)]);
        $user = $this->subscribe();

        $user->notify(new TwoFactorReset);

        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_an_unreachable_push_service_keeps_the_notification(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $user = $this->subscribe();

        $user->notify(new TwoFactorReset);

        $this->assertSame(1, $user->unreadNotifications()->count());
    }

    public function test_only_a_push_service_is_accepted_as_a_device(): void
    {
        $this->actingAs($this->createUser(), 'sanctum');

        foreach (['http://fcm.googleapis.com/a', 'https://db:5432/', 'https://example.test/fcm.googleapis.com/', 'https://evilfcm.googleapis.com.test/'] as $endpoint) {
            $this->postJson('/api/auth/notification/push', [
                'endpoint' => $endpoint, 'keys' => ['p256dh' => 'key', 'auth' => 'token'],
            ])->assertBadRequest()->assertJsonStructure(['data' => ['fields' => ['endpoint']]]);
        }
    }

    /**
     * A user with one device, in English.
     */
    private function subscribe(): User
    {
        $keys = VAPID::createVapidKeys();
        config(['webpush.vapid.public_key' => $keys['publicKey'], 'webpush.vapid.private_key' => $keys['privateKey']]);

        $user = $this->createUser();
        $this->actingAs($user, 'sanctum');
        $this->withHeader('Accept-Language', 'en')->postJson('/api/auth/notification/push', [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/device',
            'keys' => ['p256dh' => $keys['publicKey'], 'auth' => 'AAAAAAAAAAAAAAAAAAAAAA'],
        ])->assertOk();

        return $user;
    }
}
