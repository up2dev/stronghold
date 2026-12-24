<?php

namespace App\Providers;

use App\Docs\OperationTitle;
use App\Docs\RequestParameters;
use Dedoc\Scramble\Configuration\ParametersExtractors;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // GET /health answers 500 when the database is unreachable.
        Event::listen(fn (DiagnosingHealth $event) => DB::connection()->getPdo());

        // Development only: http://localhost:8000/docs/api.
        if (class_exists(Scramble::class)) {
            $this->documentApi();
        }
    }

    private function documentApi(): void
    {
        Scramble::configure()
            ->withParametersExtractors(fn (ParametersExtractors $extractors) => $extractors->append(RequestParameters::class))
            ->withOperationTransformers(OperationTitle::class);

        // One group per module: Auth, Two factor, User...
        Scramble::resolveTagsUsing(function (RouteInfo $route) {
            $path = Str::after($route->route->uri(), 'api/');

            return [str_starts_with($path, 'auth/2fa') ? 'Two factor' : Str::headline(Str::before($path, '/'))];
        });
    }
}
