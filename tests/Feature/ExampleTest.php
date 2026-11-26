<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_instructions_explain_the_project_workflow(): void
    {
        $this->getJson('/instructions')->assertOk()
            ->assertJsonPath('mcp_endpoint', '/mcp')
            ->assertJsonFragment(['service' => 'ContextDock'])
            ->assertSee('list_projects')
            ->assertSee('create_project')
            ->assertSee('store_memory');
    }
}
