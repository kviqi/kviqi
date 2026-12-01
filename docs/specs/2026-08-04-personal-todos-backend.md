# Spec: Personal todos (backend only)

**Date:** 2026-08-04
**Author:** MKF
**Status:** Implemented
**Scope:** Backend-only

> **Note:** mentions of a TanStack Start client below are historical. See [ADR-0002](../adr/0002-agent-platform-and-deployment-model.md).

---

## Part 1 — Requirements

### Problem & goal

Users need a **personal inbox** of work that sits above shared containers: quick standalone todos, timed self-reminders, and personal overlays on shared tasks (private deadline / description / scheduling) without changing the shared task for everyone else.

This backend ships the data model, actions, web + API routes, and tests so a later TanStack Start / Inertia UI can render the list and quick actions.

### In scope

- Per-user personal todos (owner-scoped).
- Standalone todos: title, description, deadline, todo date, remind_at.
- Task-linked todos: same personal fields + reference to an existing container task the user can view.
- Complete / incomplete lifecycle (`completed_at`); default list excludes completed; optional `include_completed`.
- Snooze via `remind_at`: default list hides items until remind time; optional `include_snoozed`.
- List sorting: `deadline` (default), `created_at_asc`, `created_at_desc`.
- CRUD + complete + create-from-task quick path on **web and API** (same actions).
- `TodoPolicy` (owner-only) + task view check when linking a task.
- Action tests for all new actions.

### Out of scope

- Task comments / comment-linked todos (no comments domain yet).
- Custom drag-and-drop order / sticky sort_order.
- Navigation pin (“always first” in `/api/v1/navigation` or Inertia sidebar) — frontend may hardcode a link; follow-up later.
- Status sets / kanban, assignees, stakeholders, subtasks, secondary placements, sprint points, series promote.
- Sharing a todo list with other users.
- Frontend UI (Inertia or TanStack Start pages/modals/sheets).
- Push/email notification delivery when `remind_at` arrives (list visibility only in v1).
- Reopening history/analytics beyond storing `completed_at`.

### Acceptance criteria

- [ ] Authenticated stack user can create a standalone todo with title and optional description, deadline, todo_date, remind_at.
- [ ] Authenticated stack user can create a todo linked to a viewable task; personal fields do not mutate the shared task.
- [ ] Duplicate link of the same task for the same user is rejected (unique per user+task).
- [ ] Default list returns only the current user’s open todos that are not snoozed (`remind_at` null or `<= now`), sorted by deadline ASC (nulls last) then `created_at` ASC.
- [ ] `include_completed=true` includes completed todos; `include_snoozed=true` includes future `remind_at` items.
- [ ] `sort=created_at_asc|created_at_desc` overrides default deadline sort.
- [ ] User can mark a todo completed (sets `completed_at`); completed items leave the default list.
- [ ] User can update personal fields and set/clear `remind_at`.
- [ ] User cannot read/update/complete another user’s todos.
- [ ] Linking a task the user cannot view fails authorization/validation.
- [ ] Web and API expose the same capabilities via shared actions.
- [ ] Action tests cover create, list filters/sorts, complete, update, create-from-task, ownership, and task-link uniqueness.

### Access model

- **Routes:** authenticated only (default-deny).
- **Authentication:** session (Inertia/web: `auth`, `verified`, `has.stack`) and Sanctum token (API: `auth:sanctum`, `has.stack`).
- **Authorization:** `TodoPolicy` — only the owning user. Platform admins may bypass via existing `Gate::before` if present. Creating/updating a task link additionally requires `TaskPolicy::view` on the target task. No new Spatie permission strings.
- **Data sensitivity:** title/description are personal; never expose another user’s todos. Exclude internal numeric ids from public Data where the rest of the API uses `public_id`.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `TodoData` | output | `app/Actions/Todo/Data/` | `#[TypeScript]`; list + show payload |
| `CreateTodoData` | input | `app/Actions/Todo/Data/` | standalone or optional `task_public_id` |
| `UpdateTodoData` | input | `app/Actions/Todo/Data/` | partial personal fields + remind_at |
| `CompleteTodoData` | input | `app/Actions/Todo/Data/` | optional; may be empty body if complete is parameterless |
| `ListTodosData` | input (query) | `app/Actions/Todo/Data/` | `include_completed`, `include_snoozed`, `sort` |
| `TodoTaskSummaryData` | nested output | `app/Actions/Todo/Data/` | lean task snapshot when linked (`public_id`, `title`, main container name/id) |

**`TodoData` fields (proposed):**

- `public_id: string`
- `title: string`
- `description: string|null`
- `deadline: string|null` — date `Y-m-d`
- `todo_date: string|null` — date `Y-m-d`
- `remind_at: string|null` — ISO8601 datetime
- `completed_at: string|null` — ISO8601 datetime
- `is_completed: bool` — derived
- `is_snoozed: bool` — derived (`remind_at` in the future)
- `task: TodoTaskSummaryData|null`
- `created_at: string`
- `updated_at: string`

**Semantics:**

| Field | Meaning |
|---|---|
| `todo_date` | Day the user plans to work on it |
| `deadline` | Day it should be done by |
| `remind_at` | Hide from default list until this instant |

- Sensitive fields excluded: internal `id`, `user_id`, `task_id`
- Existing `JsonResource` / `FormRequest` to remove: none

