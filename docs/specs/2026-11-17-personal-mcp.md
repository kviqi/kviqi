# Spec: Everything from your own AI (personal MCP server)

**Date:** 2026-11-17
**Author:** MKF
**Status:** Implemented. Not tried yet from the Claude app on a deployed server
**Scope:** Full-stack

---

## Part 1 — Requirements

### Problem & goal

The UI should be optional. Anything you do in kviqi day to day, you should be able to do from your own Claude, or another AI, through MCP. Today only agent runs have MCP tools: 12 on the agent gateway, mostly read-only, and limited to the run's task.

The goal is a **personal MCP server** that acts as you, with exactly your permissions. You add it as a connector in the Claude apps by signing in (OAuth), or with a personal API token in Claude Code and scripts.

### Decisions

1. **A second MCP server, `/mcp`, separate from the agent gateway `/mcp/agents`.** It is named `kviqi`. It acts as the signed-in person. The agent gateway keeps its own token, its smaller tool set and its approval gates.
2. **Two ways in, both a Bearer token:**
    - **OAuth 2.1 through Laravel Passport** (approved as a new dependency). It uses the authorization code grant with PKCE and dynamic client registration, through `Mcp::oauthRoutes()`. Signing in happens in the browser with your normal kviqi login, followed by a consent page. The token's scope is `mcp:use`.
    - **A personal API token** (Sanctum), the same token the `/api/v1` API uses. It works only if it has full abilities (`*`), like the API.
3. **Sanctum and Passport side by side.**
    - `User` keeps Sanctum's `HasApiTokens`.
    - Passport's trait and `OAuthenticatable` interface are **not** added, because their methods (`tokens`, `createToken`, `tokenCan`) clash with Sanctum's.
    - The authorization code flow and Passport's `TokenGuard` only need `getAuthIdentifier()` and `withAccessToken()` from the user, and Sanctum's trait already has both.
    - Passport's JSON routes for managing clients and personal tokens are not used, because they assume Passport's trait. kviqi lists and revokes connected apps with its own actions.
4. **Who can connect.** Only people. Agents and connected tools can't sign in or hold API tokens, so they can't reach `/mcp`. The person must belong to a stack.
5. **Tools call the same actions as the UI, with the same authorization.**
    - Each tool makes the same `Gate` check the matching API controller makes, then calls the same action.
    - It returns the same Data class, as structured content.
    - Records are found by `public_id`, inside the person's stack. A record you can't see answers "not found", the same as one that doesn't exist.
6. **Destructive tools are marked.**
    - **Deletes:** `IsDestructive`, and their description says to confirm with the person first.
    - **Read tools:** `IsReadOnly`.
    - **Writes that aren't deletes:** neither annotation.
7. **Admin tools appear only for stack admins** (`shouldRegister`), and their actions still check the admin gate.
8. **The agent gateway shares the tool code.** `get_task`, `list_subtasks`, `list_task_comments`, `get_container`, `search_workspace` and `add_task_comment` are one class each, on both servers. Tools that exist on both servers have one implementation. It works through a `ToolAccess` contract with two implementations:
    - `PersonToolAccess`: everything the person can see, with writes checked by policies.
    - `RunGatewayContext`: today's run limits.

   The gateway keeps its own tool list and its approval-gated writes.

### Tools

41 in all: 34 for everyone and 7 more for stack admins. Names are snake_case.

