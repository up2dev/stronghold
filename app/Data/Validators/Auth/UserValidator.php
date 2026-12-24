<?php

namespace App\Data\Validators\Auth;

use Rivet\Data\Validators\Validator;

class UserValidator extends Validator
{
    protected $rules = [
        'email' => ['required', 'email', 'max:255', 'unique:users,email,:ID:'],
        'name' => ['nullable', 'string', 'max:255'],
        'surname' => ['nullable', 'string', 'max:255'],
        'is_active' => ['boolean'],
        'roles' => ['array'],
        'roles.*' => ['array'],
        'roles.*.id' => ['required_without:roles.*.uid', 'exists:roles,id', 'distinct'],
        'roles.*.uid' => ['required_without:roles.*.id', 'exists:roles,uid', 'distinct'],
    ];
}