**Frontend dependency:** all `#[TypeScript]` Data classes above.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `Todo/ListTodos` | `GET /todos` → `Web/TodoController@index` | `GET /api/v1/todos` → `Api/TodoController@index` | query via `ListTodosData` |
| `Todo/GetTodo` | `GET /todos/{todo}` → `show` | `GET /api/v1/todos/{todo}` → `show` | |
| `Todo/CreateTodo` | `POST /todos` → `store` | `POST /api/v1/todos` → `store` | optional `task_public_id` for task-linked |
| `Todo/UpdateTodo` | `PUT /todos/{todo}` → `update` | `PUT /api/v1/todos/{todo}` → `update` | set/clear remind_at, dates, title, description; changing `task_public_id` allowed only if uniqueness holds |
| `Todo/CompleteTodo` | `POST /todos/{todo}/complete` → `complete` | `POST /api/v1/todos/{todo}/complete` → `complete` | sets `completed_at` if not already set |
| `Todo/ReopenTodo` | `POST /todos/{todo}/reopen` → `reopen` | `POST /api/v1/todos/{todo}/reopen` → `reopen` | clears `completed_at` (needed so “done” isn’t a dead end) |
| `Todo/DeleteTodo` | `DELETE /todos/{todo}` → `destroy` | `DELETE /api/v1/todos/{todo}` → `destroy` | hard delete personal row only |

- Controllers authorize via policy, then call the action.
- Route model binding: `Todo` by `public_id`, scoped so cross-user ids 404 (same pattern as other stack resources).
- Transport exceptions: **none** — both web and API.

**List defaults:**

- `include_completed=false`
- `include_snoozed=false`
- `sort=deadline` → `ORDER BY deadline IS NULL, deadline ASC, created_at ASC`
- `sort=created_at_asc` → `created_at ASC`
- `sort=created_at_desc` → `created_at DESC`

**Create from task (quick action):** `POST /todos` with `task_public_id` + optional personal fields. Title may default to the task title if omitted when linking.

### Database & migrations

**Table `todos`:**

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `public_id` | char(10) unique | opaque id (match tasks length or shared generator) |
| `user_id` | FK → users | owner; `cascadeOnDelete` |
| `task_id` | FK → tasks nullable | `cascadeOnDelete` (todo goes away if task deleted) |
| `title` | string | required |
| `description` | text nullable | personal overlay / note |
| `deadline` | date nullable | |
| `todo_date` | date nullable | |
| `remind_at` | timestamp nullable | |
| `completed_at` | timestamp nullable | null = open |
| `created_at` / `updated_at` | timestamps | |

**Indexes / constraints:**

- Unique `(user_id, task_id)` where `task_id IS NOT NULL` (partial unique if DB supports; otherwise enforce in action + unique index careful of nulls — MySQL allows multiple nulls in unique).
- Index `(user_id, completed_at)`
- Index `(user_id, deadline)`
- Index `(user_id, remind_at)`
- Index `(user_id, created_at)`

**FK cascade:**

- `user_id` → cascade delete with user
- `task_id` → cascade delete with task

**Expected row growth (12 months):** low thousands per active user worst case; still tiny vs tasks. No partitioning.

**Destructive migrations:** none (additive table only).

### Performance & scale

- List always filtered by `user_id` (indexed) — no full scans.
- Eager-load linked `task.container` (or minimal columns) for `TodoTaskSummaryData` to avoid N+1.
- No multi-table writes beyond single insert/update — no transaction required unless create-from-task needs task lookup + insert (single write after read is fine).
- Queued jobs: **none** (no reminder delivery in v1).
- Caching: **none**.

### Risks & rollback

- **Wrong default filters** → users miss snoozed/completed items or see too much noise — mitigate with explicit query flags and tests.
- **Task link without view check** → data leak of task titles via todo payload — enforce `TaskPolicy::view` in create/update.
- **Cascade delete with task** → personal notes vanish when task deleted — acceptable for v1; document in API.
- **Rollback:** drop `todos` table migration; remove routes/controllers/actions/policy. No data migration from containers.

### Challenge / alternatives

- **Separate `reminders` table vs field:** field on todo is simpler and matches “remind on anything.”
- **Reuse `containers` of type list per user:** rejected — would pull status sets, membership, board UI; user asked for scraped-down personal inbox.
- **Custom order now:** deferred; sort query covers switching views without sticky order storage.
- **Navigation pin now:** deferred; not required for headless clients that route to `/todos` directly.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — migration + `Todo` model/factory; Data classes; actions (`ListTodos`, `GetTodo`, `CreateTodo`, `UpdateTodo`, `CompleteTodo`, `ReopenTodo`, `DeleteTodo`); `TodoPolicy` + registration; Web + Api `TodoController`; routes in `web.php` / `api.php`; run Pint; run `typescript:transform`.
2. **frontend-agent** — n/a (backend-only).
3. **tester-agent** — `tests/Feature/Actions/Todo/*Test.php` for each action (filters, sorts, ownership, task link uniqueness, view gate on link).
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip (no user-facing docs unless OpenAPI later); ADR not required.

### Human checkpoints

- Run `php artisan migrate` after backend lands.
- Approve frontend follow-up separately for Inertia and/or TanStack Start UI + optional `/navigation` pin.

### Frontend dependencies (backend-only specs)

- Generated TS types: `TodoData`, `TodoTaskSummaryData`, `CreateTodoData`, `UpdateTodoData`, `ListTodosData` (and any complete/reopen empties if typed).
- Routes: `/todos` (web Inertia later) and `/api/v1/todos*` for TanStack Start.
- Optional later: prepend personal-todos entry in `GetNavigation` / Inertia sidebar share.

### ADR required?

no
