<?php

use Illuminate\Support\Facades\Schedule;
use Rivet\Data\Models\Token;
use Rivet\Services\SendmailService;

// Expired links and tokens are already refused: this only removes them.
Schedule::command('model:prune', ['--model' => [Token::class]])->daily();
Schedule::command('sanctum:prune-expired')->daily();

// The emails created with a `Sendmail`, without `sent_at`.
Schedule::call(fn () => (new SendmailService)->send())->everyMinute()->name('sendmails')->withoutOverlapping();
