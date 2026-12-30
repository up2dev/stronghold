<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Rivet\Http\Controllers\BaseController;

/**
 * The devices on which the current user receives their notifications.
 */
class PushSubscriptionController extends BaseController
{
    /**
     * The public key the browser needs to subscribe, null when the push is not configured.
     */
    public function key(): JsonResponse
    {
        return $this->respond(['public_key' => config('webpush.vapid.public_key')]);
    }

    /**
     * Register the device of the request, and the language of its notifications.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->forceFill(['locale' => app()->getLocale()])->save();
        $user->updatePushSubscription(
            $request->input('endpoint'), $request->input('keys.p256dh'), $request->input('keys.auth')
        );

        return $this->respond([]);
    }
}
