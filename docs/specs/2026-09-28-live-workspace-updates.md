# Spec: Live workspace updates (Laravel Reverb)

**Date:** 2026-09-28
**Author:** MKF
**Status:** Superseded
**Scope:** Full-stack

> **Superseded:** the shipped design is [Realtime workspace sync](2026-09-28-realtime-workspace-sync.md).

---

## Part 1 — Requirements

### Problem & goal

Changes only show up after a reload or a local Inertia response, so a teammate's screen stays stale. The app is hosted on Laravel Cloud, which runs Laravel Reverb. People should see shared work and their own personal data update on every open screen without refreshing.

Stay on Inertia React. Do not move to TanStack Start. Websockets are a transport, not a reason to replace the app.

**Decision.** Broadcast a small signal after each successful mutation. The other session applies it by reloading only the Inertia props that display that data. That covers every current screen with one pattern, and the reload still goes through the existing actions and policies.

Do not put full task or comment payloads on a stack-wide channel. Containers are not visible to every stack member (`ContainerPolicy`, `TaskPolicy`). A stack channel with bodies would leak private work.

### In scope

- `laravel/reverb` on the backend, Laravel Echo + `pusher-js` on the frontend, talking the Pusher protocol to Reverb.
- Session-authenticated private channel `user.{id}` for the signed-in user. One subscription from the authenticated app layout.
- After every successful mutation below, queue a broadcast (`ShouldBroadcast`) to each user who is allowed to **view** that subject. Exclude the socket that caused the change (`toOthers()` / `X-Socket-ID`) so the saver's current tab is not reloaded out from under them. Their other tabs and devices still receive it.
- Signal payload only: `kind`, `public_id`, optional `container_public_id`. No titles, comments, secrets, or tokens.
- Client, on signal: `router.reload({ only })` for the shared props and the current page props that this kind affects. No full document reload.
- Shared props always considered: `sidebar` (containers, status sets), `next_todo`.
- Pages and the data on them:
  - **Dashboard** — assigned tasks, container time chart, personal todos card, standup card. Quote of the day stays local.
  - **Personal todos** — todos page, todos sheet, breadcrumb next-todo. Owner's screens only.
  - **Container task list and task sheet** — task fields, status, order, assignees, subtasks, secondary containers, comments, reactions.
  - **Sidebar** — container names, membership, sprint grouping.
  - **Status sets**
  - **Sprint series**
  - **Teams, stack members, invites**
  - **Search** — if that page is open, reload its results.
- Web and API controllers already share actions. Broadcasting happens inside those actions (or one helper they all call), so both transports notify the UI.
- `.env.example` only for new keys. The human copies values into `.env` and into Laravel Cloud. Do not read or write `.env`.

### Out of scope

- TanStack Start, or any second client store that mirrors the database.
- Presence, cursors, typing indicators, and "who is viewing".
- Auth screens, welcome, onboarding chrome, profile, password, two-factor, API token values, appearance, and interface preferences.
- Stack AI settings (provider, model, API key). Never broadcast secrets.
- Quote of the day.
- Conflict UI beyond last-write-wins. A later save replaces what other screens show.
- Rewriting lists to patch rows in memory. Partial Inertia reload is the update mechanism.

### Acceptance criteria

- [ ] With two browsers in the same container, creating, editing, moving, reordering, or deleting a task in one updates the other's open task list and open sheet without a manual refresh.
- [ ] A comment, edit, delete, or reaction on that task updates the other browser's comment rail the same way.
- [ ] A user who cannot view the container never receives that task or comment signal.
- [ ] Creating, editing, completing, reopening, or deleting a personal todo updates that user's other open session (todos page, sheet, dashboard todos card, next-todo) and does not notify anyone else.
- [ ] Dashboard assigned tasks, time chart, and standup update on the other session when the underlying task or standup changes.
- [ ] Sidebar container list updates when a visible container is created, renamed, or removed.
- [ ] Status set, sprint series, team, and invite changes update an open screen that shows them.
- [ ] The browser that saved does not reload its focused field because of its own echo. A second tab of the same user does update.
- [ ] Signal payloads contain no comment body, task title, AI key, or API token.
- [ ] Existing HTTP behavior is unchanged when Reverb is down or `BROADCAST_CONNECTION=log`: saves still succeed.

### Access model

- **Routes:** authenticated. `POST /broadcasting/auth` stays the Laravel default, session cookie, same `auth` middleware as the app. Default-deny.
- **Authentication:** session for the Inertia UI and for channel auth. Sanctum API mutations do not open a socket; they still trigger the same broadcast so open web sessions update.
- **Authorization:** channel `user.{id}` may be joined only by that user. Recipients of a signal are chosen with the existing view rules, not a new permission:
  - Todos and standup notes: owning user only.
  - Tasks and comments: users who pass `TaskPolicy::view` (container members, plus stack admins in that stack).
  - Containers: users who pass `ContainerPolicy::view`.
  - Status sets, teams, sprint series, stack invites: users in that stack.
- **Data sensitivity:** AI keys, passwords, personal access token secrets, and mail credentials never appear on a signal. Excluded fields: all of those. The signal has no free-text content.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `WorkspaceChangeData` | output (websocket) | `app/Actions/Workspace/Data/` | `kind`, `public_id`, `container_public_id` (nullable). `#[TypeScript]`. Not an HTTP body. |

- Sensitive fields excluded: AI API key, token secrets, passwords, comment/task bodies (omit them; do not add a redacted field).
- Existing `JsonResource` / `FormRequest` to remove: none.
- No new write-side Data class. Existing action inputs stay as they are.

