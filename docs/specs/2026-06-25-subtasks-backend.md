# Spec: Subtasks & Task Moves — Backend-only

**Date:** 2026-06-25
**Author:** MKF
**Status:** Implemented
**Scope:** Backend-only

---

## Part 1 — Requirements

### Problem & goal

Users need to break work into smaller pieces under a parent task without losing the simplicity of the existing task model. A subtask should behave like any other task (same fields, status set, activity log) but live under a parent, with **independent status** from the parent. Users also need explicit moves: promote a subtask to a standalone task, move a task between containers, and re-parent a subtask.

**Example (author):** A project container has parent task “Get Google Ads going” with three subtasks. Management, frontend, and data teams each care about a different subtask. The parent stays on the project board; individual subtasks are **secondarily attached** to team containers **without** the parent being on those boards. Each team sees only their subtask on their list, with JSON showing it is a subtask and who the parent is.

**Who benefits:** anyone planning work in sprints, projects, or lists who wants checklists/decomposition without a separate subtask entity — and teams that need subtasks on their own boards without parent-task noise.

### Design decisions (interrogated)

| Decision | Choice | Rationale |
|---|---|---|
| Subtask storage | Same `tasks` table with nullable `parent_task_id` | “Basically just a normal task”; reuse CRUD, activity, factories |
| Hierarchy depth | **One level only** — only root tasks (`parent_task_id = null`) may have children; subtasks cannot have subtasks | **Intentional:** unlimited nesting deferred indefinitely until needed; avoids cycle/descendant testing complexity now. `parent_task_id` column is forward-compatible for a future slice. |
| Status set | Inherited via **same `container_id` as parent** (not copied) | Status set is a property of the container; subtask statuses must belong to that set |
| Status independence | Subtask `status_id` is fully independent of parent | Parent “In progress”, subtask can be “Open” or “Done”; secondary placement has its own status per container |
| Board visibility (`ListContainerTasks`) | **Query param `include_subtasks`** (default `false`) | `false`: main-container rows = root tasks only (`parent_task_id IS NULL`). `true`: also include subtasks whose **main** `container_id` is this container as flat, independent rows. Secondary-placement rows unchanged (always included). |
| Subtask on other containers | **Reuse secondary placements** (`AttachTaskToContainer`) | Subtask can appear on a team container **without** parent on that container; parent metadata still in payload |
| Container list payload | `ContainerTaskData` includes `is_subtask: bool` and optional `parent: TaskSummaryData` | Frontend can group under parent or render flat while keeping hierarchy visible in JSON |
| Max children | **100** direct subtasks per parent | Enforced in `CreateSubtask` (422) |
| Parent container move | Moving a parent’s main container **cascades** `container_id` (+ status remap) to all subtasks | Subtasks stay under parent; same container invariant |
| Delete parent | Soft-delete parent **cascades** soft-delete to all subtasks | No orphan subtasks |

### In scope (backend only)

- Edit `create_tasks_table` migration in place: `parent_task_id` nullable self-FK.
- `Task` model: `parent()`, `subtasks()` relationships; helpers `isSubtask()`, `isRoot()`.
- Actions under `app/Actions/Task/` + Spatie Data classes with `#[TypeScript]`.
- Policy methods on `TaskPolicy` for subtask operations (same visibility as parent task).
- Web + API controllers calling the **same** actions.
- Update `TaskData`, `ContainerTaskData`, `ChangeTaskStatusData`.
- Update `ListContainerTasks`: `include_subtasks` query param + parent metadata on rows.
- Update `DeleteTask` to cascade soft-delete subtasks.
- Update `UpdateTask` / new move action: parent container move cascades to subtasks.
- New `TaskActivityEvent` values + manual logging where Eloquent hooks are insufficient.
- Factories; tester-agent writes action tests in `tests/Feature/Actions/Task/`.

### Out of scope

- **Frontend** (`resources/js/`) — nested UI, checkboxes, drag-drop under parent (flagged below).
- **Unlimited / multi-level nesting** — explicitly not building now (author decision 2026-06-25). Do not implement descendant walks, depth limits, or recursive cascade tests. Enforce flat parent→child only via `CreateSubtask` / `MoveSubtaskToParent` guards.
- Auto-sync subtask status when parent changes (only **on-demand** via flag or dedicated action).
- Changing subtask **main** `container_id` independently of parent (use secondary placement or promote first).
- `spatie/laravel-permission` — existing task visibility rules apply.

### Acceptance criteria

**Subtasks — CRUD & listing**

