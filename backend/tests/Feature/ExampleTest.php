<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_root_endpoint_requires_authentication_and_returns_json(): void
    {
        $response = $this->get('/');

        $response->assertUnauthorized()->assertJson(['message' => 'Unauthenticated.']);
    }
}
