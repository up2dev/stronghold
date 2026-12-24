<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Rivet\Data\Models\Auth\Role;
use Rivet\Support\ApiRoutes;
use Tests\TestCase;

class AccessTest extends TestCase
{
    /**
     * Fails when a route is added without the authentication of Rivet.
     */
    public function test_every_route_asks_for_a_login(): void
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (str_starts_with($route->uri, 'api/') && ! str_starts_with($route->uri, 'api/auth')) {
                $this->assertContains('rivet.auth:sanctum', $route->gatherMiddleware(), $route->uri);
            }
        }
    }

    public function test_every_route_has_a_permission(): void
    {
        foreach (ApiRoutes::all() as $route) {
            if (! str_starts_with($route['uri'], 'api/auth')) {
                $this->assertNotEmpty($route['permissions'], implode('|', $route['methods'])." {$route['uri']}");
            }
        }
    }

    public function test_a_user_without_role_only_reaches_their_profile(): void
    {
        $this->actingAs($this->createUser(), 'sanctum');

        $this->getJson('/api/auth')->assertOk();

        foreach (['user', 'role', 'permission', 'route', 'storage/file', 'storage/media'] as $uri) {
            $this->getJson("/api/{$uri}")->assertForbidden();
        }
    }

    public function test_an_administrator_reaches_every_list(): void
    {
        $this->actingAsAdmin();

        foreach (['user', 'role', 'permission', 'route', 'storage/file', 'storage/media'] as $uri) {
            $this->getJson("/api/{$uri}")->assertOk();
        }
    }

    public function test_an_administrator_keeps_the_second_factor(): void
    {
        $permissions = Role::firstWhere('uid', 'ADMIN')->permissions()->pluck('uid');

        $this->assertContains('DUMMY_ADMINISTRATION', $permissions);
        $this->assertNotContains('RIVET_BYPASS_2FA', $permissions);
    }

    public function test_the_health_check_answers(): void
    {
        $this->getJson('/health')->assertOk();
    }

    public function test_an_unknown_url_answers_json(): void
    {
        $this->get('/unknown')->assertNotFound()->assertJsonStructure(['message']);
    }
}