`kind` is a backed enum `WorkspaceChangeKind` in `app/Enums/`: `task`, `comment`, `todo`, `container`, `status-set`, `sprint-series`, `team`, `stack-member`, `standup`. One kind per subject family is enough; the client reloads the props for that family. Deletes use the same kind plus the public id.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/Workspace/BroadcastWorkspaceChange.php` | none | none | Called at the end of each mutating action below, after the DB write commits. Not a new HTTP endpoint. |

- Transport exceptions: this action is internal. Both web and API mutating actions call it. No new public route.
- Channel authorization is `routes/channels.php` for `user.{id}`.
- Do not add a parallel "live" REST endpoint. Screens keep using the controllers they already have; the socket only triggers `router.reload`.

Mutating actions that must call `BroadcastWorkspaceChange` (existing classes, no new behavior inside them beyond the call):

- Task: create, update, delete, sync assignees, change status, reorder, move container, promote from backlog, move parent, promote, create/reorder subtask, sync subtask status, attach/detach secondary container, change secondary status, reorder secondary placement.
- Task comment: create, update, delete, react. Creating a todo from a comment also emits `todo` to the owner.
- Todo: create, update, delete, complete, reopen.
- Container: create, update, delete, sync users.
- Status set and status: create, update, delete.
- Sprint series: create, update, delete, next sprint, carry over.
- Team: create, update, delete.
- Stack invite: create, destroy, accept.
- Standup: the action that stores a standup note, including when a queued job marks it completed or failed (broadcast then, so the dashboard updates when the note is actually ready).

### Database & migrations

- New tables/columns/indexes: none.
- FK cascade behavior: n/a.
- Unique constraints: n/a.
- Expected row growth (12 months): n/a. Signals are not stored.
- Destructive migrations: none.

### Performance & scale

- Recipient query for a task or container: one query for container members plus stack admins in that stack. Do not load every stack user and authorize in PHP.
- A workspace is a team, not a public feed. Fan-out to those recipients on `user.{id}` is the intended cost.
- Broadcasts implement `ShouldBroadcast` (queued on the default queue). `QUEUE_CONNECTION` is already `database`. The HTTP save must not wait on Reverb.
- Multi-table writes stay inside the transactions those actions already use. Broadcast **after** commit, not inside the transaction.
- No new cache.

### Risks & rollback

- **Leak.** A stack-wide channel or a fat payload would show another member's container. Mitigation: user channel plus the existing view rules, and a payload with no content. Tester covers "non-member receives nothing".
- **Stale queue.** If the queue worker is not running, signals sit in `jobs` and screens stay stale until the worker runs. Saves still succeed. Laravel Cloud must run a worker. Locally, `queue:listen` has to be up when testing live updates.
- **Focused input.** A partial reload must not wipe text the user is typing. The frontend keeps local input state and must not copy a reloaded prop into a focused field.
- **Rollback.** Set `BROADCAST_CONNECTION=log` (the current example default). Remove the Echo subscription. No migration to undo.

**Challenge.** Full-document websocket state (or TanStack Start) would mean a second copy of every list. Partial reload reuses the actions that already enforce visibility. Per-container channels were the other option; one user channel is simpler for the client and still private, because the server picks recipients.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — Install broadcasting only after the human checkpoint below. `php artisan install:broadcasting --reverb` (or the current Laravel 13 equivalent). Add Reverb keys to `.env.example` only. Add `WorkspaceChangeKind`, `WorkspaceChangeData`, `BroadcastWorkspaceChange`, and `routes/channels.php` authorization. Call the broadcaster from the mutating actions listed above, after commit, `toOthers()`. Standup job broadcasts when the note finishes. Do not change action inputs or HTTP responses.
2. **frontend-agent** — Echo client aimed at Reverb using `VITE_REVERB_*`. Subscribe to `user.{id}` in the authenticated layout. Map `kind` to `router.reload({ only })` for `sidebar`, `next_todo`, and the current page props (dashboard `stats` + `standup`, container tasks, task sheet comments, todos, status sets, sprint series, teams, stack members, search). Leave quote of the day, appearance, and settings forms alone. Do not clobber a focused field.
3. **tester-agent** — Action tests for `BroadcastWorkspaceChange`: container member and stack admin are recipients of a task change; a non-member in the same stack is not; a todo goes only to its owner; payload has no body text. Use `Event::fake` / `Broadcast::fake`. No `RefreshDatabase`. No HTTP tests.
4. **code-review-agent** — mandatory gate. Reject stack-wide content payloads, broadcasts from controllers that skip the action, and secrets on the wire.
5. **documentation-agent** — short feature note: live updates, Reverb on Laravel Cloud, queue worker required, which screens update. No ADR file beyond the decision already in this spec.

### Human checkpoints

- Approve new dependencies before install: `laravel/reverb` (PHP), `laravel-echo` and `pusher-js` (npm).
- Copy new keys from `.env.example` into `.env`. Set the real Reverb app id, key, secret, host, port, and scheme in Laravel Cloud. Do not ask the agent to open `.env`.
- Run a queue worker in each environment or signals will not leave the `jobs` table.
- `php artisan reverb:start` is for local only. Laravel Cloud runs Reverb; do not add a local serve process to deployment.

### Frontend dependencies (backend-only specs)

`WorkspaceChangeData` and `WorkspaceChangeKind` via the generated TypeScript types. Echo reads `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME`.

### ADR required?

No separate ADR. The decision (Reverb + private user channel + Inertia partial reload, not TanStack Start, not a stack-wide content channel) is recorded in Part 1.
