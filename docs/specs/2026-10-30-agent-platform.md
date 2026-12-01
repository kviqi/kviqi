# Spec: Agent platform and deployment model (umbrella plan)

**Date:** 2026-10-30, last updated 2026-11-11
**Author:** MKF
**Status:** Approved, in progress
**Scope:** Full-stack, plus a runtime daemon. The desktop app has [its own plan](2026-11-10-desktop-app.md)

This is the detailed plan for the whole programme. It is too large for one `/orchestrate` run, so each phase in Part 2 gets its own `/build` run or its own spec, which links back here.

- **What's done and what's left:** tasks in kviqi itself, and `CHANGELOG.md`.
- **The decisions behind this:** [ADR-0002](../adr/0002-agent-platform-and-deployment-model.md).

---

## Part 1 — Requirements

### Problem & goal

Tasks are only ever worked on by people. The end goal is that agents are teammates, built into everything:

- Assign a task to an agent and it does the work, based on what it is good at. A research agent researches and comments. A coding agent writes the code, opens a pull request and attaches it to the task. A code review agent reviews it.
- Tag an agent in a comment to ask it something.
- Chat with an agent directly.
- All of it shows up on the task, like work from a person, with no separate tab needed.

It is built for the owner and their work first, then open source for anyone who wants it. So it must run in two ways: on an instance we host, and on anyone's own server. Only one has to be available at first.

### Decisions

| # | Decision | Why |
|---|---|---|
| 1 | Laravel stays the control plane and the only source of truth | Authorization, tasks and history already live there |
| 2 | Execution happens in a separate daemon, on a machine the user controls. It was TypeScript at first, and is Rust since D2 ([ADR-0003](../adr/0003-native-desktop-app-and-rust-runtime.md)) | Long agent runs do not belong in PHP or in a web host |
| 3 | Keep the Inertia frontend | A rewrite delays agents and adds version skew between client and self-hosted server |
| 4 | Laravel stays at the repo root. New code goes beside it in `services/runtime` and `apps/desktop` | Moving it costs a lot and gains nothing |
| 5 | Agents are personal and run their owner's own tools, detected on their machine. Shared agents run on a hosted sandbox or an API key later | No one's machine or login does someone else's work, and setup takes one command |
| 6 | Each agent has a non-login `users` row | Assignees, comments, activity and 86 action files already expect a `User` |
| 7 | One codebase for both deployments, with no "hosted mode" branches | Differences are configuration only |
| 8 | Hosted is available first, self-hosting second | The hosted environment, Laravel Cloud, already exists; self-hosting needs packaging |
| 9 | Electron comes late and loads a server URL | It adds nothing to agent execution, and it works for any server |
| 10 | Agents are teammates: assigning, tagging and chatting are how you use them, and the results land on the task | The end goal is agents built into everything, not a feature you go to |
| 11 | Agents are a main section in the sidebar, level with tasks and containers, not a setting | They are a core part of the product |
| 12 | Start with the simplest version of anything that can be added later, such as no lease expiry | Crashes are rare, and Cancel always clears a stuck run |
| 13 | No paid plans. Open source after the owner and their work are using it | Pricing only comes up again if real use makes server costs a problem |
| 14 | Running agents on your own machine is at your own risk. kviqi says so and never blocks it | The choice belongs to the person running it |

### Vocabulary

| Generic word | In this repo |
|---|---|
| Workspace, tenant, organisation | `Stack` (`stack_id`) |
| Project | `Container` of type `project`, `sprint` or `list` |
| Discussion | `TaskComment` |
| Permissions | Laravel policies, gates and `ContainerViewer` |
| Inbox, chat | `Conversation`, built for the inbox and reused by chat in Phase 7 |
| Document, file storage | Do not exist yet |

| New term | Meaning |
|---|---|
| Agent | A person's own worker: name, kind, instructions, and which machine and tool it runs on |
| Runtime | A paired machine running the kviqi program |
| Tool | An AI tool found on a runtime, such as `claude`. The pretend agent is always available |
| Run | One piece of work requested from an agent |
| Attempt | One claim of a run by a runtime |

### Scope

**In scope:** the phases below.

**Out of scope until a decision is made** (see Phase 11):

- Documents and file storage.
- Scheduled and triggered agents, and agent teams.
- Paid plans and pricing.
- Running other people's untrusted workloads on our infrastructure.
- A standalone React frontend.

### Acceptance criteria

**Met:**

