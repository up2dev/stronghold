<?php

namespace App\Data\Repositories\Auth;

use Rivet\Data\Repositories\Auth\UserRepository as BaseUserRepository;

class UserRepository extends BaseUserRepository
{
    protected $filters = [
        'id' => 'id',
        'login' => 'login',
        'email' => 'email',
        'name' => 'name',
        'surname' => 'surname',
        'is_active' => 'is_active',
        'roles' => 'relation.roles',
    ];
}
