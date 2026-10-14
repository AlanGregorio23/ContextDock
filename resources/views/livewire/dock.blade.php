@php
    $categories = [
        'Panoramica' => [
            'dashboard' => ['label' => 'Dashboard', 'icon' => 'dashboard', 'badge' => null],
        ],
        'Conoscenza' => [
            'memories' => ['label' => 'Memorie', 'icon' => 'memory', 'badge' => null],
            'documents' => ['label' => 'Documenti', 'icon' => 'document', 'badge' => null],
            'conversations' => ['label' => 'Conversazioni', 'icon' => 'conversation', 'badge' => null],
        ],
        'Struttura' => [
            'projects' => ['label' => 'Progetti', 'icon' => 'project', 'badge' => null],
            'workspaces' => ['label' => 'Workspace', 'icon' => 'workspace', 'badge' => null],
        ],
        'Retrieval & MCP' => [
            'inspector' => ['label' => 'Context Inspector', 'icon' => 'inspector', 'badge' => 'CTX'],
            'integrations' => ['label' => 'Integrazioni MCP', 'icon' => 'integration', 'badge' => null],
        ],
        'Operazioni & Manutenzione' => [
            'logs' => ['label' => 'Registro attività', 'icon' => 'log', 'badge' => null],
            'jobs' => ['label' => 'Indicizzazione & Code', 'icon' => 'job', 'badge' => null],
            'backups' => ['label' => 'Backup', 'icon' => 'backup', 'badge' => null],
            'settings' => ['label' => 'Configurazione', 'icon' => 'setting', 'badge' => null],
        ],
    ];

    $descriptions = [
        'dashboard' => 'Stato del servizio, progetti e ultime operazioni.',
        'workspaces' => 'Organizza progetti e conoscenza in spazi di lavoro isolati e strutturati.',
        'projects' => 'Un perimetro preciso e un contesto vettoriale dedicato per ciascun progetto.',
        'memories' => 'Conserva decisioni, note, preferenze e fatti con scope esplicito e vettorizzazione locale.',
        'conversations' => 'Archivia sessioni e messaggi RAW importati o inviati esplicitamente a ContextDock.',
        'documents' => 'Carica documentazione, note o codice sorgente da suddividere in chunk e vettorizzare.',
        'inspector' => 'Ispeziona in tempo reale scoring, cosine distance, similarità e token prima del retrieval.',
        'integrations' => 'Collega Claude Desktop, ChatGPT, IDE o agenti AI esterni tramite Model Context Protocol.',
        'jobs' => 'Monitora lo stato dei job di indicizzazione asincrona su Redis e Ollama.',
        'logs' => 'Audit log completo e immutabile di tutte le operazioni eseguite sul tuo account.',
        'backups' => 'Genera copie di sicurezza istantanee e scarica archivi strutturati JSON.',
        'settings' => 'Dettagli architetturali e parametri operativi della tua installazione self-hosted.',
    ];

    $currentLabel = 'Dashboard';
    foreach ($categories as $catName => $items) {
        if (isset($items[$section])) {
            $currentLabel = $items[$section]['label'];
            break;
        }
    }
@endphp

