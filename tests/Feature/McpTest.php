<?php

namespace Tests\Feature;

use App\Models\Memory;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\ContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Mockery\MockInterface;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    public function test_context_falls_back_to_recent_project_memories_when_embeddings_are_unavailable(): void
    {
        $user = $this->authenticate();
        $project = $this->project($user);
        Memory::create([
            'user_id' => $user->id, 'workspace_id' => $project->workspace_id, 'project_id' => $project->id,
            'scope' => 'project', 'type' => 'fact', 'title' => 'Project fact', 'content' => 'Useful context',
            'content_hash' => hash('sha256', 'Useful context'),
        ]);
        $this->mock(\App\Contracts\EmbeddingProvider::class, function (MockInterface $mock): void {
            $mock->shouldReceive('embedQuery')->once()->andThrow(new \RuntimeException('offline'));
        });

        $this->callTool('get_project_context', ['project_id' => $project->id, 'query' => 'project'])
            ->assertOk()->assertJsonPath('result.isError', false)
            ->assertJsonPath('result.structuredContent.relevant_memories.0.title', 'Project fact');
    }

    private function authenticate(array $abilities = ['context:read']): User
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('mcp-test', $abilities)->plainTextToken);

        return $user;
    }

    private function project(User $user): Project
    {
        $workspace = Workspace::create(['user_id' => $user->id, 'name' => 'Test workspace']);

        return Project::create(['user_id' => $user->id, 'workspace_id' => $workspace->id, 'name' => 'Test project']);
    }

    private function rpc(string $method, array $params = []): TestResponse
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], [
            'Accept' => 'application/json, text/event-stream',
            'MCP-Protocol-Version' => '2025-11-25',
        ]);
    }

    private function callTool(string $name, array $arguments): TestResponse
    {
        return $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments]);
    }

    public function test_http_requires_authentication(): void
    {
        $this->rpc('tools/list')->assertUnauthorized();
    }

    public function test_local_mode_accepts_no_token_or_an_old_token_and_uses_existing_account(): void
    {
        config(['contextdock.local_mode' => true]);
        $user = User::factory()->create();
        $project = $this->project($user);
        $this->callTool('list_projects', [])->assertOk()
            ->assertJsonPath('result.structuredContent.projects.0.id', $project->id);
        $this->withToken('expired-token');
        $this->callTool('list_projects', [])->assertOk()
            ->assertJsonPath('result.structuredContent.projects.0.id', $project->id);
    }

    public function test_local_mode_rejects_browser_origins_for_mcp_and_api(): void
    {
        config(['contextdock.local_mode' => true]);
        $this->withHeader('Origin', 'https://untrusted.example');
        $this->rpc('tools/list')->assertForbidden();
        $this->postJson('/api/memory/search', [])->assertForbidden();
    }

    public function test_http_initialization_and_discovery_expose_the_tools(): void
    {
        $this->authenticate();
        $this->rpc('initialize', [
            'protocolVersion' => '2025-11-25',
            'capabilities' => (object) [],
            'clientInfo' => ['name' => 'test-client', 'version' => '1.0'],
        ])->assertOk()->assertJsonPath('result.serverInfo.name', 'ContextDock');

        $response = $this->rpc('tools/list')->assertOk();
        $this->assertEqualsCanonicalizing([
            'search_memory', 'store_memory', 'get_project_context', 'search_documents',
            'get_project_decisions', 'get_pinned_memories', 'get_recent_context',
            'create_project', 'create_conversation', 'store_message', 'list_projects',
        ], array_column($response->json('result.tools'), 'name'));
    }

    public function test_read_only_token_cannot_store_memory(): void
    {
        $user = $this->authenticate();
        $project = $this->project($user);
        $this->callTool('store_memory', [
            'project_id' => $project->id, 'type' => 'note', 'title' => 'Test', 'content' => 'Must not be persisted.',
        ])->assertOk()->assertJsonPath('result.isError', true)
            ->assertJsonPath('result.content.0.text', 'Permission denied.');
        $this->assertDatabaseCount('memories', 0);
    }

    public function test_tool_call_returns_authorized_decisions_without_embedding(): void
    {
        $user = $this->authenticate();
        $project = $this->project($user);
        Memory::create([
            'user_id' => $user->id, 'workspace_id' => $project->workspace_id, 'project_id' => $project->id,
            'scope' => 'project', 'type' => 'decision', 'title' => 'Local embeddings', 'content' => 'Use Ollama.',
            'content_hash' => hash('sha256', 'Use Ollama.'),
        ]);

        $response = $this->callTool('get_project_decisions', ['project_id' => $project->id])
            ->assertOk()->assertJsonPath('result.isError', false)
            ->assertJsonPath('result.structuredContent.decisions.0.title', 'Local embeddings');
        $this->assertArrayNotHasKey('embedding', $response->json('result.structuredContent.decisions.0'));
    }

    public function test_write_token_stores_a_memory_for_its_authenticated_owner(): void
    {
        Queue::fake();
        $user = $this->authenticate(['context:read', 'context:write']);
        $other = User::factory()->create();
        $project = $this->project($user);

        $this->callTool('store_memory', [
            'scope' => 'project', 'project_id' => $project->id, 'user_id' => $other->id,
            'type' => 'fact', 'title' => 'Embedding model', 'content' => 'qwen3-embedding:0.6b via Ollama',
        ])->assertOk()->assertJsonPath('result.isError', false)
            ->assertJsonPath('result.structuredContent.memory.user_id', $user->id);
        $this->assertDatabaseHas('memories', [
            'user_id' => $user->id, 'project_id' => $project->id,
            'title' => 'Embedding model', 'embedding_status' => 'pending',
        ]);
    }

    public function test_tool_cannot_read_another_users_project(): void
    {
        $other = User::factory()->create();
        $project = $this->project($other);
        Memory::create([
            'user_id' => $other->id, 'workspace_id' => $project->workspace_id, 'project_id' => $project->id,
            'scope' => 'project', 'type' => 'decision', 'title' => 'Private decision', 'content' => 'Other-user secret.',
            'content_hash' => hash('sha256', 'Other-user secret.'),
        ]);
        $this->authenticate();

        $response = $this->callTool('get_project_decisions', ['project_id' => $project->id, 'user_id' => $other->id])
            ->assertOk()->assertJsonPath('result.isError', true);
        $this->assertStringNotContainsString('Other-user secret', $response->getContent());
        $this->assertStringNotContainsString('Private decision', $response->getContent());
    }

    public function test_context_tool_returns_pack_without_inspector_debug(): void
    {
        $user = $this->authenticate();
        $project = $this->project($user);
        $this->mock(ContextBuilder::class, function (MockInterface $mock): void {
            $mock->shouldReceive('build')->once()->andReturn([
                'pack' => ['project' => ['name' => 'Project'], 'relevant_memories' => []],
                'debug' => ['excluded' => 'INTERNAL_DEBUG_SENTINEL'], 'run_id' => 99,
            ]);
        });

        $response = $this->callTool('get_project_context', ['project_id' => $project->id, 'query' => 'What matters?'])
            ->assertOk()->assertJsonPath('result.isError', false)
            ->assertJsonPath('result.structuredContent.project.name', 'Project');
        $this->assertStringNotContainsString('INTERNAL_DEBUG_SENTINEL', $response->getContent());
    }

    public function test_untrusted_browser_origin_is_rejected(): void
    {
        $this->authenticate();
        $this->withHeader('Origin', 'https://untrusted.example');
        $this->rpc('tools/list')->assertForbidden();
    }

    public function test_invalid_arguments_are_reported_without_internal_exception_details(): void
    {
        $this->authenticate();
        $this->callTool('get_pinned_memories', ['project_id' => -1])->assertOk()
            ->assertJsonPath('result.isError', true)
            ->assertJsonPath('result.content.0.text', 'Invalid arguments: project_id.');
    }

    public function test_tools_create_project_and_conversation_and_store_message(): void
    {
        $user = $this->authenticate(['context:read', 'context:write']);

        $projectRes = $this->callTool('create_project', [
            'name' => 'Qwen Managed Project',
            'description' => 'Created via MCP by Qwen assistant',
        ])->assertOk()->assertJsonPath('result.isError', false);

        $projectId = $projectRes->json('result.structuredContent.project.id');
        $this->assertDatabaseHas('projects', [
            'id' => $projectId,
            'user_id' => $user->id,
            'name' => 'Qwen Managed Project',
        ]);

        $convRes = $this->callTool('create_conversation', [
            'project_id' => $projectId,
            'title' => 'Architecture Discussion with Qwen',
            'source' => 'qwen',
        ])->assertOk()->assertJsonPath('result.isError', false);

        $convId = $convRes->json('result.structuredContent.conversation.id');
        $this->assertDatabaseHas('conversations', [
            'id' => $convId,
            'project_id' => $projectId,
            'source' => 'qwen',
        ]);

        $msgRes = $this->callTool('store_message', [
            'conversation_id' => $convId,
            'role' => 'user',
            'content' => 'Please set up the repository architecture.',
        ])->assertOk()->assertJsonPath('result.isError', false);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $convId,
            'role' => 'user',
            'content' => 'Please set up the repository architecture.',
        ]);

        $this->callTool('store_message', [
            'conversation_id' => $convId,
            'role' => 'assistant',
            'content' => 'Repository architecture established successfully.',
        ])->assertOk()->assertJsonPath('result.isError', false);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $convId,
            'role' => 'assistant',
            'content' => 'Repository architecture established successfully.',
        ]);
    }

    public function test_create_project_reuses_existing_project_by_name_or_path(): void
    {
        $user = $this->authenticate(['context:read', 'context:write']);
        $path = 'C:\Users\dev\code\Blood-Shop';

        $first = $this->callTool('create_project', ['name' => 'BloodShop', 'path' => $path])->assertOk();
        $this->assertTrue($first->json('result.structuredContent.created'));
        $id = $first->json('result.structuredContent.project.id');

        $this->callTool('create_project', ['name' => 'bloodshop'])->assertOk()
            ->assertJsonPath('result.structuredContent.created', false)
            ->assertJsonPath('result.structuredContent.project.id', $id);
        $this->callTool('create_project', ['name' => 'Other name', 'path' => 'c:/users/dev/code/blood-shop/'])->assertOk()
            ->assertJsonPath('result.structuredContent.project.id', $id);
        $this->assertDatabaseCount('projects', 1);

        $this->callTool('list_projects', ['query' => 'C:/Users/dev/code/Blood-Shop'])->assertOk()
            ->assertJsonPath('result.structuredContent.projects.0.id', $id);
        $this->callTool('list_projects', ['query' => 'nothing-like-this'])->assertOk()
            ->assertJsonCount(0, 'result.structuredContent.projects');
    }

    public function test_list_projects_only_returns_own_projects(): void
    {
        $this->project(User::factory()->create());
        $user = $this->authenticate();
        $mine = $this->project($user);

        $response = $this->callTool('list_projects', [])->assertOk();
        $this->assertSame([$mine->id], array_column($response->json('result.structuredContent.projects'), 'id'));
    }
}
