<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'alan.gregorio@icloud.com'],
            [
                'name' => 'Alan Gregorio',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]
        );

        $workspace = \App\Models\Workspace::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Workspace Principale']
        );

        $project = \App\Models\Project::firstOrCreate(
            ['user_id' => $user->id, 'name' => 'ContextDock Core'],
            [
                'workspace_id' => $workspace->id,
                'description' => 'Local Context Engine e Memoria Sovrana',
            ]
        );

        $c1 = 'Nessun dato o embedding viene inviato a provider cloud. Tutto il processing vettoriale risiede nel nodo locale con Ollama e PostgreSQL pgvector.';
        \App\Models\Memory::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Architettura Zero Cloud'],
            [
                'workspace_id' => $workspace->id,
                'project_id' => $project->id,
                'type' => 'rule',
                'scope' => 'project',
                'content' => $c1,
                'content_hash' => hash('sha256', $c1),
                'importance' => 1.0,
                'is_pinned' => true,
                'embedding_status' => 'completed',
            ]
        );

        $c2 = 'Utilizzare il modello locale qwen3-embedding:0.6b a 1024 dimensioni su porta 11434 per tutte le operazioni di indicizzazione e retrieval.';
        \App\Models\Memory::firstOrCreate(
            ['user_id' => $user->id, 'title' => 'Modello di Embedding'],
            [
                'workspace_id' => $workspace->id,
                'project_id' => $project->id,
                'type' => 'fact',
                'scope' => 'project',
                'content' => $c2,
                'content_hash' => hash('sha256', $c2),
                'importance' => 0.9,
                'is_pinned' => true,
                'embedding_status' => 'completed',
            ]
        );
    }
}
