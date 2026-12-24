<?php

namespace App\Docs;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * A short title for each route, the comments of Rivet starting with its address.
 */
class OperationTitle implements OperationTransformer
{
    private const array CRUD = [
        'list' => 'List',
        'show' => 'Show',
        'add' => 'Create',
        'edit' => 'Update',
        'remove' => 'Delete',
    ];

    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $title = preg_replace(['/\s+/', '#^[A-Z]+ /\S+( - )?#'], [' ', ''], (string) $operation->summary);
        $action = $routeInfo->route->getActionMethod();

        $operation->summary(ucfirst($title) ?: self::CRUD[$action] ?? str($action)->headline()->toString());
    }
}
