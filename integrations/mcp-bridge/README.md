# ContextDock MCP bridge

Small transport adapter for desktop clients that launch a local MCP process. Laravel remains responsible for authentication, authorization, retrieval, memory writes, and Context Packs. No external AI API key is used.

Requires Node.js 22 or newer and a running ContextDock installation:

```sh
cd integrations/mcp-bridge
npm ci
npm test
```

Local mode requires no token. Every local process can access project memory; keep the service bound to loopback.

Example MCP client configuration (replace the absolute path locally):

```json
{
  "mcpServers": {
    "contextdock": {
      "command": "node",
      "args": ["C:/absolute/path/ContextDock/integrations/mcp-bridge/index.mjs"],
      "env": {
        "CONTEXTDOCK_URL": "http://127.0.0.1:8090/mcp"
      }
    }
  }
}
```

`CONTEXTDOCK_URL` is the complete MCP endpoint, including `/mcp`. HTTP is accepted only for loopback; remote endpoints require HTTPS. Redirects are rejected so credentials are never forwarded to a redirected endpoint. Standard output contains SDK protocol messages only.

Start with `list_projects` using the absolute working directory. If no project matches, call `create_project` with its name and path. Use the returned project ID for `get_project_context`, `get_pinned_memories`, `search_memory`, and `store_memory`. Storing a memory queues local embedding generation and does not immediately guarantee semantic availability.

Native clients that support Streamable HTTP can connect directly to `/mcp` without this bridge.

## Remote AI applications

A cloud-hosted application cannot reach your PC's `localhost`. This bridge works only when the client can execute a local stdio process. Remote applications need a reachable HTTPS MCP endpoint plus an authentication flow they support. Some clients require OAuth; OAuth discovery/authorization is a future adapter capability and is not implemented by this MVP. Do not assume universal ChatGPT/Claude compatibility from MCP support alone. Publishing the endpoint is a separate deployment decision.

Browser-origin requests are allowed only for `APP_URL` by default. Additional trusted origins may be configured using the Laravel `contextdock.mcp.allowed_origins` array. Native clients normally omit `Origin`; bearer authentication remains required.

Laravel MCP and this bridge's official SDK versions are locked in their respective lockfiles. The bridge uses protocol negotiation implemented by the SDK, not a custom JSON-RPC parser.
