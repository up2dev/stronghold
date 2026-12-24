<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Rivet\Support\FrontendUrl;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers, and sends the emails, in the language of the `Accept-Language` header.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(FrontendUrl::resolveLocale());

        return $next($request);
    }
}
