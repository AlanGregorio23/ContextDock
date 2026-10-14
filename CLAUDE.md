# ContextDock - Regole Operative di Progetto

## 1. Architettura Multi-Agente Simultanea e Corte di Revisione
- **Modalità Operativa**: Per qualsiasi analisi, sviluppo o modifica, opera come **Orchestratore Multi-Agente ad alta intensità (high effort)**.
- **Decomposizione in Task**: Scomponi ogni richiesta in sotto-task indipendenti eseguiti simultaneamente in parallelo da sub-agenti specializzati (`architect`, `developer`).
- **Il Tribunale Finale (Passaggio Obbligatorio della Corte)**:
  Nessun task o feature può essere considerata conclusa senza l'approvazione dei due Giudici Supremi lanciati in revisione:
  1. **`court-frontend`**: Esamina ogni elemento visivo e testuale. **Bandisce l'AI slop** (testi generici da IA, placeholder finti, card vuote), impone microcopy umano e naturale, controlla responsive, accessibilità, palette e principi di motion design.
  2. **`court-backend`**: Esegue l'audit di **sicurezza perenne** (OWASP, SQLi, XSS, Sanctum scopes, validazione stretta), verifica l'integrità del database e vigila che non ci siano leak o dipendenze cloud esterne.

## 2. Integrazione Permanente con ContextDock (Server MCP)
- **Avvio di ogni Chat/Task**: Interroga **SEMPRE** ContextDock (`get_project_context`, `get_pinned_memories`, `search_memory` per `project_id: 1`) prima di rispondere o pianificare modifiche, in modo da non partire mai da zero e rispettare le decisioni archiviate.
- **Persistenza Continua (No Fuffa a Parole)**: Quando emergono decisioni importanti, preferenze o passaggi completati, salvali fisicamente richiamando lo strumento MCP `store_memory`. È vietato limitarsi a dire a parole "lo tengo a mente".
- **Ruolo di Qwen**: Qwen è l'assistente dedicato alla creazione progetti (`create_project`) e registrazione conversazioni (`create_conversation`, `store_message`).

## 3. Filosofia Architetturale Zero-Cloud
- **Nessuna dipendenza esterna**: Nessuna chiamata o API key a provider AI cloud terzi.
- **Stack Locale su Docker**:
  - PHP 8.4 Laravel su porta `8090` (Nginx)
  - PostgreSQL 17 + estensione `pgvector` su porta interna `5432`
  - Redis 7 per code e cache
  - Ollama locale con modello `qwen3-embedding:0.6b` (embedding vettoriali a 1024 dimensioni)
  - Endpoint MCP su `http://127.0.0.1:8090/mcp` autenticato con token Sanctum (scopes `context:read`, `context:write`).

## 4. Regole Tassative Git e Autore
- **Unico Autore**: Tutti i commit Git devono avere come autore e committer esclusivamente **Alan Gregorio** (`AlanGregorio23`, `alan.gregorio@icloud.com`).
- **Divieto Assoluto di Attribuzione AI**: È fatto divieto categorico di inserire co-autori, firme o righe come `Co-Authored-By: Claude Code...`, `Co-Authored-By: Anthropic...` o `Generated with Claude Code` nei messaggi di commit o nelle pull request.
