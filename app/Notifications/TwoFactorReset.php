<?php

namespace App\Notifications;

class TwoFactorReset extends Notification
{
    public function databaseType(): string
    {
        return 'two_factor_reset';
    }
}