- [x] A user can run an agent from a task and see its progress and result in the task sheet. History survives a refresh.
- [x] A stale daemon cannot change a run after it has been cancelled.
- [x] A runtime token cannot read the general API, and a revoked runtime is refused.
- [x] One run cannot be given to two runtimes. Runs are pinned to one machine, and claiming uses a conditional update. This is tested in sequence, not with two daemons racing.
- [x] No code path checks whether the instance is hosted or self-hosted.
- [x] A run token cannot call any route outside the tool gateway. It is neither a Sanctum token nor a runtime token, and a route test checks `/api/v1`.

**Still to meet:**

- [ ] Assigning a task to an agent starts the work with no other step, and the result appears as a comment.
- [ ] Tagging an agent in a comment gets an answer in that thread.
- [ ] A coding agent leaves a pull request attached to the task, and a follow-up run continues in the same workspace.
- [ ] A code review agent comments on a pull request.
- [ ] A person can chat with their agent.
- [ ] Nothing high-impact happens without a person's approval.
- [ ] A fresh server can go from `docker compose up` to a completed agent run by following the docs alone.

### Access model

Four kinds of caller. They must stay separate.

| Caller | Credential | Reaches | `auth()->user()` | Built |
|---|---|---|---|---|
| Person | Session, or Sanctum personal token | Web routes and `/api/v1/*` | The person | Yes |
| Runtime (daemon) | Hashed runtime token, checked by `AuthenticateRuntime` | `/api/v1/agent-runtime/sync` only | `null` | Yes |
| Run (agent, during a run) | Short-lived hashed run token, checked by `AuthenticateRunToken` | `/mcp/agents` only | The agent's `users` row | Yes, Phase 5 slice 1 |
| Person's own AI | Sanctum personal token with full abilities, or a Passport OAuth token with the `mcp:use` scope, checked by `EnsurePersonalMcpAccess` | `/mcp` only, the [personal MCP server](2026-11-17-personal-mcp.md) | The person | Yes |

Rules that follow from the code:

- **Neither new credential is a `personal_access_tokens` row,** so neither can reach the general API. Sanctum's `abilities:*` also blocks scoped tokens there.
- **A runtime is not a guard user.** `BelongsToStack`, `Task::resolveRouteBinding`, the policies and `Gate::before` all assume `User` and would crash.
- **Runtime endpoints run with the tenant scope off,** because `auth()->user()` is `null`. Queries on them filter by the runtime, and they touch only `ai_*` tables.
- **Agent users are never admins.** `is_admin` is false, `stack_role` is `member`, and they cannot log in, reset a password, be invited or issue tokens.
- **Agents are personal.** Anyone in a stack can create one, on a machine they paired. Members see their own, and stack admins see all. Only the owner can edit or start one. An admin can also delete one.
- **Runtimes are private.** Only the person who paired one can run agents on it. They or a stack admin can revoke it.
- **Tools are a dedicated gateway, not the REST API.** Any user who can view a task can also delete it, so REST access is far too broad for an agent. Effective permission is what the person who started the run can see, only inside the run's stack, and only through the tools granted on its token. The agent's own user is never a container member, so it isn't used for visibility; it only authors what the run writes.

**Data sensitivity.** Tool logins stay on the owner's machine and never reach Laravel. Stack AI keys remain encrypted in `StackAiSetting` and are never sent to a daemon. Run events must be redacted before real tools run, in Phase 2.

### What exists today

**Data classes:** `AgentData`, `CreateAgentData`, `UpdateAgentData`, `AgentRunData`, `CreateAgentRunData`, `AgentRunEventData`, `TaskAgentPanelData`, `AgentRuntimeData`, `RuntimeToolData`, `RuntimeSyncData`, `RuntimeSyncResultData`, `RuntimeAttemptReportData`, `RuntimeAttemptAckData`, `RuntimeEventData`, `RunManifestData`, `RunGatewayData`, the conversation, follow-up and approval classes, the pairing classes, and `InstanceData`. The generated types are the only contract definition. `typescript:transform` writes the TypeScript ones, and `kviqi:rust-types` writes the Rust ones that the daemon and the desktop app use, into `crates/kviqi-api`.

