<?php

namespace App\Livewire;

use App\Models\{AuditLog, ContextRun, Conversation, Document, Memory, Message, Project, Workspace};
use App\Services\{BackupService, ContextBuilder, ConversationService, DocumentService, MemoryService, WorkspaceService};
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Dock extends Component
{
    use WithFileUploads, WithPagination;

    public const SECTIONS = [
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

    public const TYPES = [
        'preference',
        'fact',
        'decision',
        'instruction',
        'task',
        'summary',
        'note',
        'architecture',
        'entity',
        'temporary',
    ];

    #[Locked]
    public string $section = 'dashboard';
    public string $search = '';
    public string $logCategory = 'all';
    public ?int $expandedLogId = null;

    public string $projectId = '';
    public string $workspaceId = '';
    public string $conversationId = '';

    // Form inputs
    public string $workspaceName = '';
    public string $projectName = '';
    public string $projectDescription = '';
    public string $conversationTitle = '';
    public string $messageRole = 'user';
    public string $messageContent = '';
    public array $memory = [
        'scope' => 'project',
        'type' => 'note',
        'title' => '',
        'content' => '',
        'summary' => '',
        'importance' => 0.5,
        'confidence' => 1,
        'is_pinned' => false,
        'expires_at' => '',
    ];

    #[Locked]
    public ?int $editingMemoryId = null;
    public $upload;
    public string $query = '';
    public int $resultLimit = 12;
    public int $budgetTokens = 2400;

    #[Locked]
    public array $contextResult = [];
    public string $tokenName = '';
    public bool $tokenWrite = false;

    #[Locked]
    public string $newToken = '';
    public string $notice = '';
    public string $statusMessage = '';

    // Modal states
    public bool $showWorkspaceModal = false;
    public bool $showProjectModal = false;
    public bool $showMemoryModal = false;
    public bool $showDocumentModal = false;
    public bool $showConversationModal = false;

    public function mount(string $section = 'dashboard'): void
    {
        abort_unless(in_array($section, self::SECTIONS, true), 404);
        $this->section = $section;
        $this->projectId = (string) (Project::where('user_id', auth()->id())->orderBy('name')->value('id') ?? '');
        $this->workspaceId = (string) (Workspace::where('user_id', auth()->id())->orderBy('name')->value('id') ?? '');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedLogCategory(): void
    {
        $this->resetPage();
    }

    public function updatedProjectId(): void
    {
        $this->conversationId = (string) (Conversation::where('user_id', auth()->id())
            ->when($this->projectId !== '', fn ($q) => $q->where('project_id', $this->projectId))
            ->latest('id')
            ->value('id') ?? '');
        $this->contextResult = [];
        $this->resetPage();
    }

    public function openModal(string $type): void
    {
        $this->resetErrorBag();
        $this->showWorkspaceModal = ($type === 'workspace');
        $this->showProjectModal = ($type === 'project');
        $this->showMemoryModal = ($type === 'memory');
        $this->showDocumentModal = ($type === 'document');
        $this->showConversationModal = ($type === 'conversation');
    }

    public function closeModal(): void
    {
        $this->showWorkspaceModal = false;
        $this->showProjectModal = false;
        $this->showMemoryModal = false;
        $this->showDocumentModal = false;
        $this->showConversationModal = false;
        if ($this->editingMemoryId) {
            $this->cancelEdit();
        }
        $this->resetErrorBag();
    }

    public function toggleLogJson(int $id): void
    {
        $this->expandedLogId = ($this->expandedLogId === $id) ? null : $id;
    }

    private function perform(callable $action, string $message): void
    {
        $this->resetErrorBag();
        $this->notice = '';
        try {
            $action();
            $this->notice = $message;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('operation', 'Operazione non completata. Controlla i dati e riprova; se il problema continua consulta i log del server.');
        }
    }

    public function createWorkspace(): void
    {
        $this->perform(function () {
            $workspace = app(WorkspaceService::class)->createWorkspace(auth()->user(), ['name' => $this->workspaceName]);
            $this->workspaceId = (string) $workspace->id;
            $this->workspaceName = '';
            $this->closeModal();
        }, 'Workspace creato con successo.');
    }

    public function createProject(): void
    {
        $this->perform(function () {
            $project = app(WorkspaceService::class)->createProject(auth()->user(), [
                'workspace_id' => $this->workspaceId,
                'name' => $this->projectName,
                'description' => $this->projectDescription,
            ]);
            $this->projectId = (string) $project->id;
            $this->projectName = $this->projectDescription = '';
            $this->closeModal();
        }, 'Progetto creato. Puoi aggiungere memorie e documenti.');
    }

    public function saveMemory(): void
    {
        $this->perform(function () {
            $data = $this->memory + ['source_type' => 'manual'];
            $data['workspace_id'] = $this->memory['scope'] === 'workspace' ? ($this->workspaceId ?: null) : null;
            $data['project_id'] = in_array($this->memory['scope'], ['project', 'session'], true) ? ($this->projectId ?: null) : null;
            $data['conversation_id'] = $this->memory['scope'] === 'session' ? ($this->conversationId ?: null) : null;
            $data['expires_at'] = $data['expires_at'] ?: null;
            $service = app(MemoryService::class);
            if ($this->editingMemoryId) {
                $service->update(auth()->user(), $this->editingMemoryId, $data);
            } else {
                $service->store(auth()->user(), $data);
            }
            $this->cancelEdit();
            $this->closeModal();
        }, 'Memoria salvata. Indicizzazione locale in coda.');
    }

    public function editMemory(int $id): void
    {
        $row = Memory::where('user_id', auth()->id())->findOrFail($id);
        $this->editingMemoryId = $row->id;
        foreach (array_keys($this->memory) as $key) {
            $this->memory[$key] = $key === 'expires_at' ? ($row->expires_at?->format('Y-m-d\TH:i') ?? '') : ($row->{$key} ?? '');
        }
        $this->projectId = (string) ($row->project_id ?? $this->projectId);
        $this->workspaceId = (string) ($row->workspace_id ?? $this->workspaceId);
        $this->conversationId = (string) ($row->conversation_id ?? '');
        $this->showMemoryModal = true;
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editingMemoryId = null;
        $this->reset('memory');
        $this->showMemoryModal = false;
    }

    public function pinMemory(int $id): void
    {
        $this->perform(function () use ($id) {
            $row = Memory::where('user_id', auth()->id())->findOrFail($id);
            app(MemoryService::class)->update(auth()->user(), $id, ['is_pinned' => ! $row->is_pinned]);
        }, 'Stato pin aggiornato.');
    }

    public function deleteMemory(int $id): void
    {
        $this->perform(fn () => app(MemoryService::class)->delete(auth()->user(), $id), 'Memoria eliminata.');
        if ($this->editingMemoryId === $id) {
            $this->cancelEdit();
        }
    }

    public function reindexMemory(int $id): void
    {
        $this->perform(fn () => app(MemoryService::class)->reindex(auth()->user(), $id), 'Reindicizzazione richiesta.');
    }

    public function createConversation(): void
    {
        $this->perform(function () {
            $row = app(ConversationService::class)->create(auth()->user(), [
                'project_id' => $this->projectId,
                'title' => $this->conversationTitle,
                'source' => 'manual',
            ]);
            $this->conversationId = (string) $row->id;
            $this->conversationTitle = '';
            $this->closeModal();
        }, 'Conversazione creata.');
    }

    public function appendMessage(): void
    {
        $this->perform(function () {
            app(ConversationService::class)->append(auth()->user(), (int) $this->conversationId, [
                'role' => $this->messageRole,
                'content' => $this->messageContent,
            ]);
            $this->messageContent = '';
        }, 'Messaggio RAW archiviato.');
    }

    public function storeDocument(): void
    {
        $this->validate(['upload' => 'required|file|max:10240']);
        $this->perform(function () {
            app(DocumentService::class)->store(auth()->user(), (int) $this->projectId, $this->upload);
            $this->reset('upload');
            $this->closeModal();
        }, 'Documento caricato. Indicizzazione in coda.');
    }

    public function deleteDocument(int $id): void
    {
        $this->perform(fn () => app(DocumentService::class)->delete(auth()->user(), $id), 'Documento eliminato.');
    }

    public function buildContext(): void
    {
        $this->contextResult = [];
        $this->perform(function () {
            $this->contextResult = app(ContextBuilder::class)->build(auth()->user(), [
                'project_id' => $this->projectId,
                'conversation_id' => $this->conversationId ?: null,
                'query' => $this->query,
                'limit' => $this->resultLimit,
                'budget_tokens' => $this->budgetTokens,
            ]);
        }, 'Context Pack generato: pronto per essere esaminato ed esportato.');
    }

    public function createToken(): void
    {
        $this->validate(['tokenName' => 'required|string|max:80']);
        $this->perform(function () {
            $abilities = $this->tokenWrite ? ['context:read', 'context:write'] : ['context:read'];
            $this->newToken = auth()->user()->createToken($this->tokenName, $abilities, now()->addDays(30))->plainTextToken;
            $this->tokenName = '';
        }, 'Token creato. Copialo e conservalo in un luogo sicuro.');
    }

    public function dismissToken(): void
    {
        $this->newToken = '';
    }

    public function revokeToken(int $id): void
    {
        $this->perform(fn () => auth()->user()->tokens()->findOrFail($id)->delete(), 'Token revocato con successo.');
        $this->newToken = '';
    }

    public function dispatchBackup(): void
    {
        $this->perform(fn () => app(BackupService::class)->dispatch(auth()->user()), 'Backup avviato in background. Controlla l’esito nel registro attività.');
    }

    public function createBackupNow(): void
    {
        $this->perform(function () {
            app(BackupService::class)->createForUser(auth()->user());
        }, 'Backup generato ed archiviato con successo.');
    }

    public function downloadBackup(string $filename)
    {
        $owner = (int) auth()->id();
        $clean = basename($filename);
        if (! preg_match('/^backup_' . $owner . '_[0-9_\-]+\.json$/', $clean)) {
            $this->notice = 'File di backup non valido.';
            return null;
        }
        $path = "{$owner}/{$clean}";
        if (! \Illuminate\Support\Facades\Storage::disk('backups')->exists($path)) {
            $this->notice = 'File di backup non trovato.';
            return null;
        }
        return \Illuminate\Support\Facades\Storage::disk('backups')->download($path, $clean, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function deleteBackup(string $filename): void
    {
        $owner = (int) auth()->id();
        $clean = basename($filename);
        if (! preg_match('/^backup_' . $owner . '_[0-9_\-]+\.json$/', $clean)) {
            $this->notice = 'File di backup non valido.';
            return;
        }
        $path = "{$owner}/{$clean}";
        $this->perform(function () use ($path) {
            if (\Illuminate\Support\Facades\Storage::disk('backups')->exists($path)) {
                \Illuminate\Support\Facades\Storage::disk('backups')->delete($path);
            }
        }, 'File di backup rimosso.');
    }

    protected function getSystemHealth(): array
    {
        $ollamaModel = config('services.ollama.model', 'qwen3-embedding:0.6b');
        $ollamaUrl = rtrim(config('services.ollama.url', 'http://ollama:11434'), '/');
        $ollamaOk = false;

        try {
            $response = Http::timeout(1)->get("{$ollamaUrl}/api/tags");
            $ollamaOk = $response->successful();
        } catch (\Throwable) {
            $ollamaOk = false;
        }

        $pgvectorOk = false;
        try {
            $driver = DB::connection()->getDriverName();
            if ($driver === 'sqlite') {
                $pgvectorOk = true;
            } else {
                $check = DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'vector'");
                $pgvectorOk = (bool) $check;
            }
        } catch (\Throwable) {
            $pgvectorOk = false;
        }

        $tokenCount = auth()->check() ? auth()->user()->tokens()->count() : 0;

        return [
            'ollama' => [
                'ok' => $ollamaOk,
                'status' => $ollamaOk ? 'connected' : 'offline',
                'title' => 'Embedding Locale',
                'model' => $ollamaModel,
                'detail' => $ollamaOk ? 'Ollama connesso' : 'Servizio non pronto',
            ],
            'pgvector' => [
                'ok' => $pgvectorOk,
                'status' => $pgvectorOk ? 'active' : 'inactive',
                'title' => 'PostgreSQL + pgvector',
                'detail' => $pgvectorOk ? 'Indici vettoriali 1024-d attivi' : 'Estensione non rilevata',
            ],
            'mcp' => [
                'ok' => true,
                'status' => 'ready',
                'title' => 'Server MCP Locale',
                'detail' => "11 tool · {$tokenCount} token configurati",
            ],
        ];
    }

    public function render()
    {
        $owner = auth()->id();
        $projects = Project::where('user_id', $owner)->orderBy('name')->limit(100)->get();
        $workspaces = Workspace::where('user_id', $owner)->orderBy('name')->limit(100)->get();
        $conversations = Conversation::where('user_id', $owner)
            ->when($this->projectId !== '', fn ($q) => $q->where('project_id', $this->projectId))
            ->withCount('messages')
            ->latest()
            ->limit(100)
            ->get();

        if ($this->conversationId === '' && $conversations->isNotEmpty()) {
            $this->conversationId = (string) $conversations->first()->id;
        }

        $rows = null;
        $messages = collect();
        $stats = [];
        $recentProjects = collect();
        $systemHealth = $this->getSystemHealth();
        $backupArchives = collect();

        if ($this->section === 'dashboard') {
            $stats = [
                'Progetti' => Project::where('user_id', $owner)->count(),
                'Memorie' => Memory::where('user_id', $owner)->count(),
                'Documenti' => Document::where('user_id', $owner)->count(),
                'Context Pack' => ContextRun::where('user_id', $owner)->count(),
            ];
            $rows = AuditLog::where('user_id', $owner)->latest('created_at')->limit(8)->get();
            $recentProjects = Project::where('user_id', $owner)->latest()->limit(5)->get();
        } elseif ($this->section === 'workspaces') {
            $rows = Workspace::where('user_id', $owner)
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->orderBy('name')
                ->paginate(12);
        } elseif ($this->section === 'projects') {
            $rows = Project::where('user_id', $owner)
                ->when($this->search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', '%'.$this->search.'%')->orWhere('description', 'like', '%'.$this->search.'%')))
                ->orderBy('name')
                ->paginate(12);
        } elseif ($this->section === 'memories') {
            $rows = Memory::where('user_id', $owner)
                ->when($this->projectId !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('project_id', $this->projectId)->orWhereNull('project_id')))
                ->when($this->search !== '', fn ($q) => $q->where(fn ($nested) => $nested->where('title', 'like', '%'.$this->search.'%')->orWhere('content', 'like', '%'.$this->search.'%')))
                ->orderByDesc('is_pinned')
                ->latest()
                ->paginate(15);
        } elseif ($this->section === 'conversations') {
            $rows = Conversation::where('user_id', $owner)
                ->when($this->projectId !== '', fn ($q) => $q->where('project_id', $this->projectId))
                ->when($this->search !== '', fn ($q) => $q->where('title', 'like', '%'.$this->search.'%'))
                ->withCount('messages')
                ->latest()
                ->paginate(15);

            if ($this->conversationId !== '') {
                $activeConv = Conversation::where('user_id', $owner)->find($this->conversationId);
                if ($activeConv) {
                    $messages = Message::where('conversation_id', $activeConv->id)
                        ->latest('id')
                        ->limit(50)
                        ->get()
                        ->reverse();
                }
            }
        } elseif ($this->section === 'documents') {
            $rows = Document::where('user_id', $owner)
                ->when($this->projectId !== '', fn ($q) => $q->where('project_id', $this->projectId))
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->latest()
                ->paginate(15);
        } elseif (in_array($this->section, ['logs', 'backups'], true)) {
            $rows = AuditLog::where('user_id', $owner)
                ->when($this->section === 'backups', fn ($q) => $q->where('action', 'like', 'backup%'))
                ->when($this->section === 'logs' && $this->logCategory !== 'all', function ($q) {
                    $cat = $this->logCategory;
                    if ($cat === 'memory') {
                        $q->where('action', 'like', 'memory%');
                    } elseif ($cat === 'document') {
                        $q->where('action', 'like', 'document%');
                    } elseif ($cat === 'project') {
                        $q->where('action', 'like', 'project%');
                    } elseif ($cat === 'workspace') {
                        $q->where('action', 'like', 'workspace%');
                    } elseif ($cat === 'mcp') {
                        $q->where(fn ($sub) => $sub->where('action', 'like', 'mcp%')->orWhere('action', 'like', 'context%'));
                    } elseif ($cat === 'backup') {
                        $q->where('action', 'like', 'backup%');
                    }
                })
                ->when($this->search !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('action', 'like', '%'.$this->search.'%')->orWhere('subject_type', 'like', '%'.$this->search.'%')->orWhere('subject_id', 'like', '%'.$this->search.'%')))
                ->latest('created_at')
                ->paginate(20);

            if ($this->section === 'backups') {
                $backupArchives = collect(\Illuminate\Support\Facades\Storage::disk('backups')->files((string) $owner))
                    ->map(function ($path) {
                        $size = \Illuminate\Support\Facades\Storage::disk('backups')->size($path);
                        $timestamp = \Illuminate\Support\Facades\Storage::disk('backups')->lastModified($path);
                        $formattedSize = $size >= 1048576
                            ? number_format($size / 1048576, 1) . ' MB'
                            : number_format($size / 1024, 1) . ' KB';

                        return [
                            'filename' => basename($path),
                            'path' => $path,
                            'size_bytes' => $size,
                            'size' => $formattedSize,
                            'size_formatted' => $formattedSize,
                            'created_at' => \Illuminate\Support\Carbon::createFromTimestamp($timestamp)->format('d/m/Y H:i:s'),
                            'timestamp' => $timestamp,
                        ];
                    })
                    ->sortByDesc('timestamp')
                    ->values();
            }
        } elseif ($this->section === 'integrations') {
            $rows = auth()->user()->tokens()->latest()->paginate(12);
        } elseif ($this->section === 'jobs') {
            $rows = Memory::where('user_id', $owner)
                ->where('embedding_status', '!=', 'ready')
                ->latest()
                ->paginate(20);
            $stats = Document::where('user_id', $owner)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all();
        }

        return view('livewire.dock', compact(
            'projects',
            'workspaces',
            'conversations',
            'rows',
            'messages',
            'stats',
            'recentProjects',
            'systemHealth',
            'backupArchives'
        ))->layout('components.layouts.app');
    }
}