- [ ] Root task can have up to 100 subtasks; 101st create returns 422.
- [ ] `CreateSubtask` creates a normal task row with `parent_task_id` set, `container_id` copied from parent, default status = first `open` in container set (same as `CreateTask`).
- [ ] Subtask `status_id` can differ from parent; changing parent status does **not** change subtasks unless explicitly requested.
- [ ] `ListSubtasks` returns direct children of a task, ordered by `sort_order` then `id`.
- [ ] `GetTask` / `TaskData` includes `subtasks_count`, `is_subtask`, and optional `parent` summary (`TaskSummaryData`) when loaded.
- [ ] `ListContainerTasks` accepts `include_subtasks` (bool, default `false`):
  - `false`: main-container rows = root tasks only.
  - `true`: main-container rows include subtasks (flat list, full task rows, not nested).
- [ ] Every `ContainerTaskData` row includes `is_subtask` and `parent?` when the task has `parent_task_id`.
- [ ] Subtask can be **secondarily attached** to another container via existing `AttachTaskToContainer`; parent task **not** required on that container.
- [ ] Secondary row for a subtask shows correct `viewed_status` for that container and `parent` metadata in JSON.

**Status sync**

- [ ] `SyncSubtasksToParentStatus` sets every direct subtask’s status to the parent’s current `status_id` (with per-subtask activity logging).
- [ ] `ChangeTaskStatus` accepts optional `sync_subtasks: bool` (default `false`); when `true`, behaves like sync after updating parent.
- [ ] Sync skips nothing when subtask already matches (no-op update OK); invalid statuses impossible (same status set).

**Moves**

- [ ] `PromoteSubtaskToParent` clears `parent_task_id` — subtask becomes a root task in the **same** container (appears on board).
- [ ] `MoveTaskToContainer` moves a task’s main `container_id` to an accessible target; remaps status per existing rules; if task is root with subtasks, **all subtasks** move to the new container and remap status.
- [ ] `MoveSubtaskToParent` changes `parent_task_id` to a different **root** task in the **same** container; 422 if target is a subtask, wrong container, or target is self/descendant.
- [ ] `UpdateTask` container change remains supported; behavior aligned with `MoveTaskToContainer` (cascade subtasks when moving a parent).

**Guards & lifecycle**

- [ ] Cannot create subtask under a subtask (422).
- [ ] Cannot set `parent_task_id` on a root task that already has subtasks to make it a subtask (422) — must promote/reparent children first.
- [ ] Deleting a parent soft-deletes all subtasks.
- [ ] Ended-sprint rules apply to subtask create/move like any task entry action.
- [ ] Authorization: same as `TaskPolicy::view` / `update` on parent and subtask.
- [ ] Action tests pass; pint + phpstan clean.

### Access model

- **Routes:** all authenticated (default-deny).
- **Authentication:** session (web/Inertia) + Sanctum (`/api/v1/`).
- **Authorization:** `TaskPolicy` — no new scalar gates. Subtask operations require `view`/`update` on the relevant task(s). `CreateSubtask` requires `update` on parent. `MoveSubtaskToParent` requires `update` on subtask and `view` on target parent.
- **Data sensitivity:** none.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `TaskData` | output | update | add `is_subtask: bool`, `parent?: TaskSummaryData`, `subtasks_count: int` |
| `TaskSummaryData` | output | new | `public_id`, `title`, `status` (for parent reference) |
| `ContainerTaskData` | output | update | add `is_subtask: bool`, `parent?: TaskSummaryData` |
| `CreateSubtaskData` | input | new | same fields as `CreateTaskData` except **no** `container_id` (from parent) |
| `ChangeTaskStatusData` | input | update | add `sync_subtasks?: bool` default false |
| `SyncSubtasksToParentStatusData` | input | new | empty body OK (parent from route) |
| `PromoteSubtaskToParentData` | input | new | empty body OK |
| `MoveTaskToContainerData` | input | new | `container_id` (required) |
| `MoveSubtaskToParentData` | input | new | `parent_task_public_id` (10 chars) |
| `ReorderSubtaskData` | input | new | `position: int` — sibling order under parent |

- Sensitive fields excluded: none.
- Existing `JsonResource` / `FormRequest` to remove: none.

**List output:** `ListSubtasks` returns `Collection<int, TaskData>` (or dedicated `SubtaskData` if payload should be slimmer — implementer may use `TaskData` for consistency).

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `ListContainerTasks` | `GET /containers/{container}/tasks?include_subtasks=` | same | query param; both transports |
| `CreateSubtask` | `POST /tasks/{task}/subtasks` → `…@storeSubtask` | `POST /api/v1/tasks/{task}/subtasks` → `…@storeSubtask` | parent must be root |
| `ListSubtasks` | `GET /tasks/{task}/subtasks` → `…@indexSubtasks` | `GET /api/v1/tasks/{task}/subtasks` → `…@indexSubtasks` | nested under parent |
| `ReorderSubtask` | `PATCH /tasks/{task}/subtasks/{subtask}/position` → `…@reorderSubtask` | `PATCH /api/v1/tasks/{task}/subtasks/{subtask}/position` → `…@reorderSubtask` | sibling order |
| `SyncSubtasksToParentStatus` | `POST /tasks/{task}/subtasks/sync-status` → `…@syncSubtasksStatus` | `POST /api/v1/tasks/{task}/subtasks/sync-status` → `…@syncSubtasksStatus` | |
| `ChangeTaskStatus` | existing `PATCH …/status` | existing | add `sync_subtasks` on input Data |
| `PromoteSubtaskToParent` | `POST /tasks/{task}/promote` → `…@promote` | `POST /api/v1/tasks/{task}/promote` → `…@promote` | `{task}` = subtask |
| `MoveTaskToContainer` | `PATCH /tasks/{task}/container` → `…@moveContainer` | `PATCH /api/v1/tasks/{task}/container` → `…@moveContainer` | cascades subtasks |
| `MoveSubtaskToParent` | `PATCH /tasks/{task}/parent` → `…@moveParent` | `PATCH /api/v1/tasks/{task}/parent` → `…@moveParent` | `{task}` = subtask |

