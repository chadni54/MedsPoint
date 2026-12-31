<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_uses_the_api_response_format(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson(['success' => true, 'data' => ['status' => 'ok']]);
    }

    public function test_unknown_api_route_returns_json_404(): void
    {
        $this->get('/api/v1/missing')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Resource Not Found']);
    }
}
