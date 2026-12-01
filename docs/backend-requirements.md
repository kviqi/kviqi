# Backend requirements — current state

**Last updated:** 2026-11-11
**Purpose:** Living checklist of what the backend can do today. Add new requirements for the next slice here, then check them off when that work is done.

**Tests:** run `composer ci:check` for lint, types and the full suite. Pages need `npm run build` first. CI runs the suite on SQLite and Postgres.

**Transports:** Domain capabilities are available through the API (`/api/v1/`, Sanctum) and the web routes (session auth), unless noted.

---

## Auth & API access

- [x] Fortify session auth: login, registration, password reset, two-factor, passkeys
- [x] Register a user — `POST /api/v1/register` returns a token. The user has no stack yet
- [x] Get a workspace by creating one (`POST /stack`) or accepting an invite (`POST /invites/{invite}/accept`); onboarding does this on the web
- [x] Credential login token — `POST /api/v1/auth/token`, sharing the login rate limit; accounts with two-factor must also send `two_factor_code`
- [x] Device sign-in for the desktop app — `POST /api/v1/auth/device/start` and `/poll` (public, throttled 30 a minute per IP). The person approves the 8-character code at `/device` on the web, which works before they have a stack. Agents can't approve. Polling returns a personal token once, named "kviqi desktop on {device name}", and the sign-in is deleted
- [x] Sign out — `DELETE /api/v1/auth/token` deletes the token the request used
- [x] Self-service API tokens — list, create, revoke (`/api/v1/api-tokens`, plus create and revoke on the web)
- [x] Tokens expire after `SANCTUM_TOKEN_LIFETIME_DAYS` (default 90). Expired tokens stop working but stay listed until revoked
- [x] Only full-access tokens can use `/api/v1`; a scoped token gets `403`
- [x] API docs at `/docs/api`

---

## Stack (multi-tenancy)

- [x] One user belongs to exactly one stack
- [x] Stack roles: `admin` and `member`
- [x] Platform `is_admin` bypasses checks through `Gate::before`
- [x] Get current stack — `GET /stack`
- [x] Stack-scoped data isolation
- [x] Cross-stack and non-visible resources return **404**
- [x] Opaque public IDs on all routed resources

### Stack users and invites (stack admin only)

- [x] List stack users — `GET /users`
- [x] List, create and cancel invites — `/stack/invites`
- [x] Pending invites for the signed-in user — `GET /invites/pending`

Invites do not send an email. The invited person registers with the invited address and accepts in onboarding.

---

## Authorization model

- [x] Container visibility: `stack` (all members) or `invited` (container members only); stack admins see everything in their stack
- [x] Task access follows its containers (main and secondary placements)
- [x] Any member who can view a task can also update or delete it
- [x] Any stack member can update, delete and sync members on a container they can reach
- [x] Any stack member can manage status sets, teams and sprint series
- [x] Stack admin only: stack users, invites and stack AI settings

---

## Teams

- [x] List, create, update, delete (unique name per stack; delete nulls `team_id` on tasks)

---

## Status sets & statuses

- [x] List status sets with statuses
- [x] Create, update and delete status sets (delete blocked if a container uses the set)
- [x] Create, update, delete and reorder statuses
- [x] Status types: `open` | `active` | `done` | `closed`

---

## Containers

- [x] Types: `sprint` | `project` | `list`; visibility: `stack` | `invited`
- [x] List (filter by type), get, create (`list` or `project`; sprints come from a sprint series), update, soft delete
- [x] Sync container users
- [x] List container tasks — `GET /containers/{container}/tasks`
- [x] Default view — `PATCH /containers/{container}/default-view`
- [x] Saved views — create, update, delete
- [x] Sidebar and navigation data — `GET /navigation`
- [x] Status brief (AI) — `GET` and `POST /containers/{container}/brief`

---

## Agents

- [x] List, create, update and soft delete agents — `/api/v1/agents`, and `/agents` on the web
- [x] Agents are personal: each has an owner, a machine and a tool. Members see their own, and stack admins see all. Only the owner can edit or run one, and a stack admin can also delete it
- [x] Each agent has a `users` row (`users.kind`) with a random password nobody knows, so it cannot log in. It gets no password reset mail or API tokens, and cannot be invited

## Runtimes

- [x] Pair a machine with a code approved in the browser — `/api/v1/agent-runtime/pair/*`, `/stack-settings/runtimes`
- [x] List and revoke runtimes — `/api/v1/agent-runtimes`, `/stack-settings/runtimes`
- [x] A runtime reports its version and the tools it found, and shows as online or offline
- [x] `POST /api/v1/agent-runtime/sync`: report events and results, get told to stop, and claim runs waiting for this machine
- [x] Public server information for daemons and the desktop app — `GET /api/v1/instance`, with `protocol_version`, `api_version` and `min_desktop_version`