- Transport exceptions: none.
- Controllers: `Gate::authorize()` before each action; binding `{subtask}` must verify `subtask.parent_task_id === parent.id`.

### Database & migrations

**Edit in place** `database/migrations/2026_06_12_145137_create_tasks_table.php`:

| Column | Type | Notes |
|---|---|---|
| `parent_task_id` | FK nullable → `tasks.id` | `nullOnDelete` or restrict — prefer **restrict** + app cascade on soft-delete |

- Index: `(parent_task_id, sort_order)` for sibling listing.
- No unique constraint beyond max-100 in action layer.
- Expected row growth: proportional to task growth (≤100× parents).
- Destructive migrations: pre-production — `php artisan migrate:fresh` after edit.

### Performance & scale

- `SyncSubtasksToParentStatus` / cascade moves: load subtasks with `chunkById(100)` if count approaches 100; per-task model updates (activity logging).
- Eager load: `subtasks`, `parent` on `GetTask` when requested; `withCount('subtasks')` on list payloads.
- Multi-table writes: create subtask, promote, reparent, container move + cascade in `DB::transaction()`.
- **Queued jobs:** none.
- Caching: none.

### Activity logging

New `TaskActivityEvent` cases:

| Event | When |
|---|---|
| `SubtaskCreated` | subtask created (log on parent and/or child — pick one row on **child** with metadata) |
| `SubtaskPromoted` | `parent_task_id` cleared |
| `SubtaskReparented` | `parent_task_id` changed |
| `SubtasksStatusSynced` | bulk sync from parent (one log on **parent**; optional per-child `StatusChanged` via loop) |

Prefer per-subtask `StatusChanged` rows during sync (consistent with existing logging). `LogsTaskActivity` trait handles status updates; reparent/promote need manual `logActivity()` calls.

### Risks & rollback

- **Board default:** `include_subtasks=false` must remain default so existing boards stay root-only unless UI opts in.
- **Cascade move partial failure:** must be one transaction.
- **100 subtasks sync:** bounded; no job needed.
- **Rollback:** `migrate:fresh`; remove routes and actions.

### Challenge & alternatives

| Alternative | Verdict |
|---|---|
| Separate `subtasks` table | Rejected — user wants normal tasks |
| Nested subtasks (unlimited depth) | **Deferred** — not needed for foreseeable use; get one-level base right first. Schema (`parent_task_id`) does not block a future slice. |
| Subtasks on board as flat rows | **Opt-in** via `include_subtasks=true`; default excludes for grouped views |
| Subtask on team board without parent | **Secondary placement** (existing feature); no new table |
| Auto-sync status on every parent change | Rejected — opt-in via flag/action only |
| Reuse only `UpdateTask` for moves | Rejected — user asked for explicit move actions; thin wrappers OK |

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — migration, model relations, helpers, actions, policy methods, controller routes, Data updates, `ListContainerTasks` filter, `DeleteTask` cascade, activity enum.
2. **frontend-agent** — n/a (separate session).
3. **tester-agent** — subtask CRUD, `include_subtasks` true/false, secondary subtask without parent on container, sync/move tests, max-100, delete cascade.
4. **code-review-agent** — mandatory; focus cascade transactions, board filter, ended-sprint guards.
5. **documentation-agent** — update `docs/backend-requirements.md` when done.

### Human checkpoints

- `php artisan migrate:fresh` after backend implementation.
- `php artisan typescript:transform` after Data classes.

### Frontend dependencies (out of scope)

- `ContainerTaskData.is_subtask`, `ContainerTaskData.parent`, `include_subtasks` query on container tasks.
- Per-view UI: grouped board (`include_subtasks=false`) vs flat board (`include_subtasks=true`).
- Team boards: attach subtask to container via existing secondary-placement UI (no parent required).
- Parent task detail: nested subtask list via `GET /tasks/{task}/subtasks`.
- Change-status UI: “Also update subtasks” checkbox → `sync_subtasks: true`.

### ADR required?

No.
