<?php

namespace Tests\Feature;

use App\Models\Memory;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\ProjectMergeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProjectMergeTest extends TestCase
{
    use RefreshDatabase;

    public function test_merge_moves_memories_removes_exact_duplicates_and_deletes_sources(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $workspace = Workspace::create(['user_id' => $user->id, 'name' => 'W']);
        $target = Project::create(['user_id' => $user->id, 'workspace_id' => $workspace->id, 'name' => 'IPEG', 'settings' => ['paths' => ['C:/a']]]);
        $source = Project::create(['user_id' => $user->id, 'workspace_id' => $workspace->id, 'name' => 'IPEG', 'settings' => ['paths' => ['C:/b']]]);
        $memory = fn (Project $p, string $title) => Memory::create([
            'user_id' => $user->id, 'workspace_id' => $workspace->id, 'project_id' => $p->id,
            'scope' => 'project', 'type' => 'fact', 'title' => $title, 'content' => 'Same content', 'content_hash' => hash('sha256', $title."\nSame content"),
        ]);
        $memory($target, 'Stack');
        $memory($source, 'Stack');
        $memory($source, 'Port');

        $result = app(ProjectMergeService::class)->merge($user, $target->id, [$source->id]);

        $this->assertSame(1, $result['duplicate_memories_removed']);
        $this->assertDatabaseMissing('projects', ['id' => $source->id]);
        $this->assertSame(2, Memory::where('project_id', $target->id)->count());
        $this->assertSame(['C:/a', 'C:/b'], $target->fresh()->settings['paths']);
    }

    public function test_merge_rejects_projects_of_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $w1 = Workspace::create(['user_id' => $owner->id, 'name' => 'W']);
        $w2 = Workspace::create(['user_id' => $other->id, 'name' => 'W']);
        $target = Project::create(['user_id' => $owner->id, 'workspace_id' => $w1->id, 'name' => 'A']);
        $foreign = Project::create(['user_id' => $other->id, 'workspace_id' => $w2->id, 'name' => 'A']);

        $this->expectException(\RuntimeException::class);
        app(ProjectMergeService::class)->merge($owner, $target->id, [$foreign->id]);
    }
}