| What | Web | API |
|---|---|---|
| Agents | `/agents` | `/api/v1/agents` |
| Task's runs | `GET`/`POST /tasks/{task}/agent-runs` | `GET`/`POST /api/v1/tasks/{task}/agent-runs` |
| One run | n/a | `GET /api/v1/agent-runs/{run}` |
| Timeline | `GET /agent-runs/{run}/events` | `GET /api/v1/agent-runs/{run}/events` |
| Cancel | `POST /agent-runs/{run}/cancel` | `POST /api/v1/agent-runs/{run}/cancel` |
| Runtimes | `/stack-settings/runtimes`, including approving a pairing code | `/api/v1/agent-runtimes` |
| Pairing | n/a | `POST /api/v1/agent-runtime/pair/start`, `/pair/poll`, public and throttled |
| Sync | n/a | `POST /api/v1/agent-runtime/sync` |
| Instance | n/a | `GET /api/v1/instance`, public |
| Tool gateway | n/a | `/mcp/agents`, MCP over HTTP, run token only, outside `/api/v1` |
| Inbox: list, show, reply, mark read | `/inbox`, `/inbox/{conversation}`, `POST …/messages`, `POST …/read` | `/api/v1/conversations`, with the same routes |
| Approve or deny | `POST /inbox/approvals/{approval}/approve`, `…/deny` | `POST /api/v1/approvals/{approval}/approve`, `…/deny` |

**Tables:**

| Table | Key columns | Status |
|---|---|---|
| `ai_agents` | `user_id`, `owner_user_id`, `runtime_id`, `tool`, `name`, `kind`, `instructions`, `tools`, `model`, `active` | Built |
| `ai_runtimes` | `owner_user_id`, `name`, `token_hash`, `capabilities`, `protocol_version`, `daemon_version`, `last_seen_at`, `revoked_at` | Built |
| `ai_runtime_pairings` | `name`, `device_code_hash`, `user_code`, `approved_by`, `expires_at` | Built |
| `ai_runs` | `task_id` (nullable), `agent_id`, `requested_by`, `comment_id` (nullable), `conversation_id` (nullable), `runtime_id`, `status`, `prompt`, `agent_snapshot`, `context_snapshot`, `usage`, `cost_usd`, `summary`, `error_code` | Built |
| `ai_run_attempts` | `run_id`, `runtime_id`, `status`, `last_seq`, `started_at`, `finished_at` | Built |
| `ai_run_events` | `run_id`, `attempt_id`, `seq`, `type`, `payload` | Built |
| `ai_run_artifacts` | `run_id`, `kind`, `title`, `storage_path`, `url`, `metadata` | Phase 6 |
| `ai_repositories` | `name`, `remote_url`, `default_branch`, `setup_commands`, `test_commands` | Phase 6 |
| `ai_run_tokens` | `attempt_id`, `token_hash`, `tools`, `expires_at` | Built |
| `ai_approvals` | `public_id`, `run_id`, `requested_by`, `agent_id`, `kind` (`create_subtasks` or `change_task_status`), `action`, `action_hash`, `status` (`pending`, `approved`, `denied`, `failed` or `expired`), `decided_by`, `decided_at`, `expires_at`, `result_message`. Runs own approvals, not attempts | Built |
| `ai_follow_ups` | `agent_id`, `requested_by`, `task_id` (nullable), `conversation_id` (nullable), `run_id` (nullable), `due_at`, `note`, `status` (`scheduled`, `started` or `cancelled`) | Built |
| `conversations` | `stack_id`, `pair_key` (unique per person and agent) | Built |
| `conversation_participants` | `conversation_id`, `user_id`, `last_read_at` | Built |
| `conversation_messages` | `conversation_id`, `user_id`, `task_id` (nullable), `run_id` (nullable), `approval_id` (nullable), `kind` (`message`, `question` or `approval`), `body` | Built |

`ai_runs` also has `parent_run_id`, `repository_id`, `provider_session_id`, `workspace_key` and `budget_usd`, and `ai_run_attempts` has `lease_generation` and `lease_expires_at`. Nothing uses these yet. They wait for the phases that need them.

- **Foreign keys:** `ai_runs.task_id` and `conversation_messages.task_id` set null on delete, so run history and messages outlive a deleted task. Events and attempts cascade from their run.
- **Unique constraints:** `(attempt_id, seq)` on events, and at most one live attempt per run.
- **Row growth:** `ai_run_events` is the only fast-growing table. Store completed messages and tool events, never message deltas. Add pruning when real volumes are known.

### Run lifecycle

Laravel is the only authority on state. A daemon reports events and final results.

**Today:** `queued` → `running` → `succeeded` or `failed`. Any run that isn't finished can go to `cancelled`. `succeeded` means the agent finished, not that the task is done.

