<?php

namespace App\Data\Models\Auth;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use NotificationChannels\WebPush\HasPushSubscriptions;
use Rivet\Data\Models\Auth\AccessToken;
use Rivet\Data\Models\Auth\User as BaseUser;

class User extends BaseUser implements HasLocalePreference
{
    use HasPushSubscriptions;

    protected $fillable = ['email', 'email_verified_at', 'password', 'is_active', 'name', 'surname'];

    protected $with = ['roles', 'latestToken'];

    protected $appends = ['logged_at'];

    protected $hidden = [
        'password', 'remember_token', 'pivot', 'deleted_at', 'email_token', 'latestToken',
    ];

    protected static function booted(): void
    {
        // The email is the login.
        static::saving(function (User $user) {
            if ($user->isDirty('email')) {
                $user->login = $user->email;
            }
        });
    }

    public function latestToken(): MorphOne
    {
        return $this->morphOne(AccessToken::class, 'tokenable')->latestOfMany();
    }

    /**
     * Language of the pushed notifications.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Date of the last login, null once logged out.
     */
    protected function loggedAt(): Attribute
    {
        return Attribute::get(fn () => $this->latestToken?->created_at);
    }
}
