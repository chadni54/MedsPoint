<?php

namespace Tests\Feature\Documentation;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Keeps docs/API.md and docs/modules/*.md in step with the registered API routes.
 */
class ApiDocumentationTest extends TestCase
{
    public function test_every_api_route_is_documented(): void
    {
        $missing = array_diff($this->registeredEndpoints(), $this->documentedEndpoints());

        $this->assertSame([], array_values($missing), 'Add these endpoints to docs/ (see .claude/skills/api-docs/SKILL.md).');
    }

    public function test_every_documented_endpoint_exists(): void
    {
        $stale = array_diff($this->documentedEndpoints(), $this->registeredEndpoints());

        $this->assertSame([], array_values($stale), 'Remove or rename these endpoints in docs/.');
    }

    /**
     * @return list<string>
     */
    private function registeredEndpoints(): array
    {
        $endpoints = [];

        foreach (Route::getRoutes() as $route) {
            if ($route->uri() !== 'api' && ! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $endpoints[] = "{$method} /{$route->uri()}";
            }
        }

        return $endpoints;
    }

    /**
     * @return list<string>
     */
    private function documentedEndpoints(): array
    {
        $files = [base_path('../docs/API.md'), ...File::glob(base_path('../docs/modules/*.md'))];
        $endpoints = [];

        foreach ($files as $file) {
            preg_match_all('/^### ([A-Z]+ \/\S*)\s*$/m', File::get($file), $matches);
            array_push($endpoints, ...$matches[1]);
        }

        return $endpoints;
    }
}