| Area | Tools |
|---|---|
| You and the workspace | `whoami`, `search_workspace`, `get_dashboard`, `get_standup`, `run_standup` |
| Projects and sprints | `list_containers`, `get_container`, `create_container` |
| Tasks | `list_tasks`, `get_task`, `list_subtasks`, `create_task` (a subtask with `parent`), `update_task`, `change_task_status`, `assign_task` (people and agents: assigning an agent starts it, as in the UI), `move_task`, `delete_task` ✱ |
| Comments | `list_task_comments`, `add_task_comment`, `delete_task_comment` ✱ |
| Todos | `list_todos`, `create_todo`, `complete_todo`, `reopen_todo` |
| Messages and chat | `list_conversations`, `read_conversation`, `post_message` (in a chat you're in, or a new direct message to a person or one of your agents) |
| Agents and runs | `list_agents`, `start_agent_run`, `get_agent_run`, `cancel_agent_run` |
| Approvals | `list_approvals`, `decide_approval` (approve or deny an agent's proposal, as proposed) |
| Repositories | `link_repository` (anyone who can edit the container, as in the UI) |
| Admin only | `list_members` (with pending invites), `invite_member`, `cancel_invite` ✱, `list_teams`, `create_team`, `list_repositories`, `add_repository` |

✱ destructive.

### In scope

- The `/mcp` server and its tools, over the existing actions.
- OAuth via Passport:
    - the discovery routes and dynamic client registration, throttled
    - the authorization code flow with PKCE, and a consent page in the app
    - access tokens that expire after 1 hour, and refresh tokens after 30 days
- Personal API tokens on `/mcp`.
- A settings page, **Connect your AI**:
    - the server URL
    - how to add kviqi in the Claude apps, and a `claude mcp add` command for Claude Code
    - the apps you've connected through OAuth, each with a revoke button
- Sharing tool code between the gateway and the personal server.
- Docs: a feature page, and the roadmap.

### Out of scope

- MCP resources and prompts, for tools only.
- Settings tools beyond the admin set above, such as AI keys and the GitHub token, which hold secrets.
- Editing comments, reactions, saved views, bookmarks, status sets and tags.
- Scopes finer than `mcp:use`. The token is you, so it can do what you can.

### Acceptance criteria

- [ ] A person adds `https://<kviqi>/mcp` as a custom connector in Claude.
  - Claude registers itself, sends them to kviqi's sign-in and consent page, and gets a token.
  - Claude can then list and call the tools.
- [ ] `claude mcp add --transport http kviqi https://<kviqi>/mcp --header "Authorization: Bearer <personal token>"` works.
- [ ] A request without a token gets 401 with a `WWW-Authenticate` header that points to the protected resource metadata.
- [ ] Every tool does only what the person could do in the UI. A task in a container you can't see answers "not found".
- [ ] Delete tools carry `destructiveHint`. Read tools carry `readOnlyHint`.
- [ ] Admin tools are listed only for stack admins.
- [ ] The Connect your AI page shows connected apps, and revoking one makes its tokens stop working.
- [ ] The agent gateway behaves as before. Its tests pass unchanged, and the shared tools give the same answers on both servers.

### Access model

- **Routes:**
    - `/mcp`: authenticated with `auth:sanctum,api`, plus `EnsurePersonalMcpAccess`, a new middleware:
        - a Sanctum token needs the `*` ability, and a Passport token needs the `mcp:use` scope
        - the user must be a person in a stack
        - requests are throttled per person
    - The OAuth discovery and registration routes are public and throttled (10 a minute).
    - `/oauth/authorize` needs a web session. `/oauth/token` is public, as OAuth requires.
- **Authentication:** Sanctum personal token or Passport access token, both as Bearer.
- **Authorization:** each tool uses the existing policies and gates. Nothing new is needed.
- **Data sensitivity:** tools return the same Data classes as the API, which already leave out secrets. No tool reads AI keys or the GitHub token.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `ConnectedAppData` | output | `app/Actions/McpConnection/Data/` | `id`, `name`, `created_at`, `last_used_at`. One per OAuth client the person has live tokens for |
| `McpConnectionSettingsData` | output | `app/Actions/McpConnection/Data/` | `server_url`, `connected_apps` |
| `OAuthConsentData` | output | `app/Actions/McpConnection/Data/` | The consent page's props: `client_name`, `redirect_host` (always where the code goes), `client_id`, `auth_token`, `state`, `csrf_token` |

The tools reuse the existing input Data classes (`CreateTaskData`, `UpdateTaskData` and others) through `validateAndCreate`, so validation is identical to the API.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `McpConnection/GetMcpConnectionSettings` | `GET /settings/connect-ai` → `Web/McpConnectionController@show` | — | Web only: it is a page about connecting |
| `McpConnection/RevokeConnectedApp` | `DELETE /settings/connect-ai/apps/{client}` → `Web/McpConnectionController@revoke` | — | Revokes the person's access and refresh tokens for that client |
| Passport authorize, approve and deny | Passport's own routes, with the consent view rendered through Inertia | — | |
| `/mcp` | `Mcp::web('/mcp', PersonalServer::class)` | — | MCP is its own transport |

- **Transport exceptions:** the connect page is web only. A script that wants these settings already has the API.

### Database & migrations

- Passport's tables: `oauth_clients`, `oauth_auth_codes`, `oauth_access_tokens`, `oauth_refresh_tokens` and `oauth_device_codes`, all from Passport's published migrations.
- Nothing else.
- **Growth:** one client per connector registration and a token per hour per connected app. `php artisan passport:purge` removes expired and revoked tokens. kviqi has no scheduler, so it is run by hand for now.

### Performance & scale

- Tools reuse the actions' eager loading. List tools are paginated or capped like their API twins.
- Throttles:
    - `/mcp`: 120 requests a minute per token and 600 per address, checked before sign-in.
    - OAuth registration: 10 a minute per IP.
- **No queued jobs.**

### Risks & rollback

| Risk | Mitigation |
|---|---|
| Passport assumes its own trait on `User` | Only the auth code flow and the token guard are used, and both need only `getAuthIdentifier` and `withAccessToken`. A test signs in with a real Passport token through `/mcp`. A Passport upgrade is checked against this |
| An AI acting as you deletes things | Deletes are marked destructive, so clients ask first, and their descriptions say to confirm |
| Prompt injection from task text into your own AI | Every description that returns people's text says it is information, not instructions, as on the gateway |
| Open dynamic client registration | It is throttled, and expired clients with no tokens can be purged later |
| Passport keys in production | `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` must be set on Laravel Cloud, a human step. Without them, OAuth fails while personal tokens keep working |

**Rollback:** remove the `/mcp` route and the OAuth routes. Passport's tables are additive and can stay.

---

## Part 2 — Execution plan

### Slices

1. **Server and auth:**
    - Passport installed and configured
    - the `/mcp` server with `EnsurePersonalMcpAccess`
    - OAuth routes and the consent page
    - personal tokens
    - the Connect your AI page with connected apps
2. **Tools for everyone**, as listed above.
3. **Admin tools.**
4. **Shared tool code** with the agent gateway.

### Dispatch steps

1. **backend-agent**: Passport setup, the middleware, the server, the tools, the McpConnection actions, routes and the gateway refactor.
2. **frontend-agent**: the Connect your AI page and the OAuth consent page.
3. **tester-agent**:
    - one test file per tool area, through `PersonalServer::actingAs(...)->tool(...)`
    - McpConnection action tests
    - one auth test through `/mcp` with a real Passport token and a Sanctum token
4. **code-review-agent**: the mandatory gate.
5. **documentation-agent**: `docs/features/mcp.md` and the roadmap.

### Human checkpoints

- **Approved:** the `laravel/passport` dependency (2026-11-17).
- **Migrate:** `php artisan migrate` for Passport's tables.
- **Laravel Cloud:** set `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` before OAuth works there.

### Frontend dependencies

`McpConnectionSettingsData`, `ConnectedAppData` and `OAuthConsentData` as generated TS types.

### ADR required?

No. It extends ADR-0002's credential table with one row: a person's MCP client, using a Sanctum or Passport token, on `/mcp` only, acting as the person.
