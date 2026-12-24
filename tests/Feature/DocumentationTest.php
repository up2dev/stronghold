<?php

namespace Tests\Feature;

use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;
use Tests\TestCase;

class DocumentationTest extends TestCase
{
    public function test_the_documentation_describes_the_fields_and_the_access_of_the_routes(): void
    {
        $paths = app(Generator::class)(Scramble::getGeneratorConfig(Scramble::DEFAULT_API))['paths'];
        $fields = fn (string $path, string $method) => array_keys(
            $paths[$path][$method]['requestBody']['content']['application/json']['schema']['properties']
        );

        $this->assertSame('/auth/login', $paths['/auth/login']['post']['summary']);
        $this->assertSame(['login', 'password'], $fields('/auth/login', 'post'));
        $this->assertSame([], $paths['/auth/login']['post']['security']);

        $this->assertSame(['email', 'name', 'surname', 'is_active', 'roles'], $fields('/user', 'post'));
        $this->assertArrayNotHasKey('security', $paths['/user']['post']);

        $this->assertSame(
            ['page', 'limit', 'filters', 'sort', 'with'], array_column($paths['/user']['get']['parameters'], 'name')
        );
    }
}
