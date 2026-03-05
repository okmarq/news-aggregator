<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_endpoints_are_rate_limited(): void
    {
        // Keep the test fast: tighten limits.
        config()->set('news.rate_limits.auth_per_minute', 2);

        // These will fail validation (422) but should still count toward the limiter.
        $this->postJson('/api/auth/login', [])->assertStatus(422);
        $this->postJson('/api/auth/login', [])->assertStatus(422);

        // Third request should be throttled.
        $this->postJson('/api/auth/login', [])->assertStatus(429);
    }

    public function test_read_endpoints_are_rate_limited(): void
    {
        config()->set('news.rate_limits.read_per_minute', 3);

        $this->getJson('/api/articles')->assertOk();
        $this->getJson('/api/articles')->assertOk();
        $this->getJson('/api/articles')->assertOk();

        $this->getJson('/api/articles')->assertStatus(429);
    }
}