- **Claiming.** A conditional update (`… WHERE id = ? AND status = 'queued'`), so only one daemon can win a run. A run is pinned to its agent's machine when it is created.
- **Cancelling.** Cancel ends the run straight away, even if the daemon is gone. A daemon still working is told to stop on its next sync, and anything it reports afterwards is ignored.
- **Restarts.** A daemon's first sync says `fresh_start`. Any live attempt it doesn't report is gone, so that run is marked failed with `runtime_restarted`, which frees its slot.
- **A daemon that dies and never returns:** its runs stay as they are until a person presses Cancel. Nothing is scheduled. Add lease expiry if this turns out to be a real problem.

**Questions don't park runs.** The plan was `waiting_input`, with the daemon saving the session and resuming it on an answer. The [inbox](2026-11-11-agent-inbox.md) does it more simply: an agent asks with a message, its run ends normally, and your reply starts a new run that sees the conversation. Nothing waits on a machine, however long you take. Parked runs come back only if a real need appears.

**Approvals don't park runs either.** The planned `waiting_approval` status wasn't needed. A proposal returns "pending", and the run carries on or ends as normal. The decision is posted in the agent's conversation with the requester, and a denial fails nothing.

**Retries.** Automatic only when nothing has happened yet. Anything that may have had side effects waits for a person. Never replay a write.

### Sync protocol

```json
{
  "protocol": 1,
  "daemon_version": "0.1.0",
  "capabilities": { "tools": [{ "id": "claude", "version": "2.1.316" }] },
  "capacity": 1,
  "fresh_start": false,
  "attempts": [
    {
      "attempt": "a1b2c3",
      "events": [{ "seq": 54, "type": "tool.completed", "payload": {} }],
      "state": "succeeded",
      "summary": "Done"
    }
  ]
}
```

One endpoint replaces separate heartbeat, claim, event and completion calls. The response carries acknowledged sequence numbers, `fenced` per attempt (stop working on it), newly claimed manifests, and `poll_after_seconds`: 5 with an active run, 30 when idle.

Duplicate events are acknowledged, not re-inserted. Oversized payloads are replaced. The runtime always comes from the token, never the body. An unsupported `protocol` gets a clear error saying to upgrade.

### Daemon

`services/runtime` is the Rust crate `kviqi-runtime`, and its program is `kviqi`. It replaced the TypeScript daemon in D2, as decided in [ADR-0003](../adr/0003-native-desktop-app-and-rust-runtime.md), with the same commands, config and protocol. Calls to the server and the generated types live in `crates/kviqi-api`, which the desktop app shares.

```text
services/runtime/src/
  cli           setup, login, start, stop, status, doctor
  api           calls to the server, through crates/kviqi-api
  config        the saved server and token, readable only by you
  daemon        one sync: reports, stop orders, new work
  detect        finds claude, codex and cursor-agent
  service       background running through a systemd user service
  redact        removes secrets before anything leaves the machine
  process       runs a tool with a time limit, an output limit and cancelling
  adapters/     claude (with the kviqi tools through MCP), fake (the pretend agent)
```

Events stay in memory until acknowledged, so they survive a network cut but not a restart of the program.

**Rules for real tools, from Phase 2:**

