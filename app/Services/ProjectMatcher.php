<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// Lets AI clients find an existing project by name, repo folder or working directory instead of creating duplicates.
class ProjectMatcher
{
    public static function key(string $value): string
    {
        $value = str_replace('\\', '/', trim($value));
        $value = rtrim($value, '/');
        if (str_contains($value, '/')) {
            $value = Str::afterLast($value, '/');
        }

        return Str::slug(Str::ascii($value));
    }

    public static function normalizePath(string $path): string
    {
        return mb_strtolower(rtrim(str_replace('\\', '/', trim($path)), '/'));
    }

    /** @return Collection<int, Project> Best matches first. */
    public function search(User $user, ?string $query = null): Collection
    {
        return $this->rank($user, $query)->pluck('project');
    }

    /** @return Collection<int, array{project: Project, match: string}> Best matches first, with the reason of each match. */
    public function rank(User $user, ?string $query = null): Collection
    {
        $projects = Project::where('user_id', $user->id)->withCount('memories')->orderByDesc('updated_at')->get();
        if ($query === null || trim($query) === '') {
            return $projects->map(fn (Project $project) => ['project' => $project, 'match' => 'all']);
        }

        $path = self::normalizePath($query);
        $key = self::key($query);
        $needle = mb_strtolower(trim($query));

        return $projects
            ->map(function (Project $project) use ($path, $key, $needle) {
                $paths = array_map(self::normalizePath(...), $project->settings['paths'] ?? []);
                [$score, $match] = match (true) {
                    in_array($path, $paths, true) => [100, 'path'],
                    collect($paths)->contains(fn ($p) => str_starts_with($path.'/', $p.'/')) => [90, 'path'],
                    $key !== '' && self::key($project->name) === $key => [80, 'name'],
                    $key !== '' && collect($paths)->contains(fn ($p) => self::key($p) === $key) => [70, 'folder'],
                    str_contains(mb_strtolower($project->name), $needle) => [50, 'partial'],
                    $key !== '' && str_contains(self::key($project->name), $key) => [40, 'partial'],
                    $needle !== '' && str_contains(mb_strtolower((string) $project->description), $needle) => [20, 'description'],
                    default => [0, null],
                };

                return ['project' => $project, 'match' => $match, 'score' => $score];
            })
            ->filter(fn ($row) => $row['score'] > 0)
            ->sortByDesc(fn ($row) => $row['score'] * 1_000_000 + $row['project']->memories_count)
            ->map(fn ($row) => ['project' => $row['project'], 'match' => $row['match']])
            ->values();
    }

    public function find(User $user, string $name, ?string $path = null): ?Project
    {
        if ($path) {
            $byPath = $this->search($user, $path)->first(
                fn (Project $p) => in_array(self::normalizePath($path), array_map(self::normalizePath(...), $p->settings['paths'] ?? []), true)
            );
            if ($byPath) {
                return $byPath;
            }
        }

        return $this->search($user, $name)->first(fn (Project $p) => self::key($p->name) === self::key($name));
    }

    public function rememberPath(Project $project, ?string $path): void
    {
        if (! $path) {
            return;
        }
        $settings = $project->settings ?? [];
        $paths = $settings['paths'] ?? [];
        if (! in_array(self::normalizePath($path), array_map(self::normalizePath(...), $paths), true)) {
            $settings['paths'] = array_slice([...$paths, trim($path)], -10);
            $project->settings = $settings;
            $project->save();
        }
    }
}