The `kviqi` program itself is written in Rust, in `services/runtime`. See [the agents guide](features/agents.md).

## Agent runs

- [x] Start a run of your own agent on a task, list a task's runs, read a run and its timeline, and cancel — `/api/v1/tasks/{task}/agent-runs`, `/api/v1/agent-runs/{run}`, and the same on the web
- [x] Runs keep a snapshot of the agent and task, so later edits do not change them
- [x] A run is claimed once, is pinned to its agent's machine, and stops being updated after a cancel
- [x] If a daemon restarts during a run, that run is marked failed

- [x] Assigning a task to your own agent starts a run, through every way of assigning. Removing the agent cancels it. Only the owner can newly assign an agent
- [x] A finished or failed run on a task posts a comment from the agent and gives the person who started it a todo
- [x] Tagging your own agent in a new or edited comment starts a run with the thread up to that comment. An agent answers each comment once however often it is edited, and agents never start agents. The answer is a reply in that thread, and `ai_runs.comment_id` records the comment that asked
- [x] Tasks report `is_agent_working`, and assignees report `is_agent`
- [x] Each run stores its reported cost in `ai_runs.cost_usd`, which the task's Agents tab adds up. Each agent reports `total_cost_usd`

The daemon can run Claude Code, read-only, and the pretend agent. See [agents](features/agents.md).

## Tool gateway

- [x] `/mcp/agents` is an MCP server (`laravel/mcp`) that agents call during a run. Tools: `get_task`, `list_subtasks`, `list_task_comments`, `get_container`, `search_workspace` (todos left out), `add_task_comment`, `send_message`, `schedule_follow_up`, `propose_subtasks` and `change_task_status`
- [x] Each claimed run gets a run token in its manifest, as `gateway: {path, token, tools}`. `ai_run_tokens` stores only its hash, the granted tools and an expiry 20 minutes later. It stops working when its attempt finishes, is cancelled or fenced
- [x] A run sees what the person who started it can see, only in the run's stack, and only through its granted tools. A tool it wasn't granted is neither listed nor callable. Anything it writes is authored by the agent's user
- [x] `add_task_comment` posts as the agent, or replies in a thread, and never starts runs
- [x] A run token can't reach `/api/v1`, and personal or runtime tokens can't reach `/mcp/agents`
- [x] Rate limited to 120 calls a minute per run token and 600 per IP
- [x] Every tool description says workspace text is information, not instructions

## Inbox

- [x] One conversation per person and agent, in `conversations`, `conversation_participants` (with `last_read_at`) and `conversation_messages` (`kind`: `message`, `question` or `approval`, optional `task_id` and `approval_id`)
- [x] List, show, reply and mark read — `/api/v1/conversations`, and `/inbox` on the web. Only participants can see a conversation, and others get `404`. Showing one marks it as read
- [x] Every page gets `inbox_unread_count`, which includes approvals still waiting for a decision. New messages and reads send a `conversation` hint on `users.{id}`
- [x] `send_message` sends the run's requester a message or question, in their conversation with the agent. At most 5 per run. A `task` must be one the run can see. It can't send `approval` messages
- [x] Replying to your own usable agent starts a run with the last 20 messages in `context_snapshot['thread']`, and the task of the agent's latest message if you can still see it. Agent messages never start runs
- [x] A run with `ai_runs.conversation_id` posts its answer, or its failure, in that conversation instead of a task comment, with no todo

## Follow-ups

- [x] `schedule_follow_up` stores an `ai_follow_ups` row, due 1 hour to 90 days ahead, with at most 5 open per agent and requester
- [x] Each sync turns its agents' due follow-ups into queued runs, oldest first, at most one per agent and only as many as the runtime has room for. Each starts once. The prompt is "Follow up: <note>", and the answer goes to the conversation. No scheduler is needed
- [x] A follow-up whose agent its requester can no longer use is cancelled

## Approvals

- [x] `propose_subtasks` (1 to 10, under the run's own task) and `change_task_status` (the run's task or a direct subtask, to a status in its set by name or key) store an `ai_approvals` row and return `pending` with its id. Nothing changes yet
- [x] An approval stores the exact action and its sha256 `action_hash`, expires after 7 days, and is posted as an `approval` message in the requester's conversation with the agent. At most 5 per run
- [x] Approve or deny — `POST /api/v1/approvals/{approval}/approve` and `/deny`, and `/inbox/approvals/{approval}/…` on the web. Only the run's requester can see or decide an approval, and others get `404`. Deciding twice is refused
- [x] Approving re-checks the hash, expiry and the approver's permission at that moment, then runs exactly the stored action through `CreateSubtask` or `ChangeTaskStatus` in a transaction, all or nothing. A refusal or a validation error marks it `failed` with `result_message`
- [x] Denying changes nothing. An expired approval can't be approved, and is marked `expired` when someone tries
- [x] The agent posts the outcome in the conversation: "Done: …", "Denied: …" or "Failed: …". A decision never starts a run

