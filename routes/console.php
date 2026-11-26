<?php

use App\Models\AuditLog;
use App\Models\ContextRun;
use App\Models\User;
use App\Services\ProjectMergeService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('contextdock:token {email : Account email} {--name=Desktop : Token label}', function () {
    $email = (string) $this->argument('email');
    $user = User::firstOrCreate(['email' => $email], ['name' => $email, 'password' => bcrypt(Str::random(64))]);
    $this->line($user->createToken((string) $this->option('name'), ['context:read', 'context:write'])->plainTextToken);
    $this->warn('Copy this token into your client configuration. It will not be shown again.');
})->purpose('Create a local account if necessary and issue an MCP token');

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
