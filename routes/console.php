<?php

use App\Models\AuditLog;
use App\Models\ContextRun;
use App\Models\User;
use App\Services\ProjectMergeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('contextdock:merge-projects {user : User ID} {target : Project ID to keep} {sources* : Duplicate project IDs} {--name= : Rename the kept project}', function () {
    $user = User::findOrFail((int) $this->argument('user'));
    $moved = app(ProjectMergeService::class)->merge($user, (int) $this->argument('target'), array_map('intval', $this->argument('sources')), $this->option('name'));
    $this->info('Merged into project '.$this->argument('target').': '.json_encode($moved));
})->purpose('Merge duplicate projects into one');

Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::call(function () {
    $contextDays = (int) config('contextdock.context_retention_days', 30);
    ContextRun::where('created_at', '<', now()->subDays($contextDays))->delete();

    $auditDays = (int) config('contextdock.audit_retention_days', 90);
    AuditLog::where('created_at', '<', now()->subDays($auditDays))->delete();
})->daily()->name('contextdock:prune-retention');