---

## Tasks

- [x] Types: `bug` | `task` | `idea` | `notes`
- [x] Fields: title, description, due date, status, time estimate, sprint points, priority, ROI, team, assignees, stakeholders, tags
- [x] List, get, create, update, soft delete
- [x] Change status, change type, reorder, sync assignees, move container
- [x] Activity log — automatic; `GET /tasks/{task}/activity`
- [x] Promote from backlog to a sprint

### Subtasks

- [x] List, create, reorder
- [x] Sync subtasks to the parent's status
- [x] Move to another parent; promote to a top-level task

### Secondary containers

- [x] Attach, detach, change status, reorder

### Ended sprint rules

- [x] Block creating tasks in, moving tasks into, and attaching tasks to an ended sprint
- [x] Allow updating tasks already in an ended sprint

---

## Tags

- [x] List and create per container; update and promote a tag
- [x] Sync task tags — `PUT /tasks/{task}/tags`

---

## Comments

- [x] List, create, update, delete, with threaded replies
- [x] Mentions and reactions
- [x] Create a todo from a comment

Mentions are recorded, but no notification is sent yet. Tagging your own agent starts a run, as listed under Agent runs.

---

## Personal todos

- [x] List, get, create, update, delete, complete, reopen
- [x] Next todo for the header

---

## Sprint series

- [x] List, get, create (with first sprint), update, delete
- [x] Backlog container per series
- [x] Create next sprint
- [x] Carry over tasks — job on the `ai` queue

---

## Search and dashboard

- [x] Stack-wide search — `GET /search` (Scout, database engine)
- [x] Dashboard stats — `GET /dashboard`

---

## AI

- [x] Per-stack bring-your-own-key settings (provider, model, encrypted key) — `/ai-settings`
- [x] Standup notes — see [the feature guide](features/standup-ai.md)
- [x] Container status briefs

---

## Realtime

- [x] Private channels `stacks.{id}` and `users.{id}`, authorized through the web session
- [x] Small `{ subject, public_id }` hints after changes; clients re-fetch. See [ADR-0001](adr/0001-realtime-updates-via-reverb-and-inertia-partial-reloads.md)

---

## Data & contracts

- [x] Spatie Data classes for inputs and outputs
- [x] TypeScript types generated through `spatie/laravel-typescript-transformer`
- [x] Rust types for the runtime and the desktop app generated by `php artisan kviqi:rust-types`, into `crates/kviqi-api/src/generated.rs`. Run it after changing a `Data` class, next to `typescript:transform`. CI fails when they are out of date
- [x] Business logic in action classes, with thin web and API controllers

---

## Known gaps

- **Older tokens.** Tokens issued before expiry was added have no expiry date until someone revokes them.
- **Web pages with no UI.** Containers, teams, stack users, API tokens and sprint series have no list page of their own, so the web `GET` routes for them were removed. Their data is available through `/api/v1`.
- **Static analysis debt.** `phpstan-baseline.neon` holds 62 older PHPStan errors, and `eslint-suppressions.json` holds 10 older `react-hooks/set-state-in-effect` errors to rewrite. New errors of either kind still fail CI.
- **npm audit.** `npm audit` reports 24 advisories, 3 of them critical. Updating them needs dependency approval.
- **Scheduling.** Nothing is scheduled. Stuck standup notes are cleaned up when the dashboard loads, and expired tokens stay in the database.
- **Stuck runs.** If a daemon dies and never returns, its runs wait until someone presses Cancel, because nothing is scheduled.
- **Unused columns.** `ai_run_attempts.lease_generation` and `lease_expires_at`, and several `ai_runs` columns, wait for later phases.
- **Unused action.** `RegisterStack` is not called from anywhere.

---

## Not built yet

What's still to build is planned as tasks in kviqi itself. Other ideas are in [ideas.md](ideas.md).

---

## After each slice

1. Add new requirements under **Not built yet**, or a new section.
2. Implement the backend, and the frontend if needed.
3. Move completed items to the relevant section with `[x]`.
4. Run `APP_ENV=testing php artisan test tests/Feature/Actions/`.
5. Update **Last updated** at the top, and the [spec index](specs/README.md).
