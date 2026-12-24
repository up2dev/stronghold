<?php

namespace App\Docs;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Support\Str;

/**
 * Names each route by its address. The comment of its method becomes the description.
 */
class OperationTitle implements OperationTransformer
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        // The comments of Rivet start with the method and the address.
        $comment = preg_replace(['/\s+/', '#^[A-Z]+ /\S+( - )?#'], [' ', ''], (string) $operation->summary);

        $operation
            ->summary(Str::after($routeInfo->route->uri(), 'api'))
            ->description(trim(ucfirst($comment)."\n\n".$operation->description));
    }
}
