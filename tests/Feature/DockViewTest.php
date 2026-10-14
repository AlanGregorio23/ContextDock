<?php

namespace Tests\Feature;

use App\Livewire\Dock;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Document;
use App\Models\Memory;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DockViewTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(): User
    {
        return User::factory()->create([
            'name' => 'Alan Gregorio',
            'email' => 'alan.gregorio@icloud.com',
        ]);
    }

    public function test_root_redirects_to_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/dashboard');
    }

    public function test_login_page_renders_with_redesigned_ui(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('ContextDock');
        $response->assertSee('Accedi al tuo nodo locale');
        $response->assertSee('Ricordami su questo dispositivo');
        $response->assertSee('Accedi');
        $response->assertDontSee('PostgreSQL + pgvector');
        $response->assertDontSee('Ollama qwen3-embedding');
    }

    public function test_dashboard_requires_authentication(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_all_dock_sections(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $sections = [
            'dashboard',
            'workspaces',
            'projects',
            'memories',
            'conversations',
            'documents',
            'inspector',
            'integrations',
            'jobs',
            'logs',
            'backups',
            'settings',
        ];

        foreach ($sections as $section) {
            $response = $this->get("/{$section}");
            $response->assertStatus(200);
            $response->assertSee('ContextDock');
            $response->assertSee($user->name);
        }
    }

    public function test_dock_modal_state_handlers(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        Livewire::test(Dock::class, ['section' => 'workspaces'])
            ->assertSet('showWorkspaceModal', false)
            ->call('openModal', 'workspace')
            ->assertSet('showWorkspaceModal', true)
            ->assertSet('showProjectModal', false)
            ->call('closeModal')
            ->assertSet('showWorkspaceModal', false);

        Livewire::test(Dock::class, ['section' => 'projects'])
            ->call('openModal', 'project')
            ->assertSet('showProjectModal', true)
            ->call('closeModal')
            ->assertSet('showProjectModal', false);

        Livewire::test(Dock::class, ['section' => 'memories'])
            ->call('openModal', 'memory')
            ->assertSet('showMemoryModal', true)
            ->call('closeModal')
            ->assertSet('showMemoryModal', false);
    }

    public function test_logs_filtering_and_accordion_expansion(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        $log = AuditLog::create([
            'user_id' => $user->id,
            'action' => 'memory.create',
            'subject_type' => Memory::class,
            'subject_id' => 1,
            'metadata' => ['title' => 'Test Memory Note', 'importance' => 0.8],
        ]);

        Livewire::test(Dock::class, ['section' => 'logs'])
            ->assertSee('memory.create')
            ->assertSet('expandedLogId', null)
            ->call('toggleLogJson', $log->id)
            ->assertSet('expandedLogId', $log->id)
            ->assertSee('Test Memory Note')
            ->call('toggleLogJson', $log->id)
            ->assertSet('expandedLogId', null)
            ->set('logCategory', 'memory')
            ->assertSee('memory.create')
            ->set('logCategory', 'document')
            ->assertDontSee('memory.create');
    }

    public function test_token_creation_and_revocation_in_integrations(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);

        Livewire::test(Dock::class, ['section' => 'integrations'])
            ->set('tokenName', 'Claude Desktop Test')
            ->set('tokenWrite', true)
            ->call('createToken')
            ->assertSet('tokenName', '')
            ->assertNotSet('newToken', '')
            ->call('dismissToken')
            ->assertSet('newToken', '');

        $this->assertDatabaseHas('personal_access_tokens', [
            'name' => 'Claude Desktop Test',
            'tokenable_id' => $user->id,
        ]);
    }

    public function test_backups_section_renders_and_handles_backup_management(): void
    {
        \Illuminate\Support\Facades\Storage::fake('backups');
        $user = $this->createUser();
        $this->actingAs($user);

        // Initially empty state
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->assertSee('Nessun archivio di backup generato')
            ->assertSee('Genera backup adesso')
            ->assertSee('Avvia in background');

        // Create backup now
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->call('createBackupNow');

        $files = \Illuminate\Support\Facades\Storage::disk('backups')->files((string) $user->id);
        $this->assertCount(1, $files);
        $filename = basename($files[0]);

        // Verify it renders in the table
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->assertSee($filename)
            ->assertSee('Scarica JSON')
            ->assertSee('Elimina');

        // Test download route
        $downloadResponse = $this->get("/backups/download/{$filename}");
        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('content-type', 'application/json');

        // Test delete backup
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->call('deleteBackup', $filename);

        $this->assertFalse(\Illuminate\Support\Facades\Storage::disk('backups')->exists("{$user->id}/{$filename}"));
    }

    public function test_backup_download_and_deletion_reject_unauthorized_and_malformed_requests(): void
    {
        \Illuminate\Support\Facades\Storage::fake('backups');
        $user1 = $this->createUser();
        $user2 = User::factory()->create([
            'name' => 'Second User',
            'email' => 'other@example.com',
        ]);

        // Create backup for user 2
        $this->actingAs($user2);
        Livewire::test(Dock::class, ['section' => 'backups'])->call('createBackupNow');
        $user2Files = \Illuminate\Support\Facades\Storage::disk('backups')->files((string) $user2->id);
        $user2Filename = basename($user2Files[0]);

        // User 1 cannot download User 2's backup
        $this->actingAs($user1);
        $response = $this->get("/backups/download/{$user2Filename}");
        $response->assertStatus(404);

        // Path traversal attempts are rejected
        $traversal = $this->get('/backups/download/%2e%2e');
        $traversal->assertStatus(404);

        $arbitrary = $this->get('/backups/download/malicious.sh');
        $arbitrary->assertStatus(404);

        // Livewire downloadBackup rejects invalid filenames
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->call('downloadBackup', '..')
            ->assertSet('notice', 'File di backup non valido.');

        // Livewire deleteBackup rejects invalid filenames
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->call('deleteBackup', '..')
            ->assertSet('notice', 'File di backup non valido.');

        // Livewire deleteBackup rejects another user's backup
        Livewire::test(Dock::class, ['section' => 'backups'])
            ->call('deleteBackup', $user2Filename)
            ->assertSet('notice', 'File di backup non valido.');

        // User 2's backup file must still exist untouched
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('backups')->exists("{$user2->id}/{$user2Filename}"));
    }
}