<div class="dock-shell" x-data="{ menuOpen: false }">
    <a class="skip-link" href="#main-content">Vai al contenuto principale</a>

    {{-- Sidebar Navigation --}}
    <aside class="sidebar" :class="{ 'sidebar-open': menuOpen }" aria-label="Navigazione principale">
        <a href="/dashboard" class="brand" wire:navigate>
            <div class="brand-mark" aria-hidden="true">
                <x-icon name="shield" class="w-5 h-5 text-white" />
            </div>
            <div class="brand-title">
                <strong>ContextDock</strong>
                <small>Local Context Engine</small>
            </div>
        </a>

        <nav>
            @foreach($categories as $categoryName => $items)
                <div class="sidebar-category">
                    <span>{{ $categoryName }}</span>
                </div>
                @foreach($items as $key => $item)
                    <a href="/{{ $key }}" wire:navigate @class(['nav-link', 'active' => $section === $key]) @if($section === $key) aria-current="page" @endif>
                        <span class="nav-icon"><x-icon :name="$item['icon']" class="w-4 h-4" /></span>
                        <span>{{ $item['label'] }}</span>
                        @if($item['badge'])
                            <span class="nav-badge">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-telemetry">
                <span class="status-dot pulsing" aria-hidden="true"></span>
                <div>
                    <strong style="font-size: 0.8125rem; color: var(--text);">Zero Cloud AI</strong>
                    <small>Ollama · qwen3-embedding:0.6b</small>
                </div>
            </div>
        </div>
    </aside>

    {{-- Main Shell --}}
    <div class="main-shell">
        {{-- Topbar --}}
        <header class="topbar">
            <button class="mobile-menu" type="button" @click="menuOpen = !menuOpen" :aria-expanded="menuOpen" aria-label="Menu navigazione">
                <x-icon name="menu" class="w-5 h-5" />
            </button>

            <div class="breadcrumb">
                <span>ContextDock</span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 text-dim" />
                <strong>{{ $currentLabel }}</strong>
            </div>

            <div class="topbar-actions">
                <div class="account">
                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="account-name">{{ auth()->user()->name }}</span>
                    <form action="/logout" method="POST">
                        @csrf
                        <button class="text-button danger-text" type="submit" aria-label="Disconnetti account">
                            <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                            <span>Esci</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        {{-- Main Content Area --}}
        <main id="main-content" class="main-content" tabindex="-1">
            {{-- Page Header --}}
            <div class="page-heading">
                <div>
                    <div class="eyebrow">
                        <x-icon name="shield" class="w-3.5 h-3.5" />
                        <span>{{ in_array($section, ['integrations', 'jobs', 'logs', 'backups', 'settings']) ? 'Controllo locale' : 'Libreria personale' }}</span>
                    </div>
                    <h1>{{ $currentLabel }}</h1>
                    <p>{{ $descriptions[$section] }}</p>
                </div>

                <div class="page-actions">
                    @if($section === 'workspaces')
                        <button type="button" class="button primary" wire:click="openModal('workspace')">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Nuovo workspace</span>
                        </button>
                    @elseif($section === 'projects')
                        <button type="button" class="button primary" wire:click="openModal('project')">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Nuovo progetto</span>
                        </button>
                    @elseif($section === 'memories')
                        <button type="button" class="button primary" wire:click="openModal('memory')">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Nuova memoria</span>
                        </button>
                    @elseif($section === 'documents')
                        <button type="button" class="button primary" wire:click="openModal('document')">
                            <x-icon name="upload" class="w-4 h-4" />
                            <span>Carica documento</span>
                        </button>
                    @elseif($section === 'conversations')
                        <button type="button" class="button primary" wire:click="openModal('conversation')">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Nuova sessione</span>
                        </button>
                    @elseif($section === 'backups')
                        <button type="button" class="button primary" wire:click="createBackupNow" wire:loading.attr="disabled">
                            <x-icon name="download" class="w-4 h-4" />
                            <span>Genera backup adesso</span>
                        </button>
                        <button type="button" class="button secondary" wire:click="dispatchBackup" wire:loading.attr="disabled">
                            <x-icon name="backup" class="w-4 h-4" />
                            <span>Avvia in background</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Flash Notices & Errors --}}
            @if($notice)
                <div class="notice" role="status">
                    <div class="flex items-center gap-2">
                        <x-icon name="check-circle" class="w-4 h-4" />
                        <span>{{ $notice }}</span>
                    </div>
                    <button type="button" class="text-button" wire:click="$set('notice', '')" aria-label="Chiudi notifica">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="error-box" role="alert">
                    <div class="flex items-center gap-2 font-semibold">
                        <x-icon name="alert-triangle" class="w-4 h-4" />
                        <span>Controlla l'operazione</span>
                    </div>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div wire:loading.delay class="loading-status" role="status">
                <x-icon name="refresh" class="w-4 h-4 animate-spin" />
                <span>Operazione in corso…</span>
            </div>

            {{-- Global Active Project Scope Filter --}}
            @if(in_array($section, ['memories', 'conversations', 'documents', 'inspector']))
                <div class="scope-bar">
                    <div class="scope-selector">
                        <x-icon name="folder" class="w-4 h-4 text-dim" />
                        <label for="active-project">Progetto attivo:</label>
                        <select id="active-project" wire:model.live="projectId">
                            <option value="">{{ in_array($section, ['memories', 'documents', 'conversations']) ? 'Tutti i progetti' : 'Seleziona un progetto' }}</option>
                            @foreach($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            @endif

            {{-- ========================================================================= --}}
            {{-- 1. DASHBOARD --}}
            {{-- ========================================================================= --}}
            @if($section === 'dashboard')
                {{-- Local System Telemetry --}}
                <div class="telemetry-grid">
                    <div class="telemetry-card">
                        <div class="telemetry-icon-wrap {{ $systemHealth['ollama']['ok'] ? 'success' : '' }}">
                            <x-icon name="cpu" class="w-5 h-5" />
                        </div>
                        <div class="telemetry-info">
                            <span>{{ $systemHealth['ollama']['title'] }}</span>
                            <strong>{{ $systemHealth['ollama']['detail'] }}</strong>
                            <small>{{ $systemHealth['ollama']['model'] }}</small>
                        </div>
                        <span class="status-dot {{ $systemHealth['ollama']['ok'] ? 'pulsing' : 'danger' }}"></span>
                    </div>

                    <div class="telemetry-card">
                        <div class="telemetry-icon-wrap {{ $systemHealth['pgvector']['ok'] ? 'success' : '' }}">
                            <x-icon name="database" class="w-5 h-5" />
                        </div>
                        <div class="telemetry-info">
                            <span>{{ $systemHealth['pgvector']['title'] }}</span>
                            <strong>{{ $systemHealth['pgvector']['detail'] }}</strong>
                            <small>Cosine distance · pgvector 17</small>
                        </div>
                        <span class="status-dot {{ $systemHealth['pgvector']['ok'] ? 'pulsing' : 'danger' }}"></span>
                    </div>

                    <div class="telemetry-card">
                        <div class="telemetry-icon-wrap cyan">
                            <x-icon name="integration" class="w-5 h-5" />
                        </div>
                        <div class="telemetry-info">
                            <span>{{ $systemHealth['mcp']['title'] }}</span>
                            <strong>{{ $systemHealth['mcp']['detail'] }}</strong>
                            <small>Endpoint /mcp pronto</small>
                        </div>
                        <span class="status-dot pulsing"></span>
                    </div>
                </div>

                {{-- Key Stats Grid --}}
                <div class="stats-grid">
                    @foreach($stats as $label => $value)
                        <div class="stat-card">
                            <div class="stat-header">
                                <span>{{ $label }}</span>
                                @if($label === 'Progetti') <x-icon name="project" class="w-4 h-4 text-dim" />
                                @elseif($label === 'Memorie') <x-icon name="memory" class="w-4 h-4 text-dim" />
                                @elseif($label === 'Documenti') <x-icon name="document" class="w-4 h-4 text-dim" />
                                @else <x-icon name="inspector" class="w-4 h-4 text-dim" />
                                @endif
                            </div>
                            <strong>{{ number_format($value, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>

                {{-- Recent Projects and Activity --}}
                <div class="two-column">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="project" class="w-4 h-4" />
                                <span>I tuoi progetti</span>
                            </h2>
                            <a href="/projects" wire:navigate class="text-link">
                                <span>Tutti</span>
                                <x-icon name="arrow-right" class="w-3 h-3" />
                            </a>
                        </div>
                        @forelse($recentProjects as $project)
                            <a href="/memories" wire:navigate class="list-row">
                                <div class="list-row-icon">
                                    <x-icon name="folder" class="w-4 h-4" />
                                </div>
                                <div>
                                    <strong>{{ $project->name }}</strong>
                                    <small>{{ \Illuminate\Support\Str::limit($project->description ?: 'Nessuna descrizione specificata', 80) }}</small>
                                </div>
                                <x-icon name="chevron-right" class="w-4 h-4 text-dim" />
                            </a>
                        @empty
                            <div class="empty-state">
                                <div class="empty-icon-wrap">
                                    <x-icon name="folder" class="w-6 h-6" />
                                </div>
                                <h3>Nessun progetto creato</h3>
                                <p>Crea il tuo primo workspace e poi aggiungi un progetto.</p>
                                <button type="button" class="button secondary" wire:click="openModal('workspace')">
                                    <x-icon name="plus" class="w-4 h-4" />
                                    <span>Crea workspace</span>
                                </button>
                            </div>
                        @endforelse
                    </section>

                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="activity" class="w-4 h-4" />
                                <span>Attività recente</span>
                            </h2>
                            <a href="/logs" wire:navigate class="text-link">
                                <span>Tutte</span>
                                <x-icon name="arrow-right" class="w-3 h-3" />
                            </a>
                        </div>
                        @forelse($rows as $entry)
                            @php
                                $category = 'system';
                                if (str_starts_with($entry->action, 'memory')) $category = 'memory';
                                elseif (str_starts_with($entry->action, 'document')) $category = 'document';
                                elseif (str_starts_with($entry->action, 'project')) $category = 'project';
                                elseif (str_starts_with($entry->action, 'workspace')) $category = 'workspace';
                                elseif (str_starts_with($entry->action, 'mcp') || str_starts_with($entry->action, 'context')) $category = 'mcp';
                                elseif (str_starts_with($entry->action, 'backup')) $category = 'backup';
                            @endphp
                            <div class="list-row">
                                <span class="badge-category {{ $category }}">{{ $category }}</span>
                                <div>
                                    <strong>{{ $entry->action }}</strong>
                                    <small>{{ $entry->created_at->diffForHumans() }} · {{ $entry->created_at->format('d/m/Y H:i') }}</small>
                                </div>
                            </div>
                        @empty
                            <div class="empty-state">
                                <div class="empty-icon-wrap">
                                    <x-icon name="activity" class="w-6 h-6" />
                                </div>
                                <h3>Nessuna attività registrata</h3>
                                <p>Le operazioni compariranno qui quando inizi a usare ContextDock.</p>
                            </div>
                        @endforelse
                    </section>
                </div>

            {{-- ========================================================================= --}}
            {{-- 2. WORKSPACES --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'workspaces')
                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="workspace" class="w-4 h-4" />
                            <span>I tuoi workspace</span>
                        </h2>
                        <span class="badge">{{ $rows->total() }} totali</span>
                    </div>

                    <div class="panel-toolbar">
                        <div class="search-input-wrap">
                            <x-icon name="search" class="w-4 h-4 search-icon" />
                            <label class="sr-only" for="workspace-search">Cerca workspace</label>
                            <input id="workspace-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Cerca workspace per nome…">
                        </div>
                    </div>

                    @forelse($rows as $workspace)
                        <div class="list-row" wire:key="workspace-{{ $workspace->id }}">
                            <div class="list-row-icon">
                                <x-icon name="layers" class="w-4 h-4" />
                            </div>
                            <div>
                                <strong>{{ $workspace->name }}</strong>
                                <small>Creato il {{ $workspace->created_at->format('d/m/Y H:i') }} · #{{ $workspace->id }}</small>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <x-icon name="layers" class="w-6 h-6" />
                            </div>
                            <h3>{{ $search ? 'Nessun workspace trovato' : 'Uno spazio per ogni ambito' }}</h3>
                            <p>{{ $search ? 'Prova un termine di ricerca diverso.' : 'Crea ad esempio uno spazio Personale, Lavoro o Clienti.' }}</p>
                            <button type="button" class="button primary" wire:click="openModal('workspace')">
                                <x-icon name="plus" class="w-4 h-4" />
                                <span>Crea il primo workspace</span>
                            </button>
                        </div>
                    @endforelse

                    <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                </section>

            {{-- ========================================================================= --}}
            {{-- 3. PROJECTS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'projects')
                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="project" class="w-4 h-4" />
                            <span>I tuoi progetti</span>
                        </h2>
                        <span class="badge">{{ $rows->total() }} totali</span>
                    </div>

                    <div class="panel-toolbar">
                        <div class="search-input-wrap">
                            <x-icon name="search" class="w-4 h-4 search-icon" />
                            <label class="sr-only" for="project-search">Cerca progetti</label>
                            <input id="project-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Cerca progetto per nome o descrizione…">
                        </div>
                    </div>

                    @forelse($rows as $project)
                        <div class="list-row" wire:key="project-{{ $project->id }}">
                            <div class="list-row-icon">
                                <x-icon name="folder" class="w-4 h-4" />
                            </div>
                            <div>
                                <strong>{{ $project->name }}</strong>
                                <small>{{ $workspaces->firstWhere('id', $project->workspace_id)?->name ?? 'Workspace predefinito' }} · #{{ $project->id }}</small>
                                @if($project->description)
                                    <p class="muted" style="margin: 0.35rem 0 0;">{{ $project->description }}</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <x-icon name="folder" class="w-6 h-6" />
                            </div>
                            <h3>{{ $search ? 'Nessun progetto trovato' : 'Ogni progetto, il suo contesto vettoriale' }}</h3>
                            <p>{{ $search ? 'Prova un termine di ricerca diverso.' : 'Inizia creando il tuo primo progetto all’interno di un workspace.' }}</p>
                            <button type="button" class="button primary" wire:click="openModal('project')">
                                <x-icon name="plus" class="w-4 h-4" />
                                <span>Crea il primo progetto</span>
                            </button>
                        </div>
                    @endforelse

                    <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                </section>

            {{-- ========================================================================= --}}
            {{-- 4. MEMORIES --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'memories')
                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="memory" class="w-4 h-4" />
                            <span>Libreria memorie</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <span class="badge">{{ $rows->total() }} memorie</span>
                            <button type="button" class="button primary sm" wire:click="openModal('memory')">
                                <x-icon name="plus" class="w-3.5 h-3.5" />
                                <span>Aggiungi memoria</span>
                            </button>
                        </div>
                    </div>

                    <div class="panel-toolbar">
                        <div class="search-input-wrap">
                            <x-icon name="search" class="w-4 h-4 search-icon" />
                            <label class="sr-only" for="memory-search">Cerca memorie</label>
                            <input id="memory-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Cerca nel titolo o nel contenuto…">
                        </div>
                    </div>

                    @forelse($rows as $row)
                        <article class="memory-card" wire:key="memory-{{ $row->id }}">
                            <div class="card-meta">
                                <span class="badge">{{ $row->type }}</span>
                                <span class="badge">{{ $row->scope }}</span>
                                <span class="status-pill {{ $row->embedding_status === 'ready' ? 'ready' : ($row->embedding_status === 'failed' ? 'failed' : 'pending') }}">
                                    {{ $row->embedding_status }}
                                </span>
                                @if($row->is_pinned)
                                    <span class="pin-label">
                                        <x-icon name="pin" class="w-3.5 h-3.5" />
                                        <span>In evidenza</span>
                                    </span>
                                @endif
                                <span class="muted" style="margin-left: auto;">{{ $row->created_at->format('d/m/Y H:i') }}</span>
                            </div>

                            <h3>{{ $row->title }}</h3>
                            <p class="preserve-text">{{ \Illuminate\Support\Str::limit($row->content, 450) }}</p>

                            <div class="card-footer">
                                <small>Importanza {{ $row->importance }} · Affidabilità {{ $row->confidence }}</small>
                                <div class="row-actions">
                                    <button type="button" class="text-button" wire:click="pinMemory({{ $row->id }})" aria-label="{{ $row->is_pinned ? 'Rimuovi pin' : 'Fissa memoria' }}">
                                        <x-icon name="pin" class="w-3.5 h-3.5" />
                                        <span>{{ $row->is_pinned ? 'Rimuovi pin' : 'Fissa' }}</span>
                                    </button>
                                    <button type="button" class="text-button" wire:click="editMemory({{ $row->id }})">
                                        <x-icon name="edit" class="w-3.5 h-3.5" />
                                        <span>Modifica</span>
                                    </button>
                                    <button type="button" class="text-button danger-text" wire:click="deleteMemory({{ $row->id }})" wire:confirm="Eliminare definitivamente questa memoria?">
                                        <x-icon name="trash" class="w-3.5 h-3.5" />
                                        <span>Elimina</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <x-icon name="memory" class="w-6 h-6" />
                            </div>
                            <h3>{{ $search ? 'Nessun risultato' : 'Conserva la prima memoria' }}</h3>
                            <p>{{ $search ? 'Prova un termine diverso o cambia il progetto attivo.' : 'Archivia una decisione architetturale, una preferenza o un fatto rilevante.' }}</p>
                            <button type="button" class="button primary" wire:click="openModal('memory')">
                                <x-icon name="plus" class="w-4 h-4" />
                                <span>Crea nuova memoria</span>
                            </button>
                        </div>
                    @endforelse

                    <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                </section>

            {{-- ========================================================================= --}}
            {{-- 5. CONVERSATIONS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'conversations')
                <div class="content-with-form">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="conversation" class="w-4 h-4" />
                                <span>Archivio Messaggi RAW</span>
                            </h2>
                            <button type="button" class="button primary sm" wire:click="openModal('conversation')">
                                <x-icon name="plus" class="w-3.5 h-3.5" />
                                <span>Nuova sessione</span>
                            </button>
                        </div>

                        <div class="panel-toolbar">
                            <label for="active-conversation" style="font-size: 0.8125rem; font-weight: 600; color: var(--text-muted);">Sessione:</label>
                            <select id="active-conversation" wire:model.live="conversationId" style="margin-bottom: 0;">
                                @forelse($conversations as $conversation)
                                    <option value="{{ $conversation->id }}">{{ $conversation->title }} ({{ $conversation->messages_count }} msg · {{ $conversation->source }})</option>
                                @empty
                                    <option value="">Nessuna conversazione trovata</option>
                                @endforelse
                            </select>
                        </div>

                        <div class="message-list">
                            @forelse($messages as $message)
                                <article class="raw-message" wire:key="message-{{ $message->id }}">
                                    <div class="card-meta">
                                        <span class="badge">{{ $message->role }}</span>
                                        <span class="muted">{{ $message->created_at->format('d/m/Y H:i:s') }}</span>
                                    </div>
                                    <p class="preserve-text">{{ $message->content }}</p>
                                </article>
                            @empty
                                <div class="empty-state">
                                    <div class="empty-icon-wrap">
                                        <x-icon name="conversation" class="w-6 h-6" />
                                    </div>
                                    <h3>{{ $conversationId ? 'Nessun messaggio in questa sessione' : 'Seleziona o crea una conversazione' }}</h3>
                                    <p>I messaggi delle app AI esterne vengono archiviati quando inviati tramite MCP o inseriti manualmente.</p>
                                </div>
                            @endforelse
                        </div>
                    </section>

                    @if($conversationId)
                        <form wire:submit="appendMessage" class="panel form-panel">
                            <div class="panel-heading">
                                <h2>
                                    <x-icon name="plus" class="w-4 h-4" />
                                    <span>Aggiungi messaggio RAW</span>
                                </h2>
                            </div>
                            <label for="message-role">Ruolo originale</label>
                            <select id="message-role" wire:model="messageRole">
                                <option value="user">Utente</option>
                                <option value="assistant">Assistente</option>
                                <option value="system">Sistema</option>
                            </select>

                            <label for="message-content">Contenuto originale</label>
                            <textarea id="message-content" wire:model="messageContent" rows="8" required placeholder="Inserisci il testo integrale del messaggio…"></textarea>

                            <button class="button primary" wire:loading.attr="disabled">
                                <x-icon name="upload" class="w-4 h-4" />
                                <span>Archivia messaggio</span>
                            </button>
                            <small class="muted">Aggiunta all’archivio senza alterazione del testo originale.</small>
                        </form>
                    @endif
                </div>

            {{-- ========================================================================= --}}
            {{-- 6. DOCUMENTS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'documents')
                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="document" class="w-4 h-4" />
                            <span>Documenti indicizzati</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <span class="badge">{{ $rows->total() }} file</span>
                            <button type="button" class="button primary sm" wire:click="openModal('document')">
                                <x-icon name="upload" class="w-3.5 h-3.5" />
                                <span>Carica documento</span>
                            </button>
                        </div>
                    </div>

                    <div class="panel-toolbar">
                        <div class="search-input-wrap">
                            <x-icon name="search" class="w-4 h-4 search-icon" />
                            <label class="sr-only" for="document-search">Cerca documento</label>
                            <input id="document-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Cerca documento per nome…">
                        </div>
                    </div>

                    @forelse($rows as $row)
                        <div class="list-row" wire:key="document-{{ $row->id }}">
                            <div class="list-row-icon">
                                <x-icon name="file-text" class="w-4 h-4" />
                            </div>
                            <div>
                                <strong>{{ $row->name }}</strong>
                                <small>
                                    Caricato il {{ $row->created_at->format('d/m/Y H:i') }} ·
                                    <span class="status-pill {{ $row->status === 'ready' ? 'ready' : ($row->status === 'failed' ? 'failed' : 'pending') }}">
                                        {{ $row->status }}
                                    </span>
                                </small>
                                @if($row->status === 'failed')
                                    <small class="danger-text">Indicizzazione fallita. Verifica i log del server per dettagli.</small>
                                @endif
                            </div>
                            <button class="text-button danger-text" type="button" wire:click="deleteDocument({{ $row->id }})" wire:confirm="Eliminare il documento e tutti i frammenti vettoriali associati?">
                                <x-icon name="trash" class="w-4 h-4" />
                                <span>Elimina</span>
                            </button>
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <x-icon name="document" class="w-6 h-6" />
                            </div>
                            <h3>{{ $search ? 'Nessun documento trovato' : 'Nessun documento nel progetto' }}</h3>
                            <p>{{ $search ? 'Prova un termine diverso o cambia progetto.' : 'Carica file di testo (.txt, .md o codice sorgente) per suddividerli in chunk e renderli ricercabili via MCP.' }}</p>
                            <button type="button" class="button primary" wire:click="openModal('document')">
                                <x-icon name="upload" class="w-4 h-4" />
                                <span>Carica il primo documento</span>
                            </button>
                        </div>
                    @endforelse

                    <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                </section>

            {{-- ========================================================================= --}}
            {{-- 7. CONTEXT INSPECTOR --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'inspector')
                <section class="panel inspector-intro">
                    <span class="badge">
                        <x-icon name="inspector" class="w-3.5 h-3.5" />
                        <span>Context Inspector</span>
                    </span>
                    <h2>Ispezione deterministica del retrieval.</h2>
                    <p>Inserisci una query e definisci i vincoli di budget. Ispeziona in tempo reale i candidati vettoriali, la cosine similarity e il Context Pack JSON pronto per le app AI esterne.</p>
                </section>

                <form wire:submit="buildContext" class="panel form-panel">
                    <label for="context-query">Query di ricerca semantica</label>
                    <textarea id="context-query" wire:model="query" rows="3" required placeholder="Es. Quali decisioni architetturali abbiamo preso riguardo al database vettoriale?"></textarea>

                    <div class="inspector-controls">
                        <div>
                            <label for="context-conversation">Sessione facoltativa</label>
                            <select id="context-conversation" wire:model="conversationId">
                                <option value="">Nessuna sessione</option>
                                @foreach($conversations as $conversation)
                                    <option value="{{ $conversation->id }}">{{ $conversation->title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="context-limit">Max candidati</label>
                            <input id="context-limit" type="number" min="1" max="50" wire:model="resultLimit" required>
                        </div>

                        <div>
                            <label for="context-budget">Budget token</label>
                            <input id="context-budget" type="number" min="256" max="32000" step="100" wire:model="budgetTokens" required>
                        </div>

                        <button class="button primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="buildContext" class="flex items-center gap-1.5">
                                <x-icon name="inspector" class="w-4 h-4" />
                                <span>Genera Context Pack</span>
                            </span>
                            <span wire:loading wire:target="buildContext" class="flex items-center gap-1.5">
                                <x-icon name="refresh" class="w-4 h-4 animate-spin" />
                                <span>Ricerca locale…</span>
                            </span>
                        </button>
                    </div>
                </form>

                @if($contextResult)
                    <div class="result-meta">
                        <span class="badge">Run #{{ $contextResult['run_id'] ?? '—' }}</span>
                        <span><strong>Modello:</strong> {{ data_get($contextResult, 'debug.embedding.model', 'qwen3-embedding:0.6b') }}</span>
                        <span><strong>Dimensioni:</strong> {{ data_get($contextResult, 'debug.embedding.dimensions', '1024') }}</span>
                        <span><strong>Token stimati:</strong> {{ data_get($contextResult, 'pack.metadata.estimated_tokens', data_get($contextResult, 'debug.estimated_tokens', '—')) }} / {{ $budgetTokens }}</span>
                    </div>

                    {{-- Candidates Table with Visual Score Bars --}}
                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="activity" class="w-4 h-4" />
                                <span>Candidati e Ranking Vettoriale</span>
                            </h2>
                            <span class="badge">{{ count(data_get($contextResult, 'debug.candidates', [])) }} candidati analizzati</span>
                        </div>

                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Fonte & Titolo</th>
                                        <th>Similarità Cosina</th>
                                        <th>Score Ponderato</th>
                                        <th>Esito Selezione</th>
                                        <th>Motivazione</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse(data_get($contextResult, 'debug.candidates', []) as $candidate)
                                        @php
                                            $similarity = isset($candidate['similarity']) ? (float) $candidate['similarity'] : 0;
                                            $score = isset($candidate['score']) ? (float) $candidate['score'] : 0;
                                            $selected = (bool) ($candidate['selected'] ?? false);
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $candidate['title'] ?? $candidate['id'] ?? '—' }}</strong>
                                                <small class="badge">{{ $candidate['kind'] ?? 'memoria' }}</small>
                                            </td>
                                            <td class="score-cell">
                                                <span class="font-mono text-xs">{{ number_format($similarity, 4) }}</span>
                                                <div class="score-bar-bg">
                                                    <div class="score-bar-fill {{ $similarity >= 0.8 ? 'high' : ($similarity >= 0.6 ? 'medium' : 'low') }}" style="width: {{ min(100, max(0, $similarity * 100)) }}%;"></div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="font-mono text-xs font-semibold">{{ number_format($score, 4) }}</span>
                                            </td>
                                            <td>
                                                <span class="badge {{ $selected ? 'success' : 'danger' }}">
                                                    {{ $selected ? 'Incluso' : 'Escluso' }}
                                                </span>
                                            </td>
                                            <td class="text-sm text-dim">
                                                {{ $candidate['reason'] ?? '—' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="muted text-center py-4">Nessun candidato trovato nello scope specificato.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Context Pack JSON Viewer with Copy --}}
                    <section class="panel pack-panel" x-data="{ copied: false }">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="terminal" class="w-4 h-4" />
                                <span>Context Pack · JSON Deterministico</span>
                            </h2>
                            <div class="button-row">
                                <button type="button" class="button secondary sm" @click="navigator.clipboard.writeText($refs.pack.value).then(() => { copied = true; setTimeout(() => copied = false, 2500) })">
                                    <x-icon name="copy" class="w-3.5 h-3.5" />
                                    <span x-text="copied ? 'Copiato negli appunti!' : 'Copia JSON'">Copia JSON</span>
                                </button>
                                <button type="button" class="button secondary sm" @click="const blob = new Blob([$refs.pack.value], { type: 'application/json' }); const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = 'context-pack.json'; link.click(); setTimeout(() => URL.revokeObjectURL(url), 1000)">
                                    <x-icon name="download" class="w-3.5 h-3.5" />
                                    <span>Esporta file</span>
                                </button>
                            </div>
                        </div>

                        <p class="inline-hint">Dato JSON strutturato pronto per essere iniettato nel system prompt o nel contesto dell’applicazione AI.</p>
                        <label class="sr-only" for="context-pack">Context Pack JSON</label>
                        <textarea id="context-pack" x-ref="pack" readonly class="code-output" rows="22">{{ json_encode($contextResult['pack'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</textarea>
                    </section>
                @else
                    <div class="empty-state">
                        <div class="empty-icon-wrap">
                            <x-icon name="inspector" class="w-6 h-6" />
                        </div>
                        <h3>Pronto per l'ispezione</h3>
                        <p>Inserisci una domanda o argomento nella query di ricerca per visualizzare lo scoring vettoriale locale e generare il Context Pack.</p>
                    </div>
                @endif

            {{-- ========================================================================= --}}
            {{-- 8. INTEGRATIONS (MCP) --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'integrations')
                <section class="panel integration-banner">
                    <div>
                        <span class="badge">
                            <x-icon name="integration" class="w-3.5 h-3.5" />
                            <span>Model Context Protocol (MCP)</span>
                        </span>
                        <h2>Una memoria sovrana per tutte le tue app AI.</h2>
                        <p>Gli strumenti MCP invocano i medesimi Service interni della dashboard. Nessun dato lascia il tuo server locale senza esplicita autorizzazione.</p>
                    </div>
                    <div class="endpoint">
                        <small>Endpoint HTTP Locale</small>
                        <code>{{ url('/mcp') }}</code>
                    </div>
                </section>

                <div class="two-column">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="terminal" class="w-4 h-4" />
                                <span>Strumenti MCP Esposti</span>
                            </h2>
                            <span class="badge">10 tool attivi</span>
                        </div>
                        <div class="tool-list">
                            @foreach([
                                'get_project_context' => 'Costruisce il Context Pack del progetto con budget token',
                                'search_memory' => 'Ricerca semantica vettoriale sulle memorie autorizzate',
                                'store_memory' => 'Salva una memoria con permesso di scrittura',
                                'get_project_decisions' => 'Recupera tutte le decisioni archiviate del progetto',
                                'get_pinned_memories' => 'Recupera le memorie fissate in evidenza',
                                'get_recent_context' => 'Recupera il contesto cronologico recente',
                                'search_documents' => 'Cerca nei frammenti dei documenti indicizzati',
                                'create_project' => 'Crea un nuovo progetto per l’utente (Qwen/Agenti)',
                                'create_conversation' => 'Inizializza una sessione di chat legata al progetto',
                                'store_message' => 'Salva un messaggio utente/assistente nella cronologia'
                            ] as $tool => $toolDesc)
                                <div>
                                    <code>{{ $tool }}</code>
                                    <small>{{ $toolDesc }}</small>
                                </div>
                            @endforeach
                        </div>
                    </section>

                    <form wire:submit="createToken" class="panel form-panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="shield" class="w-4 h-4" />
                                <span>Genera Token Sanctum</span>
                            </h2>
                        </div>
                        <p class="muted">Autorizza Claude Desktop, ChatGPT o agenti AI esterni ad accedere in modo sicuro alla tua memoria locale.</p>

                        <label for="token-name">Nome del client</label>
                        <input id="token-name" wire:model="tokenName" required maxlength="80" placeholder="Es. Claude Desktop o Cursor IDE">

                        <label class="checkbox-label">
                            <input type="checkbox" wire:model="tokenWrite">
                            <span>Consenti anche il salvataggio di nuove memorie (context:write)</span>
                        </label>
                        <small class="muted" style="display: block; margin-bottom: 1rem;">La lettura (context:read) è sempre inclusa.</small>

                        <button class="button primary" wire:loading.attr="disabled">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>Genera token</span>
                        </button>

                        @if($newToken)
                            <div class="token-reveal" x-data="{ tokenCopied: false }">
                                <label for="new-token" style="font-weight: 600; color: var(--success);">Copia subito questo Personal Access Token:</label>
                                <textarea id="new-token" rows="3" readonly autocomplete="off" spellcheck="false">{{ $newToken }}</textarea>
                                <div class="flex items-center justify-between mt-2">
                                    <small class="text-dim">Non verrà più mostrato dopo aver lasciato la pagina.</small>
                                    <div class="button-row">
                                        <button type="button" class="button secondary sm" @click="navigator.clipboard.writeText('{{ $newToken }}').then(() => { tokenCopied = true; setTimeout(() => tokenCopied = false, 2500) })">
                                            <x-icon name="copy" class="w-3 h-3" />
                                            <span x-text="tokenCopied ? 'Copiato!' : 'Copia'">Copia</span>
                                        </button>
                                        <button type="button" class="button secondary sm" wire:click="dismissToken">
                                            Nascondi
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </form>
                </div>

                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="shield" class="w-4 h-4" />
                            <span>Token configurati per il tuo account</span>
                        </h2>
                        <span class="badge">{{ $rows->total() }} token</span>
                    </div>

                    <div class="table-scroll">
                        <table>
                            <thead>
                                <tr>
                                    <th>Client</th>
                                    <th>Permessi</th>
                                    <th>Scadenza</th>
                                    <th>Ultimo utilizzo</th>
                                    <th><span class="sr-only">Azioni</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($rows as $token)
                                    <tr>
                                        <td><strong>{{ $token->name }}</strong></td>
                                        <td>
                                            @foreach($token->abilities ?? [] as $ability)
                                                <span class="badge">{{ $ability }}</span>
                                            @endforeach
                                        </td>
                                        <td class="text-sm text-dim">{{ $token->expires_at?->format('d/m/Y H:i') ?? 'Nessuna' }}</td>
                                        <td class="text-sm text-dim">{{ $token->last_used_at?->diffForHumans() ?? 'Mai utilizzato' }}</td>
                                        <td style="text-align: right;">
                                            <button type="button" class="text-button danger-text" wire:click="revokeToken({{ $token->id }})" wire:confirm="Revocare questo token? Il client perderà immediatamente l'accesso.">
                                                <x-icon name="trash" class="w-3.5 h-3.5" />
                                                <span>Revoca</span>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="muted text-center py-4">Nessun token Sanctum attivo. Creane uno per collegare un client MCP.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                </section>

            {{-- ========================================================================= --}}
            {{-- 9. JOBS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'jobs')
                <div class="two-column">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="job" class="w-4 h-4" />
                                <span>Coda Indicizzazione Memorie</span>
                            </h2>
                            <button type="button" class="button secondary sm" wire:click="$refresh">
                                <x-icon name="refresh" class="w-3.5 h-3.5" />
                                <span>Aggiorna</span>
                            </button>
                        </div>
                        <p class="inline-hint">Elenco memorie con stato di embedding in corso o non completato.</p>

                        @forelse($rows as $row)
                            <div class="list-row" wire:key="index-{{ $row->id }}">
                                <div class="list-row-icon">
                                    <x-icon name="job" class="w-4 h-4" />
                                </div>
                                <div>
                                    <strong>{{ $row->title }}</strong>
                                    <small>{{ $row->embedding_status }} · Aggiornato {{ $row->updated_at->diffForHumans() }}</small>
                                </div>
                                <button type="button" class="button secondary sm" wire:click="reindexMemory({{ $row->id }})" wire:loading.attr="disabled">
                                    <x-icon name="refresh" class="w-3 h-3" />
                                    <span>Reindicizza</span>
                                </button>
                            </div>
                        @empty
                            <div class="empty-state">
                                <div class="empty-icon-wrap">
                                    <x-icon name="check-circle" class="w-6 h-6 text-emerald-500" />
                                </div>
                                <h3>Tutte le memorie sono indicizzate</h3>
                                <p>Nessun record in sospeso nella coda del tuo account.</p>
                            </div>
                        @endforelse

                        <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                    </section>

                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="document" class="w-4 h-4" />
                                <span>Stato Documenti & Chunk</span>
                            </h2>
                        </div>
                        @forelse($stats as $status => $total)
                            <div class="list-row">
                                <span class="badge {{ $status === 'ready' ? 'success' : ($status === 'failed' ? 'danger' : 'warning') }}">{{ $status }}</span>
                                <div>
                                    <strong>{{ ucfirst($status) }}</strong>
                                </div>
                                <span class="badge">{{ $total }} file</span>
                            </div>
                        @empty
                            <div class="empty-state">
                                <div class="empty-icon-wrap">
                                    <x-icon name="document" class="w-6 h-6" />
                                </div>
                                <h3>Nessun documento presente</h3>
                                <p>Carica un file di testo per attivare i job di chunking e vettorizzazione.</p>
                            </div>
                        @endforelse
                        <p class="inline-hint" style="margin-top: 1rem;">L’elaborazione asincrona è gestita dal container worker su Redis con Ollama.</p>
                    </section>
                </div>

            {{-- ========================================================================= --}}
            {{-- 10. SUPERCHARGED AUDIT LOGS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'logs')
                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="log" class="w-4 h-4" />
                            <span>Registro Attività & Audit</span>
                        </h2>
                        <div class="flex items-center gap-2">
                            <span class="badge">{{ $rows->total() }} eventi</span>
                            <button type="button" class="button secondary sm" wire:click="$refresh">
                                <x-icon name="refresh" class="w-3.5 h-3.5" />
                                <span>Aggiorna</span>
                            </button>
                        </div>
                    </div>

                    {{-- Category Filter Pills & Search --}}
                    <div class="panel-toolbar">
                        <div class="search-input-wrap">
                            <x-icon name="search" class="w-4 h-4 search-icon" />
                            <label class="sr-only" for="log-search">Cerca nel registro</label>
                            <input id="log-search" type="search" wire:model.live.debounce.350ms="search" placeholder="Cerca per azione, entità o ID…">
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap">
                            @foreach([
                                'all' => 'Tutte',
                                'memory' => 'Memorie',
                                'document' => 'Documenti',
                                'project' => 'Progetti',
                                'workspace' => 'Workspace',
                                'mcp' => 'MCP',
                                'backup' => 'Backup',
                            ] as $catKey => $catLabel)
                                <button type="button" wire:click="$set('logCategory', '{{ $catKey }}')" class="button sm {{ $logCategory === $catKey ? 'primary' : 'secondary' }}">
                                    {{ $catLabel }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Expandable Accordion Log Rows --}}
                    @forelse($rows as $entry)
                        @php
                            $category = 'system';
                            if (str_starts_with($entry->action, 'memory')) $category = 'memory';
                            elseif (str_starts_with($entry->action, 'document')) $category = 'document';
                            elseif (str_starts_with($entry->action, 'project')) $category = 'project';
                            elseif (str_starts_with($entry->action, 'workspace')) $category = 'workspace';
                            elseif (str_starts_with($entry->action, 'mcp') || str_starts_with($entry->action, 'context')) $category = 'mcp';
                            elseif (str_starts_with($entry->action, 'backup')) $category = 'backup';
                            $hasMeta = !empty($entry->metadata);
                            $isExpanded = ($expandedLogId === $entry->id);
                        @endphp
                        <div class="log-row" wire:key="log-{{ $entry->id }}">
                            <div class="log-header" wire:click="toggleLogJson({{ $entry->id }})">
                                <span class="badge-category {{ $category }}">{{ $category }}</span>
                                <div class="log-action">
                                    <strong>{{ $entry->action }}</strong>
                                    <small>{{ class_basename($entry->subject_type ?? '') }} {{ $entry->subject_id ? '#'.$entry->subject_id : '' }}</small>
                                </div>
                                <div class="log-timestamps">
                                    <span class="time-relative">{{ $entry->created_at->diffForHumans() }}</span>
                                    <span class="time-absolute">{{ $entry->created_at->format('d/m/Y H:i:s') }}</span>
                                </div>
                                <x-icon :name="$isExpanded ? 'chevron-down' : 'chevron-right'" class="w-4 h-4 text-dim" />
                            </div>

                            @if($isExpanded)
                                <div class="log-drawer">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="muted text-xs font-medium">Metadati evento (JSON)</span>
                                        <span class="muted text-xs">ID Evento: #{{ $entry->id }}</span>
                                    </div>
                                    @if($hasMeta)
                                        <pre><code>{{ json_encode($entry->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                    @else
                                        <span class="muted text-xs">Nessun metadato addizionale registrato per questa operazione.</span>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <x-icon name="log" class="w-6 h-6" />
                            </div>
                            <h3>Nessuna operazione registrata</h3>
                            <p>{{ $search || $logCategory !== 'all' ? 'Nessun evento corrisponde ai filtri selezionati.' : 'Le operazioni eseguite sul tuo account verranno tracciate qui.' }}</p>
                        </div>
                    @endforelse

                    <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                </section>

            {{-- ========================================================================= --}}
            {{-- 11. BACKUPS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'backups')
                <section class="panel integration-banner">
                    <div>
                        <span class="badge">
                            <x-icon name="backup" class="w-3.5 h-3.5" />
                            <span>Backup deterministico</span>
                        </span>
                        <h2>Copia integrale della tua memoria sovrana.</h2>
                        <p>Il job di backup esporta tutti i tuoi workspace, progetti, memorie, conversazioni e documenti in un archivio JSON sicuro archiviato nel volume locale.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="button primary" wire:click="createBackupNow" wire:loading.attr="disabled">
                            <x-icon name="download" class="w-4 h-4" />
                            <span>Genera backup adesso</span>
                        </button>
                        <button type="button" class="button secondary" wire:click="dispatchBackup" wire:loading.attr="disabled">
                            <x-icon name="backup" class="w-4 h-4" />
                            <span>Avvia in background</span>
                        </button>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-heading">
                        <h2>
                            <x-icon name="archive" class="w-4 h-4" />
                            <span>Archivi di backup scaricabili</span>
                        </h2>
                        <button type="button" class="button secondary sm" wire:click="$refresh">
                            <x-icon name="refresh" class="w-3.5 h-3.5" />
                            <span>Aggiorna</span>
                        </button>
                    </div>

                    @if(isset($backupArchives) && $backupArchives->count() > 0)
                        <div class="table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Nome File</th>
                                        <th>Dimensione</th>
                                        <th>Data Creazione</th>
                                        <th class="nowrap" style="text-align: right;">Azioni</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($backupArchives as $archive)
                                        <tr wire:key="archive-{{ $archive['filename'] }}">
                                            <td>
                                                <code class="mono-text" style="font-size: 0.8125rem;">{{ $archive['filename'] }}</code>
                                            </td>
                                            <td class="nowrap">
                                                <span>{{ $archive['size'] }}</span>
                                            </td>
                                            <td class="nowrap">
                                                <span class="muted">{{ $archive['created_at'] }}</span>
                                            </td>
                                            <td class="nowrap" style="text-align: right;">
                                                <div class="flex items-center gap-2" style="justify-content: flex-end;">
                                                    <a href="{{ route('backups.download', ['filename' => $archive['filename']]) }}" class="button secondary sm" title="Scarica JSON">
                                                        <x-icon name="download" class="w-3.5 h-3.5" />
                                                        <span>Scarica JSON</span>
                                                    </a>
                                                    <button type="button" class="button danger sm" wire:click="deleteBackup('{{ $archive['filename'] }}')" wire:confirm="Sei sicuro di voler eliminare questo file di backup?" title="Elimina archivio">
                                                        <x-icon name="trash" class="w-3.5 h-3.5" />
                                                        <span>Elimina</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty-state">
                            <div class="empty-icon-wrap">
                                <x-icon name="backup" class="w-6 h-6" />
                            </div>
                            <h3>Nessun archivio di backup generato</h3>
                            <p>Nessun archivio di backup generato. Clicca su 'Genera backup adesso' per creare la prima copia esportabile.</p>
                        </div>
                    @endif
                </section>

                <section class="panel">
                    <details open>
                        <summary class="panel-heading" style="cursor: pointer; user-select: none; list-style: none;">
                            <h2>
                                <x-icon name="log" class="w-4 h-4" />
                                <span>Storico operazioni di backup</span>
                            </h2>
                            <div class="flex items-center gap-2">
                                <span class="badge">{{ $rows->total() }} eventi</span>
                                <x-icon name="chevron-down" class="w-4 h-4 text-dim" />
                            </div>
                        </summary>

                        <div style="margin-top: 1rem;">
                            @forelse($rows as $entry)
                                <div class="list-row" wire:key="backup-log-{{ $entry->id }}">
                                    <div class="list-row-icon">
                                        <x-icon name="backup" class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <strong>{{ $entry->action }}</strong>
                                        <small>{{ $entry->created_at->diffForHumans() }} · {{ $entry->created_at->format('d/m/Y H:i:s') }}</small>
                                    </div>
                                    <span class="badge success">Completato</span>
                                </div>
                            @empty
                                <div class="empty-state">
                                    <div class="empty-icon-wrap">
                                        <x-icon name="backup" class="w-6 h-6" />
                                    </div>
                                    <h3>Nessun backup registrato</h3>
                                    <p>Avvia il tuo primo backup manuale per archiviare la conoscenza in un file strutturato.</p>
                                </div>
                            @endforelse

                            <div class="pagination">{{ $rows->links('vendor.pagination.dock') }}</div>
                        </div>
                    </details>
                </section>

            {{-- ========================================================================= --}}
            {{-- 12. SETTINGS --}}
            {{-- ========================================================================= --}}
            @elseif($section === 'settings')
                <div class="two-column">
                    <section class="panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="setting" class="w-4 h-4" />
                                <span>Architettura dell’installazione</span>
                            </h2>
                            <span class="badge">Self-hosted</span>
                        </div>

                        <dl class="settings-list">
                            <div>
                                <dt>Core applicativo</dt>
                                <dd>Laravel 13 · PHP 8.4 (PHP-FPM)</dd>
                            </div>
                            <div>
                                <dt>Database relazionale & vettoriale</dt>
                                <dd>PostgreSQL 17 + pgvector</dd>
                            </div>
                            <div>
                                <dt>Modello embedding locale</dt>
                                <dd>qwen3-embedding:0.6b (1024-d)</dd>
                            </div>
                            <div>
                                <dt>Inference runtime</dt>
                                <dd>Ollama (zero cloud API)</dd>
                            </div>
                            <div>
                                <dt>Code e cache di memoria</dt>
                                <dd>Redis 7 Alpine</dd>
                            </div>
                            <div>
                                <dt>Interfacce esposte</dt>
                                <dd>Dashboard Livewire · REST API · MCP HTTP</dd>
                            </div>
                            <div>
                                <dt>Chiavi provider AI esterne</dt>
                                <dd>Zero (Nessuna dipendenza)</dd>
                            </div>
                        </dl>
                    </section>

                    <section class="panel form-panel">
                        <div class="panel-heading">
                            <h2>
                                <x-icon name="shield" class="w-4 h-4" />
                                <span>Sovranità e Sicurezza</span>
                            </h2>
                        </div>
                        <p class="muted">Gli indirizzi dei container, le chiavi Sanctum e i parametri vettoriali sono completamente isolati nel file <code>.env</code> locale.</p>

                        <div class="callout">
                            <strong>Privacy by Design</strong>
                            <p>Tutti i vettori e i frammenti documentali risiedono esclusivamente nel container locale PostgreSQL. Le app AI esterne possono accedere unicamente al perimetro consentito dai token Sanctum.</p>
                        </div>

                        <div class="callout">
                            <strong>Local Stdio Bridge</strong>
                            <p>Per collegare client desktop locali (come Claude Desktop), utilizza l’adattatore stdio Node.js incluso nella cartella <code>integrations/mcp-bridge</code>.</p>
                        </div>
                    </section>
                </div>
            @endif

            {{-- Footer --}}
            <footer class="page-footer">
                <span>ContextDock · Self-hosted context and memory engine</span>
                <span>I tuoi dati. Il tuo contesto sovrano.</span>
            </footer>
        </main>
    </div>

    {{-- ========================================================================= --}}
    {{-- MODALS --}}
    {{-- ========================================================================= --}}

    {{-- 1. Workspace Modal --}}
    @if($showWorkspaceModal)
        <div class="modal-backdrop" wire:keydown.escape="closeModal" wire:click.self="closeModal">
            <div class="modal-card">
                <div class="modal-header">
                    <h2>
                        <x-icon name="workspace" class="w-4 h-4 text-accent" />
                        <span>Nuovo Workspace</span>
                    </h2>
                    <button type="button" class="text-button" wire:click="closeModal" aria-label="Chiudi modal">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>
                <form wire:submit="createWorkspace">
                    <div class="modal-body">
                        <p class="muted">Raggruppa progetti e memorie condivise nel tuo account.</p>
                        <label for="modal-workspace-name">Nome workspace</label>
                        <input id="modal-workspace-name" wire:model="workspaceName" required maxlength="120" placeholder="Es. Personale, Studio o Clienti" autofocus>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="button secondary" wire:click="closeModal">Annulla</button>
                        <button type="submit" class="button primary" wire:loading.attr="disabled">Crea workspace</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 2. Project Modal --}}
    @if($showProjectModal)
        <div class="modal-backdrop" wire:keydown.escape="closeModal" wire:click.self="closeModal">
            <div class="modal-card">
                <div class="modal-header">
                    <h2>
                        <x-icon name="project" class="w-4 h-4 text-accent" />
                        <span>Nuovo Progetto</span>
                    </h2>
                    <button type="button" class="text-button" wire:click="closeModal" aria-label="Chiudi modal">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>
                <form wire:submit="createProject">
                    <div class="modal-body">
                        <label for="modal-project-workspace">Workspace di appartenenza</label>
                        <select id="modal-project-workspace" wire:model="workspaceId" required>
                            <option value="">Seleziona workspace</option>
                            @foreach($workspaces as $workspace)
                                <option value="{{ $workspace->id }}">{{ $workspace->name }}</option>
                            @endforeach
                        </select>

                        <label for="modal-project-name">Nome progetto</label>
                        <input id="modal-project-name" wire:model="projectName" required maxlength="160" placeholder="Es. ContextDock, Rose o Sistema Core">

                        <label for="modal-project-desc">Descrizione (facoltativa)</label>
                        <textarea id="modal-project-desc" wire:model="projectDescription" rows="4" placeholder="Obiettivi, stack tecnologico e note rilevanti…"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="button secondary" wire:click="closeModal">Annulla</button>
                        <button type="submit" class="button primary" wire:loading.attr="disabled">Crea progetto</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 3. Memory Modal (Create / Edit) --}}
    @if($showMemoryModal)
        <div class="modal-backdrop" wire:keydown.escape="closeModal" wire:click.self="closeModal">
            <div class="modal-card" style="max-width: 640px;">
                <div class="modal-header">
                    <h2>
                        <x-icon name="memory" class="w-4 h-4 text-accent" />
                        <span>{{ $editingMemoryId ? 'Modifica Memoria' : 'Nuova Memoria' }}</span>
                    </h2>
                    <button type="button" class="text-button" wire:click="closeModal" aria-label="Chiudi modal">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>
                <form wire:submit="saveMemory">
                    <div class="modal-body">
                        <div class="field-grid">
                            <div>
                                <label for="modal-memory-scope">Scope di visibilità</label>
                                <select id="modal-memory-scope" wire:model.live="memory.scope">
                                    <option value="project">Progetto</option>
                                    <option value="workspace">Workspace</option>
                                    <option value="global">Globale</option>
                                    <option value="session">Sessione</option>
                                </select>
                            </div>
                            <div>
                                <label for="modal-memory-type">Tipo di memoria</label>
                                <select id="modal-memory-type" wire:model="memory.type">
                                    @foreach(\App\Livewire\Dock::TYPES as $type)
                                        <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @if($memory['scope'] === 'workspace')
                            <label for="modal-memory-workspace">Workspace associato</label>
                            <select id="modal-memory-workspace" wire:model="workspaceId" required>
                                <option value="">Seleziona workspace</option>
                                @foreach($workspaces as $workspace)
                                    <option value="{{ $workspace->id }}">{{ $workspace->name }}</option>
                                @endforeach
                            </select>
                        @endif

                        @if($memory['scope'] === 'session')
                            <label for="modal-memory-conversation">Sessione associata</label>
                            <select id="modal-memory-conversation" wire:model="conversationId" required>
                                <option value="">Seleziona conversazione</option>
                                @foreach($conversations as $conversation)
                                    <option value="{{ $conversation->id }}">{{ $conversation->title }}</option>
                                @endforeach
                            </select>
                        @endif

                        <label for="modal-memory-title">Titolo sintetico</label>
                        <input id="modal-memory-title" wire:model="memory.title" required maxlength="255" placeholder="Es. Selezione database vettoriale pgvector">

                        <label for="modal-memory-content">Contenuto integrale</label>
                        <textarea id="modal-memory-content" wire:model="memory.content" required rows="6" placeholder="Informazione autonoma, precisa e riutilizzabile dall'AI…"></textarea>

                        <label for="modal-memory-summary">Sintesi opzionale</label>
                        <textarea id="modal-memory-summary" wire:model="memory.summary" rows="2" placeholder="Breve riassunto per ranking rapido…"></textarea>

                        <div class="field-grid">
                            <div>
                                <label for="modal-memory-importance">Importanza (0.0 – 1.0)</label>
                                <input id="modal-memory-importance" type="number" min="0" max="1" step="0.05" wire:model="memory.importance" required>
                            </div>
                            <div>
                                <label for="modal-memory-confidence">Affidabilità (0.0 – 1.0)</label>
                                <input id="modal-memory-confidence" type="number" min="0" max="1" step="0.05" wire:model="memory.confidence" required>
                            </div>
                        </div>

                        <label class="checkbox-label">
                            <input type="checkbox" wire:model="memory.is_pinned">
                            <span>Fissa in evidenza (priorità assoluta nel Context Pack)</span>
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="button secondary" wire:click="closeModal">Annulla</button>
                        <button type="submit" class="button primary" wire:loading.attr="disabled">
                            {{ $editingMemoryId ? 'Salva modifiche' : 'Salva memoria' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 4. Document Modal --}}
    @if($showDocumentModal)
        <div class="modal-backdrop" wire:keydown.escape="closeModal" wire:click.self="closeModal">
            <div class="modal-card">
                <div class="modal-header">
                    <h2>
                        <x-icon name="upload" class="w-4 h-4 text-accent" />
                        <span>Carica Documento</span>
                    </h2>
                    <button type="button" class="text-button" wire:click="closeModal" aria-label="Chiudi modal">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>
                <form wire:submit="storeDocument">
                    <div class="modal-body">
                        <p class="muted">Il file verrà suddiviso in chunk vettoriali e indicizzato localmente nel progetto attivo.</p>
                        <label for="modal-document-file">File di testo (TXT, Markdown o codice sorgente · max 10 MB)</label>
                        <input id="modal-document-file" type="file" wire:model="upload" required>
                        <div wire:loading wire:target="upload" class="loading-status">
                            <x-icon name="refresh" class="w-3.5 h-3.5 animate-spin" />
                            <span>Caricamento del file in corso…</span>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="button secondary" wire:click="closeModal">Annulla</button>
                        <button type="submit" class="button primary" wire:loading.attr="disabled">Carica e indicizza</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 5. Conversation Modal --}}
    @if($showConversationModal)
        <div class="modal-backdrop" wire:keydown.escape="closeModal" wire:click.self="closeModal">
            <div class="modal-card">
                <div class="modal-header">
                    <h2>
                        <x-icon name="conversation" class="w-4 h-4 text-accent" />
                        <span>Nuova Sessione di Conversazione</span>
                    </h2>
                    <button type="button" class="text-button" wire:click="closeModal" aria-label="Chiudi modal">
                        <x-icon name="close" class="w-4 h-4" />
                    </button>
                </div>
                <form wire:submit="createConversation">
                    <div class="modal-body">
                        <label for="modal-conversation-title">Titolo sessione</label>
                        <input id="modal-conversation-title" wire:model="conversationTitle" required maxlength="255" placeholder="Es. Decisioni architetturali su pgvector" autofocus>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="button secondary" wire:click="closeModal">Annulla</button>
                        <button type="submit" class="button primary" wire:loading.attr="disabled">Crea sessione</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
