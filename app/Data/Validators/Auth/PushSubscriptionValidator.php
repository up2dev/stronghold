<?php

namespace App\Data\Validators\Auth;

use Rivet\Data\Validators\Validator;

class PushSubscriptionValidator extends Validator
{
    // The API sends requests to this address: only those of the browser vendors are accepted.
    private const string PUSH_SERVICES = '#^https://([\w-]+\.)*(fcm\.googleapis\.com|push\.apple\.com|push\.services\.mozilla\.com|notify\.windows\.com)/#';

    protected $rules = [
        'endpoint' => ['required', 'string', 'max:1024', 'regex:'.self::PUSH_SERVICES],
        'keys' => ['required', 'array'],
        'keys.p256dh' => ['required', 'string', 'max:255'],
        'keys.auth' => ['required', 'string', 'max:255'],
    ];
}
