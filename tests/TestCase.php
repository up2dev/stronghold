<?php

namespace Tests;

use App\Data\Models\Auth\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Mail;
use Rivet\Data\Models\Auth\Role;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withHeader('Accept-Language', 'fr');
    }

    protected function createUser(string $email = 'user@example.test', ?string $role = null): User
    {
        $user = User::create([
            'email' => $email, 'email_verified_at' => now(), 'password' => 'Passw0rd!',
        ]);

        if ($role) {
            $user->roles()->attach(Role::firstWhere('uid', $role));
        }

        return $user;
    }

    protected function actingAsAdmin(): User
    {
        $admin = $this->createUser('admin@example.test', 'ADMIN');
        $this->actingAs($admin, 'sanctum');

        return $admin;
    }
}
