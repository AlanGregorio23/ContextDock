<?php

namespace App\Services;

use App\Models\ContextRun;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\Memory;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Folds duplicate projects (created by AI clients that could not find the original) into one target.
class ProjectMergeService
{
    /** @param int[] $sourceIds */
    public function merge(User $user, int $targetId, array $sourceIds, ?string $name = null): array
    {
        $target = Project::where('user_id', $user->id)->findOrFail($targetId);
        $sources = Project::where('user_id', $user->id)->whereIn('id', array_diff($sourceIds, [$targetId]))->get();
        if ($sources->count() !== count(array_unique(array_diff($sourceIds, [$targetId])))) {
            throw new RuntimeException('Some source projects do not exist or belong to another user.');
        }

        return DB::transaction(function () use ($user, $target, $sources, $name) {
            $ids = $sources->pluck('id')->all();
            if ($sources->contains(fn (Project $p) => $p->workspace_id !== $target->workspace_id)) {
                throw new RuntimeException('Projects in different workspaces cannot be merged.');
            }
            // Session memories are bound to a conversation through a composite key; moving both safely needs a manual step.
            if (Memory::whereIn('project_id', $ids)->whereNotNull('conversation_id')->exists()) {
                throw new RuntimeException('Source projects contain session memories; promote them to project scope first.');
            }

            $moved = [
                'memories' => Memory::whereIn('project_id', $ids)->update(['project_id' => $target->id]),
                'conversations' => Conversation::whereIn('project_id', $ids)->update(['project_id' => $target->id]),
                'documents' => Document::whereIn('project_id', $ids)->update(['project_id' => $target->id]),
                'context_runs' => ContextRun::whereIn('project_id', $ids)->update(['project_id' => $target->id]),
            ];

            // Exact duplicates appear when several clients saved the same fact into different copies.
            $duplicates = Memory::where('project_id', $target->id)
                ->get(['id', 'title', 'content', 'is_pinned'])
                ->groupBy(fn (Memory $m) => mb_strtolower(trim($m->title))."\0".trim($m->content))
                ->flatMap(fn ($group) => $group->sortByDesc('is_pinned')->slice(1)->pluck('id'));
            $moved['duplicate_memories_removed'] = Memory::whereIn('id', $duplicates)->delete();

            $settings = $target->settings ?? [];
            $paths = $settings['paths'] ?? [];
            foreach ($sources as $source) {
                $paths = [...$paths, ...($source->settings['paths'] ?? [])];
            }
            $settings['paths'] = array_values(array_unique($paths));
            $target->settings = $settings;
            if ($name) {
                $target->name = $name;
            }
            $target->save();

            Project::whereIn('id', $ids)->delete();
            app(AuditService::class)->record($user, 'project.merged', 'project', $target->id, ['sources' => $ids] + $moved);

            return $moved;
        });
    }
}
