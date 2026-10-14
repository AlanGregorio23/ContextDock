<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Models\Workspace;
use App\Services\ProjectMatcher;
use App\Services\WorkspaceService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('create_project')]
#[Description('Get or create a project. Call list_projects first. If a project with the same name or path already exists it is returned (created=false) instead of creating a duplicate. Pass the working directory as path so future sessions find it. Requires context:write.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
class CreateProject extends ContextTool
{
    protected string $ability = 'context:write';

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->max(100)->required()->description('Short project name, usually the repository folder name.'),
            'path' => $schema->string()->max(500)->description('Absolute working directory of the project.'),
            'description' => $schema->string()->max(4000)->description('One or two sentences on what the project is.'),
            'workspace_id' => $schema->integer()->min(1)->description('Optional workspace ID; defaults to your first workspace.'),
        ];
    }

    protected function execute(User $user, Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'path' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:4000'],
            'workspace_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $matcher = app(ProjectMatcher::class);
        $project = $matcher->find($user, $validated['name'], $validated['path'] ?? null);
        $created = $project === null;

        if ($created) {
            $workspaceId = $validated['workspace_id'] ?? null;
            if (! $workspaceId) {
                $workspaceId = Workspace::where('user_id', $user->id)->orderBy('id')->value('id')
                    ?? app(WorkspaceService::class)->createWorkspace($user, ['name' => 'Default Workspace'])->id;
            }

            $project = app(WorkspaceService::class)->createProject($user, [
                'workspace_id' => (int) $workspaceId,
                'name' => (string) $validated['name'],
                'description' => $validated['description'] ?? null,
            ]);
        }

        $matcher->rememberPath($project, $validated['path'] ?? null);

        return [
            'created' => $created,
            'project' => [
                'id' => $project->id,
                'workspace_id' => $project->workspace_id,
                'name' => $project->name,
                'description' => $project->description,
                'paths' => $project->settings['paths'] ?? [],
            ],
        ];
    }
}
