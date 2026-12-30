<?php

namespace App\Http\Controllers\Auth;

use App\Data\Models\Auth\User;
use App\Notifications\TwoFactorReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Rivet\Http\Controllers\Auth\PasswordController;
use Rivet\Http\Controllers\Auth\UserController as BaseUserController;
use Rivet\Services\TwoFactorService;

class UserController extends BaseUserController
{
    /**
     * Email a password link to a user.
     */
    public function sendPasswordLink(int $uid, Request $request, PasswordController $passwords): JsonResponse
    {
        $user = User::find($uid);

        return $user
            ? $passwords->forgot($request->merge(['login' => $user->login]))
            : $this->respond(null);
    }

    /**
     * Remove the two-factor methods of a user and close their sessions, after
     * checking who is asking.
     */
    public function resetTwoFactor(int $uid, Request $request, TwoFactorService $service): JsonResponse
    {
        // Otherwise a stolen session would be enough to remove its own second factor.
        if ($request->user()->id === $uid) {
            return $this->respond(trans('user.two_factor_reset_self'), 403);
        }

        $user = User::find($uid);

        if (is_null($user)) {
            return $this->respond(null);
        }

        $service->reset($user);
        $user->notify(new TwoFactorReset);

        return $this->respond(trans('user.two_factor_reset'));
    }
}