- **Your own tool and login, or an API key.** The adapter runs the owner's installed, unmodified CLI, such as `claude -p` with structured output, as a subprocess. It must also work with the owner's `ANTHROPIC_API_KEY`, which stays on their machine, because Anthropic tells developers building products to use API keys, and its docs say `--bare` will become the default for `-p` and does not use a subscription login. kviqi never sees or stores a login.
- **Own risk, never blocked.** The Agents page, the Runtimes page, the docs and the program all say running agents locally is at your own risk. kviqi doesn't check your plan, apart from a few APIs it doesn't run agents on. See [the agents guide](../features/agents.md#your-own-risk).
- **Read-only first.** Phase 2 only allows reading. Write access arrives with workspaces and approvals.
- **Watch settings from repos.** A checked-out repo's `.claude/` settings and hooks can run code, so only load them for repositories the owner trusts.
- **Limits.** Set a time limit on every run, and a budget where the tool supports one. API key use is metered.
- **Redaction.** Remove secrets from events before they leave the machine.
- **Workspaces.** Key them by task and conversation, not by run. A session can resume from another directory, but files do not follow it.
- **Setup.** A fresh worktree has no `vendor/`, `node_modules` or `.env`. Setup and test commands come from `ai_repositories` on the server, not from a file in the repo, which an agent or a pull request could change.
- **Isolation.** A worktree is not a sandbox. A runtime is trusted by its owner and private to them. Real isolation is required before anyone runs someone else's work.

### Tool gateway (Phase 5)

A Laravel MCP server, `AgentGatewayServer`, at `/mcp/agents`, secured by the run token. `laravel/mcp` is a direct dependency.

| Tool | Kind | Wraps | Built |
|---|---|---|---|
| `get_task`, `list_subtasks`, `list_task_comments`, `get_container` | Read | Existing actions | Yes |
| `search_workspace` | Read | `Search`, without todos, which are a person's own notes | Yes |
| `add_task_comment` | Write | `CreateTaskComment`, posted as the agent. It never starts runs | Yes |
| `send_message` | Write | `SendAgentMessage`: a message or question to the run's requester, in their inbox. At most 5 per run, and it never starts runs | Yes |
| `schedule_follow_up` | Write | `ScheduleAgentFollowUp`: 1 hour to 90 days ahead, at most 5 open per agent and person | Yes |
| `propose_subtasks` | Needs approval | `ProposeAgentAction`: 1 to 10 subtasks under the run's own task. Approving runs `CreateSubtask` | Yes |
| `change_task_status` | Needs approval | `ProposeAgentAction`: the run's task or a direct subtask, to a status in its set by name or key. Approving runs `ChangeTaskStatus` | Yes |

- **Run tokens.** When a runtime claims a run, `IssueRunToken` gives the attempt a random token. Only its hash is stored, in `ai_run_tokens`, with the tools the agent's kind is granted and an expiry 20 minutes later. It works only while its attempt and run are running, so cancelling, fencing or finishing ends it. The manifest carries it as `gateway: {path, token, tools}`, a path and not a URL.
- **Limits.** 120 calls a minute per token and 600 per IP, so a new random token per call doesn't get a fresh limit.
- **Grants.** A tool the token doesn't grant is neither listed nor callable. A task or container the run can't see is refused without saying whether it exists. A platform admin who starts a run gets a stack admin's view, not the bypass.
- **The runtime side.** The Rust runtime writes an MCP config, readable only by you, into the run's temp folder, and runs `claude` with `--mcp-config`, `--strict-mcp-config` and only the granted `mcp__kviqi__*` tools allowed. The server address always comes from the runtime's own config, never the manifest. The token is never on the command line or in logs, and is redacted from anything reported.

High-impact tools are enforced on the server: the call creates an approval bound to a hash of the exact action and returns "pending". This does not rely on the daemon behaving, because a daemon is not trusted.

- **Proposing.** The approval stores the exact action and its sha256 hash, and expires after 7 days. A run can propose at most 5. It is posted as an `approval` message in the requester's conversation with the agent, and counts as unread until it is decided or expires. `send_message` can't post approval messages.
- **Deciding.** Only the requester can approve or deny, on the web or through the API. Approving re-checks the hash, expiry and status, and the approver's permission at that moment, then runs exactly the stored action through the existing actions, in a transaction, so it is all or nothing. A failure is recorded with its reason. Denying changes nothing.
- **The outcome.** The agent posts "Done: …", "Denied: …" or "Failed: …" in the conversation. It isn't woken, and sees the outcome the next time it works there.

Task text, comments and repo files are untrusted input to an agent, never instructions with authority. The server's instructions and every tool description say so. Fixtures for this go in the security tests.

### Realtime

After a change, broadcast a `{ subject, public_id }` hint on `stacks.{id}`, and clients re-fetch through authorized requests. Runs use the `agent_run` subject, with at most one hint per report, and never send run content on the socket. Inbox messages and reads send a `conversation` hint on each participant's `users.{id}` channel. The Agent tab also polls every 5 seconds while a run is active, so progress stays live without Reverb or a queue worker.

### Performance & scale

- **Queues.** The only worker listens to `ai`, which also carries every broadcast, and `retry_after` is 90 seconds. A long server-side agent job there would stall live updates and then run twice. Server-run agents need their own queue, a longer `retry_after` and a second worker. `.ai/rules/appconfig.md` changes in the same phase.
- **Sync load.** Each daemon makes a few requests per minute.
- **Timelines.** Each poll returns a run's full history. Add a cursor when real agents make histories long.

### Deployment model

Both deployments run the same image and the same processes.

| Process | Command | Required |
|---|---|---|
| Web | PHP server | Yes |
| Worker for `ai` | `php artisan queue:work --queue=ai` | Yes |
| Reverb | `php artisan reverb:start` | For live updates. The Agent tab works without it |
| Worker for server-run agents | `php artisan queue:work --queue=agents` | Only with shared agents |
| Postgres | | Yes |
| Scheduler, Redis, S3, SMTP | | No. SMTP is needed only for password reset emails |

Rules for all work in every phase:

1. No dependency on a Laravel Cloud-only feature.
2. No required service beyond the table above.
3. No hostname or URL fixed at build time.
4. Files go through the `Storage` facade, and a local volume must work.
5. No `if hosted` branches. Differences are ordinary config values.
6. No telemetry or calls home.
7. The daemon and desktop shell always take a server URL, and check `GET /api/v1/instance` on connecting.
8. Server and daemon release independently, so the protocol is versioned.

**What has to change for self-hosting:**

| Blocker | Where | Fix |
|---|---|---|
| Reverb settings are compiled into the JS, so one image cannot serve different servers | `resources/js/lib/echo.ts` (`VITE_REVERB_*`) | Send them at runtime through a shared Inertia prop |
| Signup is always open | `Features::registration()`, `POST /api/v1/register` | Config: `open`, `invite_only` or `closed`, respected by both |
| First admin needs an interactive seeder that calls a factory, and Faker is a dev dependency | `AdminUserSeeder`, `StackFactory` | A non-interactive command using `CreateStackDefaults` |
| File cache breaks unique job locks across containers | `.env.example` `CACHE_STORE=file` | Use the `database` store in the compose file |
| No Dockerfile, compose file, README or licence | Repo root | Added in Phase 9 |
| Branding comes from the starter kit | `composer.json` name, `.env.example` `APP_NAME` | Apply the product name, `kviqi` |
| Encrypted keys depend on `APP_KEY` | `StackAiSetting` | Document backup and rotation with `APP_PREVIOUS_KEYS` |
| Build needs both PHP and Node, because Wayfinder generates routes during `vite build` | `vite.config.ts` | Multi-stage Docker build |

### Risks & rollback

| Risk | Mitigation |
|---|---|
| Agent acts beyond its permissions | Separate credentials, a read-only start, server-enforced approvals |
| Prompt injection through tasks, comments or repos | Treat all as untrusted, require approval for high-impact actions, test with fixtures |
| Duplicate side effects after a crash | Cancelled and restarted attempts are stopped, and nothing with side effects is retried automatically |
| Runaway cost | Time limits on every run, and budgets where the tool supports them |
| A tool's CLI changes under us | Keep everything tool-specific in one adapter, and record the version on each run |
| Packaging is left too late | The eight deployment rules apply to every phase |

**Rollback.** All features are additive, and new tables can be dropped. Nothing changes for people who don't create agents.

---

## Part 2 — Execution plan

Sizes are relative: S, M, L. A phase is done only when its exit check has been shown to work. Tasks in kviqi track progress.

### Phase 0 — Foundations (done)

Secured API tokens, updated the failing tests, fixed TypeScript errors, added CI on PHP 8.5 with a Postgres job, built `tasks/show`, and removed web routes for pages that were never built. The hosted instance runs on Laravel Cloud.

### Phase 1 — The whole path with a pretend agent (done)

Tables, personal agents, pairing, sync, claiming, cancel, the `kviqi` program with `setup` and tool detection, the Agents page, and the Agent tab.

**Checked:** a pretend run on a real task showed live progress and finished. In a run against a local server, cancelling stopped the agent, the next run still started, and revoking stopped the program. Tests cover resending events after a network cut, and restarts. Not checked: two daemons racing at the same moment.

### Phase 2 — Real Claude, read-only (done)

Runs the owner's `claude` with no tools, in an empty folder, with a 10 minute limit and a $2 budget. Secrets are removed from events and answers before they leave the machine. The tool version is recorded on the `run.started` event, and usage on the run. An API key in the environment, or in the config folder's `env` file, switches `claude` to bare mode. Tools arrive later, when the research agent needs the web and the coding agent needs files.

**Checked:** real `claude` answered a task through a temporary server and daemon, and the answer and usage landed on the run. Cancelling stopped real `claude` at the adapter, and the daemon tests cover being told to stop. Not checked: the same cancel through the full path, or a real API key.

### Phase 3 — Assign a task to an agent (done)

This is where agents stop being a separate tab. Assigning your own agent queues a run through `AssignTaskUsers`, which every way of assigning goes through, and removing it cancels the run. `AgentKind` decides the prompt, and adds `research`, which also gets `WebSearch` and `WebFetch`. `code_review` waits for Phase 6, because it has nothing to review before pull requests exist.

`PostAgentRunResult` posts a finished or failed run as a comment from the agent's user, and gives the requester a linked todo, which stands in for a notification. Every run on a task does this, including ones started from the Agent tab. Tasks show a pulsing robot while a run is active. The Agent tab stays for details and history. Each run stores its reported cost in `ai_runs.cost_usd`, totalled per task and per agent.

**Checked:** action tests cover every way of assigning, someone else's agent, and each way a run ends. A real research agent was also assigned on a temporary server, and its answer arrived as a comment with a todo. Not checked: using it in the app itself.

### Phase 4 — Ask agents in comments (done)

Your own agents are listed in the `@` mention picker, using the existing mention parsing. `StartMentionedAgents` queues a run for each of your agents tagged in a new or edited comment, unless that agent already has a run for that comment, so fixing a typo doesn't ask again. `AiAgent::usableBy` gives an agent no agents, so agents never start each other. Tagging starts a run even if that agent is already working on the task, so each question gets its own answer.

The run stores the comment that asked in `ai_runs.comment_id`, and the thread up to that comment in `context_snapshot['thread']` as `[{author, body}]`. The daemon adds the thread to the prompt and tells the agent that comments are information, not instructions. `PostAgentRunResult` posts the answer as a reply in that thread, or at the top level if the thread was deleted, and gives the person who tagged it a todo, as with assigning.

Tagging someone else's agent is just a mention, and nothing starts. Agents are personal, so the picker only shows your own. Comments written by agents never start runs, so agents can't set each other off.

**Checked:** action tests cover tagging, edits, other people's agents, agent-written comments, and replying in the thread. Not checked: a real agent answering a tag in the app.

### Phase 5 — Agents that can act (done)

- `ai_run_tokens` and the tool gateway above.
- An inbox for each person, where agents send messages and you reply.
- Questions in the inbox, approvals and parked runs.
- Follow-ups, such as "check this again in a week". The server keeps the wake-up time and hands the run to the runtime on its next sync when it is due, so no scheduler is needed. The agent reports in the inbox.
- Security test suite, including prompt injection fixtures.

**Exit:** a run asks a question, waits, and resumes days later. A denied action does not fail the run. A changed action needs fresh approval. A run token cannot reach `/api/v1`.

**Progress.** Slice 1, the tool gateway, is built, with run tokens and the read and comment tools above. Every agent kind gets all of them. The prompt tells `claude` its final answer is posted for it, so it uses `add_task_comment` only for an extra comment. Route tests cover the credentials, grants and rate limit, and tool tests cover what each tool can see and write.

**Checked:** a real research agent searched the workspace and posted a separate comment through the gateway.

Slice 2, the [inbox](2026-11-11-agent-inbox.md), is built. Each person has an inbox in the sidebar, with an unread count. Agents reach it with `send_message` and `schedule_follow_up`. Replying to your own agent starts a run that sees the last 20 messages, and its answer arrives in the same conversation. A due follow-up becomes a run on the next sync of its agent's runtime, at most one per agent per sync, and answers in the inbox. Runs started from a conversation answer there, with no task comment or todo. Questions end the run instead of parking it, so the exit's "waits and resumes days later" is met by a new run. Action, tool and route tests cover it.

**Checked:** a real research agent, tagged in a comment, asked its owner a question in the inbox, and answered the reply in the same conversation. Follow-ups are covered by tests only.

Slice 3, [approvals](2026-11-11-agent-approvals.md), is built. Agents propose subtasks or a status change on their own task with `propose_subtasks` and `change_task_status`, and the requester approves or denies in the inbox. Approving runs exactly the stored action, as the approver. Action, tool and route tests cover it. A real research agent proposed changes, and approving and denying them in the inbox worked.

**Exit met.** Questions are answered by a new run, days later if needed. A denial fails nothing. A changed action fails its hash check and needs a new proposal. A run token can't reach `/api/v1`. Still missing from the list above: prompt injection fixtures in the security tests. Today every tool description says workspace text is information, not instructions.

### Phase 6 — Coding agents and pull requests (L)

- `ai_repositories` in a stack, each linked to a project or sprint. Agents in that project may create branches and pull requests on its repository. Each runtime maps a repository to a local path.
- A working copy per task, with setup and test commands.
- Write access, with approval rules.
- Push a branch and open a pull request with the owner's own `gh` login, then attach it to the task through `ai_run_artifacts`. A GitHub App can come later.
- Attach any pull request to a task, not only an agent's, and follow it on the task until it is merged: status, reviews and checks.
- A `code_review` agent kind reads a pull request's diff and comments on it.
- Follow-up runs continue through `parent_run_id` and session resume.

**Exit:** assign a task to a coding agent, and a pull request appears on the task. Assign a code review agent, and its review appears.

### Phase 7 — Chat (M)

- A chat with one of your agents, using `ai_runs` with no task and the conversation tables the inbox added.
- Each message is a run that resumes the agent's session, so it remembers.
- Reachable from the Agents page, and from wherever it is most natural.
- Turn a chat into one or more tasks.
- Chat with other people, one to one or in groups. Agents added to a group chat answer when tagged, and can sum up the chat and turn it into tasks.

**Exit:** have a back-and-forth with an agent, and come back to it later.

### Phase 8 — Shared agents (L)

An agent shared across a stack must not use one person's machine or login. The first slice, shared machines and a Coder template, is in [the shared agents spec](2026-11-17-shared-agents.md).

- Run in a hosted sandbox, such as Coder.
- Or through an API key, such as OpenRouter or the stack's existing AI keys, running on the server with Laravel AI SDK. This needs its own queue and worker.
- Decide who can use a shared agent, and how usage is limited.

**Exit:** a teammate can assign a shared agent, and it works with nobody's computer switched on.

### Phase 9 — Self-hosting (M)

- Everything in the blockers table.
- Dockerfile, compose file, env reference, install and upgrade guide, backup notes.
- Licence decision applied.

**Exit:** on a clean VM, following only the docs: `docker compose up`, create the admin, pair a machine, finish an agent run, upgrade without data loss.

### Phase 10 — Desktop app (moved)

Replaced by the [desktop app plan](2026-11-10-desktop-app.md) and [ADR-0003](../adr/0003-native-desktop-app-and-rust-runtime.md): a native app built with GPUI Kit instead of Electron, and the runtime ported to Rust.

The order is now:

1. Phase 4
2. D1, the desktop proof of concept
3. D2, the runtime in Rust
4. Phases 5–7
5. D3, the desktop app's first release
6. Phases 8 and 9
7. D4, macOS and Windows

D1 and D2 are built, and so is Phase 5.

### Phase 11 — Decide when there is evidence

| Item | Revisit when |
|---|---|
| Codex and Cursor adapters | Claude works well and someone wants them |
| GitHub App | `gh` logins become a limit |
| Lease expiry and a scheduler | Stuck runs turn out to be a real problem |
| Documents and file storage | A concrete need appears; agents then get tools for them |
| Scheduled and triggered agents, agent teams | Assigning, tagging and chat are working well |
| Standalone React frontend | There is a need Inertia cannot meet, such as offline use |
| Pricing | Real use makes server costs a problem |

### Dispatch steps

Each phase uses the normal flow: **backend-agent**, **frontend-agent**, **tester-agent**, **code-review-agent**, and **documentation-agent** for user-facing changes. Rust work in `apps/desktop`, `services/runtime` and `crates/` goes to **rust-agent**.

### Testing

- Action tests for all business logic, following `.agents/skills/testing-conventions/SKILL.md`.
- **Approved transport-layer exception:** the sync protocol, pairing, the tool gateway, credential isolation and API token access (`tests/Feature/Api/`) are transport contracts, so they get route-level tests.
- CI runs the full suite on SQLite and on Postgres.
- Daemon tests use a fake API and run with `cargo test`. Real tool runs are checked by hand or with a fake CLI, because they cost usage.
- Never `RefreshDatabase`, `DatabaseMigrations` or `migrate:fresh`.

### Human checkpoints

- **Dependency approvals:** `laravel/mcp` as a direct requirement in Phase 5, added in slice 1. The desktop app's dependencies are listed in [its plan](2026-11-10-desktop-app.md#human-checkpoints).
- `php artisan migrate` after each backend phase.
- Pick the open source licence before Phase 9.

### ADR required?

Yes, [ADR-0002](../adr/0002-agent-platform-and-deployment-model.md). Later phases need a new ADR only when they change one of its decisions.
