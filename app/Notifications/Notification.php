<?php

namespace App\Notifications;

use App\Data\Models\Auth\User;
use Illuminate\Notifications\Notification as BaseNotification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Shown in the menu of the front and pushed to the devices of the user. The
 * texts are in lang/{locale}/notification.php.
 */
abstract class Notification extends BaseNotification
{
    /**
     * Key of the title and the message.
     */
    abstract public function databaseType(): string;

    /**
     * Values to insert in the texts.
     */
    public function toArray(): array
    {
        return [];
    }

    public function via(): array
    {
        // In this order: the push contains the number of unread notifications.
        return ['database', WebPushChannel::class];
    }

    public function toWebPush(User $user): WebPushMessage
    {
        return (new WebPushMessage)
            ->title(trans("notification.{$this->databaseType()}.title", $this->toArray()))
            ->body(trans("notification.{$this->databaseType()}.message", $this->toArray()))
            ->data(['unread' => $user->unreadNotifications()->count()]);
    }
}
