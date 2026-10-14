<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\ProjectMatcher;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_projects')]
#[Description('Call this FIRST in every task. Lists your ContextDock projects with their project_id. Pass the current working directory, repository folder or project name as query to get the best match first; reuse that project_id instead of creating a new project.')]
#[IsReadOnly]
class ListProjects extends ContextTool
{
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(500)->description('Working directory path, repository folder or project name. Omit to list all projects.'),
        ];
    }

    protected function execute(User $user, Request $request): array
    {
        $input = $request->validate(['query' => ['nullable', 'string', 'max:500']]);
        $projects = app(ProjectMatcher::class)->rank($user, $input['query'] ?? null)->take(50);

        return [
            'projects' => $projects->map(fn (array $row) => [
                'id' => ($project = $row['project'])->id,
                'match' => $row['match'],
                'workspace_id' => $project->workspace_id,
                'name' => $project->name,
                'description' => $project->description,
                'paths' => $project->settings['paths'] ?? [],
                'memories_count' => $project->memories_count,
                'updated_at' => $project->updated_at?->toIso8601String(),
            ])->all(),
            'hint' => $projects->isEmpty()
                ? 'No matching project. Call create_project with name and path.'
                : 'Use the first project_id unless the user names a different project.',
        ];
    }
}
