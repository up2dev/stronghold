<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Rivet\Http\Controllers\BaseController;

/**
 * The notifications of the current user.
 */
class NotificationController extends BaseController
{
    private const int LIMIT = 50;

    /**
     * The latest notifications, in the language of the request.
     */
    public function list(Request $request): JsonResponse
    {
        $notifications = $request->user()->notifications()->limit(self::LIMIT)->get();

        return $this->respond($notifications->map(fn (DatabaseNotification $notification) => [
            'id' => $notification->id,
            'title' => trans("notification.{$notification->type}.title", $notification->data),
            'message' => trans("notification.{$notification->type}.message", $notification->data),
            'created_at' => $notification->created_at,
            'read_at' => $notification->read_at,
        ]));
    }

    /**
     * Mark all the notifications as read.
     */
    public function read(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->respond([]);
    }

    /**
     * Delete a notification.
     */
    public function delete(string $id, Request $request): JsonResponse
    {
        $is_deleted = $request->user()->notifications()->whereKey($id)->delete();

        return $this->respond($is_deleted ? [] : null);
    }

    /**
     * Delete all the notifications.
     */
    public function clear(Request $request): JsonResponse
    {
        $request->user()->notifications()->delete();

        return $this->respond([]);
    }
}
