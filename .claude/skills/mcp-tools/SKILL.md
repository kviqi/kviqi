---
name: mcp-tools
description: >-
  How to add or change a tool on kviqi's two MCP servers: the personal MCP
  (/mcp, people's own AI) and the agent gateway (/mcp/agents, agent runs).
  Activate when building any feature people can use in the app (every feature
  gets a personal MCP tool), when giving agents a new ability, or when editing
  anything in app/Mcp.
---

# kviqi MCP tools

kviqi has two MCP servers built on laravel/mcp. Use `search-docs` (package `laravel/mcp`) for the framework API. The reasons behind the rules below are in `docs/specs/2026-11-17-personal-mcp.md`.

| Server | Path | Who calls it | Registered in |
| --- | --- | --- | --- |
| Personal MCP | `/mcp` | A person's own AI, as that person | `app/Mcp/Servers/PersonalServer.php` |
| Agent gateway | `/mcp/agents` | An agent run, with the run's token | `app/Mcp/Servers/AgentGatewayServer.php` |

**Every feature gets a personal MCP tool,** in the same PR as the feature. The one exception is secrets: API keys, tokens and passwords are only typed in the app. A tool may say a key is set, but never takes or returns one.

## A personal MCP tool

- One class in `app/Mcp/Tools/Personal/`, extending `PersonalTool`, or `AdminTool` when only stack admins may use it.
- Copy a sibling such as `CompleteTodo.php`: `#[Name('snake_case')]`, a one-sentence `#[Description]`, and the `IsReadOnly` / `IsDestructive` / `IsIdempotent` / `IsOpenWorld(false)` annotations.
- `handle()` stays thin, like a controller:
  - find records with `$this->requested($request, Model::class, 'argument')`, which keeps them to the person's stack and what they can see;
  - check with `$this->authorize('ability', $model)`, the same policy the API route uses;
  - call the **same action class** the controllers call;
  - return `Response::structured($data->toArray())`.
- A tool that deletes is marked `IsDestructive`, with `self::CONFIRM_FIRST_NOTE` in its description, so the AI asks first.
- Register it in `PersonalServer` next to its area, and add it to the table in `docs/features/mcp.md`.

## An agent gateway tool

Agents get a smaller set, limited to the run's scope, where writes can be made to ask first.

1. Add a case to `app/Enums/GatewayTool.php`. Its value is the tool's name.
2. Give it a `defaultMode()`:
   - `DoIt` for reading.
   - `AskFirst` for changes someone should approve.
   - `Off` for tools a grant must turn on, such as `send_email`.

   Add it to `isForPlanning()` if planning runs may use it.
3. Write the class in `app/Mcp/Tools/`, named with `#[Name(GatewayTool::X->value)]`:
   - It extends `AgentGatewayTool` when only agents get it.
   - It extends `KviqiTool` when both servers share it, as `GetTask` and `AddTaskComment` do.
   - Reach tasks with `$this->requestedTask($request)` or `$this->requestedWritableTask($request)`, never a raw query. A run sees what the person who started it sees, and writes only where its scope allows.
4. Writes follow the run's mode:
   - In an `AgentGatewayTool`, read it with `$this->mode()` and answer with `$this->respond(...)`.
   - In a shared `KviqiTool`, check `$this->access instanceof RunGatewayContext` and read `$this->access->mode(GatewayTool::X)`, as `AddTaskComment` does.
   - Ask first goes through `ProposeAgentAction`, which stores an `AiApproval` and posts the card. Do it carries the action out.
   - A new kind of approval needs a case in `AgentApprovalKind` and a branch in `Helpers/CarryOutAgentAction`.
5. Register it in `AgentGatewayServer`. `AgentKind::gatewayTools()` decides which kinds get it: routine tools go to General agents only. Usually it needs no change.
6. If agents' behaviour changes, say so in `docs/features/agents.md`.

## Tests

Test through the server in `tests/Feature/Mcp/`, which is the approved exception to testing actions only (see `testing-conventions`):

```php
PersonalServer::actingAs($member)
    ->tool(CompleteTodo::class, ['todo' => $todo->public_id])
    ->assertOk();
```

Cover these cases:
- the happy path;
- a record in another stack, or one the person can't see (`assertHasErrors`);
- for admin tools, a member being refused.

For gateway tools also cover:
- each mode;
- a write outside the run's scope.

Copy the fixtures in `AgentGatewayServerTest.php` or `SaveProjectFileTest.php`.
