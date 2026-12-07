<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthApiTest extends TestCase
{
    public function test_api_health_endpoint_is_available(): void
    {
        $this->getJson('/up')->assertOk();
    }
}
