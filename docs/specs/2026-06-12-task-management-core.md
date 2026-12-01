# Spec: Task Management Core (Tasks, Containers, Status Sets, Teams)

**Date:** 2026-06-12
**Author:** MKF
**Status:** Implemented
**Scope:** Backend-only (web controllers registered, Inertia pages deferred)

> **Later changes:** the UI was built around `containers/tasks`, so some planned web pages were never built. See [backend requirements](../backend-requirements.md).

---

## Part 1 — Requirements

### Problem & goal

This app is an internal tech-planning tool. The long-term vision has four pillars: tech roadmap, split-test planning, recurring task scheduling (e.g. token rotation), and sprint/project-level planning. This spec covers the foundational slice everything else builds on: a task management system with tasks, a unified container model (sprint / project / list), reusable status sets, and modifiable teams.

Key design decisions (interrogated 2026-06-12):

- **One unified `Container` model** for sprints, projects, and lists, distinguished by a `type` enum. They share all behavior (tasks, assigned users, status set, dates); the type makes intent explicit. A "list" (e.g. backlog) is just a container without the sprint cadence.
- **A task belongs to exactly one container.** Cross-container grouping (tags, due-date views) is explicitly deferred — build the simple core now.
- **Reusable status sets.** Statuses (name, color, sort order, type) belong to a named `StatusSet`; each container references one set. Editing a set affects all containers using it. Color is stored now for the future frontend.
- **Status types: forced open + forced done, everything else active.** Each status has a `type` (`open` | `active` | `done`), modeled on ClickUp's status groups. `open` = not started (every new task starts here), `done` = finished, `active` = everything in between (the default for new statuses; the container's workflow describes the detail). Every status set is guaranteed ≥1 `open` and ≥1 `done` status: set creation auto-seeds "Open" + "Done", and the last status of either type cannot be deleted or retyped (422). Type is preserved when a task moves between containers. Multiple statuses of each type are allowed — e.g. "Ready for deploy" can be a second `done`-type status: finished from a workload perspective (excluded from future-workload queries) while the workflow still distinguishes it from "Complete" (revised 2026-06-12 per author review).
- **Tasks have an explicit manual order.** Each task carries an integer `sort_order` scoped to its (container, status) group — the unit a future drag-and-drop board reorders within and between. Plain integers with sibling-shift on move (in a transaction), not fractional ranking — trivial at internal-tool scale, and adding it now avoids retrofitting under live data. Dragging to another status group is one atomic operation: status change + position, logged like any status change (added 2026-06-12 per author review).
- **No accidental data loss.** Deleting a container with tasks is blocked (422 — move or delete tasks first), and both tasks and containers use soft deletes. No restore endpoints in this slice; recovery is DB-level (added 2026-06-12 per author review).
- **Every task lifecycle change is logged.** A `task_activity_logs` table records every status change (with from/to status **and** their base types), task creation, deletion, and container moves — including who did it. Implemented as a model trait (`LogsTaskActivity`) hooking Eloquent events, so logging happens regardless of which action mutates the task and is reusable on future models (added 2026-06-12 per author review).
  **Constraint:** Eloquent events do not fire on bulk query-builder writes (`Task::where(...)->update()` / `->delete()` / `upsert()`), which would silently skip logging. Therefore **all task mutations must go through model instances — bulk query-builder writes against `tasks` are forbidden** (exception: the sibling `sort_order` shift in reorder, which by design logs nothing). Enforced by code review; tester-agent adds a guard test where practical (added 2026-06-12 per author review).
- **Both transports from day one.** Thin `Web/` (Inertia) and `Api/` (Sanctum, `/api/v1/`) controllers calling the same actions. Inertia page components are deferred to the frontend phase.

### In scope

- `Team` model + full CRUD (the "responsible team" list, modifiable via API).
- `StatusSet` + `Status` models with full CRUD (statuses managed as sub-resources of their set; color, sort order, and type per status — `open` | `active` | `done`, default `active`). Creating a status set auto-seeds an "Open" status (`open`) and a "Done" status (`done`). Invariant: a set always has ≥1 `open` and ≥1 `done` status — deleting or retyping the last of either is rejected (422).
- `Container` model (type: `sprint` | `project` | `list`) with full CRUD, task assignment, and user assignment (many-to-many).
- Sprint default length: creating a `sprint` container with a `start_date` and no `end_date` sets `end_date = start_date + 14 days`. All dates remain freely editable (a sprint's length is whatever its dates say).
- `Task` model with full CRUD: type (`bug` | `task` | `idea` | `notes`), title, description, due date, status, time estimate (minutes), sprint points, priority (`low` | `medium` | `high` | `urgent`), ROI (`low` | `medium` | `high`), responsible team, multiple assignees (users), multiple stakeholders (users).
- Dedicated change-status endpoint; status must belong to the task's container's status set.
- Task ordering: `sort_order` (0-based) within each (container, status) group. New tasks append to the end of their group; status changes and container moves append to the end of the target group. Dedicated reorder endpoint accepts an optional `status_id` (drag between status groups) plus a target `position`; siblings shift accordingly, all in one transaction.
- Moving a task to another container (via task update): if its current status does not exist in the new container's status set, the status is remapped preserving its type — the new set's first status (lowest `sort_order`) of the same type; if the new set has no `active` status, an active task falls back to the set's first `open` status. (`open`/`done` always exist by invariant.)
- Task activity log: `TaskActivityLog` model + `App\Models\Concerns\LogsTaskActivity` trait applied to `Task`. Hooks Eloquent `created` / `updated` / `deleted` events and writes a log row for: task created (into which container, with which status), task deleted, status changed (from/to status id, name, and type snapshot), container moved (from/to container). Actor = `Auth::id()` (nullable for console/seeders). Log writes happen in the same DB transaction as the mutation.
- Activity log read endpoint: `GET /tasks/{task}/activity` (web + API), rows newest-first as `TaskActivityLogData`.
- Factories + seeders for all new models. Seeder provides a default status set (Todo `open` / In Progress `active` / Done `done`) and a "Backlog" list container.
- Generated TypeScript types via `spatie/laravel-typescript-transformer`.

### Out of scope

- Frontend pages/components (web controllers will reference Inertia pages that the frontend phase creates).
- Tags, cross-container views, due-date dashboards (explicitly deferred by author).
- Recurring tasks / token rotation scheduling, split-test module, roadmap module (future pillars).
- Roles/permissions (`spatie/laravel-permission`) — internal tool, all routes simply require authentication for now.
- Task comments, attachments, notifications.
- Fan-out logging when a `Status`'s own `type` is edited (which retroactively changes semantics for all tasks holding it) — each log row snapshots the type at write time instead.
- Sub-tasks / task hierarchies.

### Acceptance criteria

- [ ] Full CRUD for teams via API and web routes; team names unique.
- [ ] Full CRUD for status sets; statuses (name, color, sort_order, type) creatable/updatable/deletable within a set; type one of open/active/done, defaults to `active`.
- [ ] Creating a status set auto-seeds an "Open" (`open`) and a "Done" (`done`) status; deleting or retyping a set's last `open` or last `done` status is rejected (422).
- [ ] Deleting a status that any task references is rejected (422). Deleting a status set that any container references is rejected (422).
- [ ] Full CRUD for containers; `type` is immutable after creation; container requires an existing status set.
- [ ] Creating a `sprint` container with `start_date` and no `end_date` defaults `end_date` to `start_date + 14 days`.
- [ ] Users can be assigned to / removed from a container (sync endpoint).
- [ ] Full CRUD for tasks; a task always belongs to a container; on create, omitted status defaults to the container set's first `open` status; provided status must belong to that set (422 otherwise).
- [ ] Change-status endpoint updates a task's status; statuses outside the container's set are rejected (422).
- [ ] New tasks append to the end of their (container, status) group; status change and container move append to the end of the target group.
- [ ] Reorder endpoint places a task at a given position within its group, shifting siblings; with `status_id` it atomically changes status group + position (and the status change is logged).
- [ ] Task lists are ordered by `sort_order` within their group.
- [ ] Updating a task's `container_id` remaps an incompatible status preserving its type (open→open, active→active, done→done; active falls back to open if the new set has no active status).
- [ ] Deleting a container that still has tasks (including soft-deleted ones) is rejected (422); an empty container soft-deletes.
- [ ] Deleting a task soft-deletes it; soft-deleted tasks are excluded from list/get endpoints.
- [ ] Deleting a team nulls `team_id` on its tasks; deleting a user detaches them from assignee/stakeholder/container pivots.
- [ ] Every status change writes a `task_activity_logs` row with actor, from/to status id, name, and type snapshot — regardless of path (ChangeTaskStatus, UpdateTask, container-move remap).
- [ ] Task create logs a `created` row (container + initial status); task delete logs a `deleted` row; changing `container_id` logs a `container_moved` row with from/to.
- [ ] `GET /tasks/{task}/activity` (web + API) returns the task's log rows newest-first.
- [ ] Every action has Pest tests (action-level, no RefreshDatabase) and the full suite passes.
- [ ] `vendor/bin/pint --dirty` clean; larastan passes.

### Access model

- **Routes:** all authenticated (default-deny; no public routes in this slice).
- **Authentication:** session (`auth` middleware) for web/Inertia routes; Sanctum token (`auth:sanctum`) for `/api/v1/` routes.
- **Authorization:** none beyond authentication (no policies/permissions yet — single internal team).
- **Data sensitivity:** none. User data exposed is id + name only (via nested `UserData`).

### Data contracts (Spatie Data)

All classes carry `#[TypeScript]` where they are read-side payloads.

| Class                    | Direction | Location                      | Notes                                                                                                                                                              |
| ------------------------ | --------- | ----------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `TeamData`               | output    | `app/Actions/Team/Data/`      | id, name                                                                                                                                                           |
| `UpsertTeamData`         | input     | `app/Actions/Team/Data/`      | name (required, unique)                                                                                                                                            |
| `StatusData`             | output    | `app/Actions/StatusSet/Data/` | id, name, color, sort_order, type                                                                                                                                  |
| `UpsertStatusData`       | input     | `app/Actions/StatusSet/Data/` | name, color (hex, nullable), sort_order, type (default `active`)                                                                                                   |
| `StatusSetData`          | output    | `app/Actions/StatusSet/Data/` | id, name, statuses: StatusData[]                                                                                                                                   |
| `UpsertStatusSetData`    | input     | `app/Actions/StatusSet/Data/` | name                                                                                                                                                               |
| `ContainerData`          | output    | `app/Actions/Container/Data/` | id, type, name, description, dates, status_set, users: UserData[], task_count                                                                                      |
| `CreateContainerData`    | input     | `app/Actions/Container/Data/` | type, name, description?, status_set_id, start_date?, end_date?                                                                                                    |
| `UpdateContainerData`    | input     | `app/Actions/Container/Data/` | as create minus `type`                                                                                                                                             |
| `SyncContainerUsersData` | input     | `app/Actions/Container/Data/` | user_ids: int[]                                                                                                                                                    |
| `TaskData`               | output    | `app/Actions/Task/Data/`      | all task fields (incl. sort_order) + status: StatusData, team: ?TeamData, assignees/stakeholders: UserData[]                                                       |
| `CreateTaskData`         | input     | `app/Actions/Task/Data/`      | container_id, type, title, description?, due_date?, status_id?, time_estimate_minutes?, sprint_points?, priority?, roi?, team_id?, assignee_ids?, stakeholder_ids? |
| `UpdateTaskData`         | input     | `app/Actions/Task/Data/`      | as create (container_id move triggers status remap)                                                                                                                |
| `ChangeTaskStatusData`   | input     | `app/Actions/Task/Data/`      | status_id (must belong to container's set)                                                                                                                         |
| `ReorderTaskData`        | input     | `app/Actions/Task/Data/`      | position (int, 0-based), status_id? (target status group)                                                                                                          |
| `TaskActivityLogData`    | output    | `app/Actions/Task/Data/`      | id, event, user: ?UserData, from/to status (id, name, type), from/to container (id, name), created_at                                                              |
| `UserData`               | output    | `app/Actions/User/Data/`      | id, name — shared nested shape                                                                                                                                     |

- Sensitive fields excluded: user email/password never on nested `UserData`.
- Existing `JsonResource` / `FormRequest` to remove: none (fresh app).

### Enums

`app/Enums/`: `TaskType` (Bug, Task, Idea, Notes), `TaskPriority` (Low, Medium, High, Urgent), `TaskRoi` (Low, Medium, High), `ContainerType` (Sprint, Project, List), `StatusType` (Open, Active, Done), `TaskActivityEvent` (Created, Deleted, StatusChanged, ContainerMoved). All string-backed, transformed to TS.

### Actions & routes

All web routes under `auth` middleware → `Http/Controllers/Web/`; all API routes under `auth:sanctum`, prefix `/api/v1` → `Http/Controllers/Api/`. Each pair of controllers calls the same action — duplication is a blocker.

| Action                         | Web route                                | API route                                       | Notes                                                            |
| ------------------------------ | ---------------------------------------- | ----------------------------------------------- | ---------------------------------------------------------------- | --- |
| `Team/ListTeams`               | `GET /teams`                             | `GET /api/v1/teams`                             |                                                                  | Ye  |
| `Team/CreateTeam`              | `POST /teams`                            | `POST /api/v1/teams`                            |                                                                  |
| `Team/UpdateTeam`              | `PUT /teams/{team}`                      | `PUT /api/v1/teams/{team}`                      |                                                                  |
| `Team/DeleteTeam`              | `DELETE /teams/{team}`                   | `DELETE /api/v1/teams/{team}`                   | tasks.team_id → null                                             |
| `StatusSet/ListStatusSets`     | `GET /status-sets`                       | `GET /api/v1/status-sets`                       | includes statuses                                                |
| `StatusSet/CreateStatusSet`    | `POST /status-sets`                      | `POST /api/v1/status-sets`                      | auto-seeds "Open" + "Done" statuses                              |
| `StatusSet/UpdateStatusSet`    | `PUT /status-sets/{statusSet}`           | `PUT /api/v1/status-sets/{statusSet}`           | rename only                                                      |
| `StatusSet/DeleteStatusSet`    | `DELETE /status-sets/{statusSet}`        | `DELETE /api/v1/status-sets/{statusSet}`        | 422 if any container uses it                                     |
| `StatusSet/CreateStatus`       | `POST /status-sets/{statusSet}/statuses` | `POST /api/v1/status-sets/{statusSet}/statuses` |                                                                  |
| `StatusSet/UpdateStatus`       | `PUT /statuses/{status}`                 | `PUT /api/v1/statuses/{status}`                 | name/color/sort_order/type; 422 if retyping set's last open/done |
| `StatusSet/DeleteStatus`       | `DELETE /statuses/{status}`              | `DELETE /api/v1/statuses/{status}`              | 422 if any task uses it or it's the set's last open/done         |
| `Container/ListContainers`     | `GET /containers`                        | `GET /api/v1/containers`                        | filterable by `type`                                             |
| `Container/GetContainer`       | `GET /containers/{container}`            | `GET /api/v1/containers/{container}`            | includes tasks                                                   |
| `Container/CreateContainer`    | `POST /containers`                       | `POST /api/v1/containers`                       | sprint end-date default                                          |
| `Container/UpdateContainer`    | `PUT /containers/{container}`            | `PUT /api/v1/containers/{container}`            | type immutable                                                   |
| `Container/DeleteContainer`    | `DELETE /containers/{container}`         | `DELETE /api/v1/containers/{container}`         | 422 if tasks exist (incl. trashed); soft delete                  |
| `Container/SyncContainerUsers` | `PUT /containers/{container}/users`      | `PUT /api/v1/containers/{container}/users`      | sync user_ids                                                    |
| `Task/ListTasks`               | `GET /tasks`                             | `GET /api/v1/tasks`                             | paginated; filter by container_id                                |
| `Task/GetTask`                 | `GET /tasks/{task}`                      | `GET /api/v1/tasks/{task}`                      |                                                                  |
| `Task/CreateTask`              | `POST /tasks`                            | `POST /api/v1/tasks`                            |                                                                  |
| `Task/UpdateTask`              | `PUT /tasks/{task}`                      | `PUT /api/v1/tasks/{task}`                      | handles container move + status remap                            |
| `Task/DeleteTask`              | `DELETE /tasks/{task}`                   | `DELETE /api/v1/tasks/{task}`                   | soft delete                                                      |
| `Task/ChangeTaskStatus`        | `PATCH /tasks/{task}/status`             | `PATCH /api/v1/tasks/{task}/status`             | dedicated per requirement                                        |
| `Task/ReorderTask`             | `PATCH /tasks/{task}/position`           | `PATCH /api/v1/tasks/{task}/position`           | position + optional status group; atomic                         |
| `Task/ListTaskActivity`        | `GET /tasks/{task}/activity`             | `GET /api/v1/tasks/{task}/activity`             | log rows newest-first                                            |

- Transport exceptions: none — every action exposed on both. Web controllers return `Inertia::render()` with Data props for pages created in the later frontend phase (index/show), or redirect back for mutations.
- Rate limiting: API routes use the default `api` throttle limiter.

### Database & migrations

New tables (no destructive migrations; fresh app):

- `teams` — id, name (unique), timestamps.
- `status_sets` — id, name (unique), timestamps.
- `statuses` — id, status_set_id (FK, cascadeOnDelete), name, color (string, nullable, hex like `#22C55E`), sort_order (unsigned int, default 0), type (string enum: open/active/done, default `active`), timestamps. Unique (status_set_id, name).
- `containers` — id, type (string enum), name, description (text, nullable), status_set_id (FK, restrictOnDelete), start_date (date, nullable), end_date (date, nullable), timestamps, softDeletes. Index on type.
- `container_user` — container_id (FK, cascadeOnDelete), user_id (FK, cascadeOnDelete), unique pair.
- `tasks` — id, container_id (FK, restrictOnDelete), status_id (FK, restrictOnDelete), team_id (FK nullable, nullOnDelete), type (string enum), title, description (text, nullable), due_date (date, nullable), time_estimate_minutes (unsigned int, nullable), sprint_points (unsigned int, nullable), priority (string enum, nullable), roi (string enum, nullable), sort_order (unsigned int, default 0), timestamps, softDeletes. Indexes: (container_id, status_id, sort_order), due_date.
- `task_assignees` — task_id (FK, cascadeOnDelete), user_id (FK, cascadeOnDelete), unique pair.
- `task_stakeholders` — task_id (FK, cascadeOnDelete), user_id (FK, cascadeOnDelete), unique pair.
- `task_activity_logs` — id, task_id (FK, cascadeOnDelete), user_id (FK nullable, nullOnDelete), event (string enum), from_status_id / to_status_id (FK nullable, nullOnDelete), from_status_name / to_status_name (string, nullable), from_status_type / to_status_type (string, nullable), from_container_id / to_container_id (FK nullable, nullOnDelete), created_at (no updated_at — append-only). Index (task_id, created_at). Status name/type are snapshots: statuses are renameable and (eventually) deletable, so log rows must stay meaningful without the FK.

- FK cascade behavior: as listed above. `restrictOnDelete` on statuses/status sets/containers in use is the DB-level backstop; actions return a friendly 422 before hitting it. Soft deletes (`deleted_at`) on tasks and containers; guard checks count trashed rows too (`withTrashed`), since soft-deleted tasks still hold FKs.
- Expected row growth (12 months): internal team tool — low thousands of tasks, hundreds of containers. No special scaling measures beyond pagination and indexes.
- Destructive migrations: none.

### Performance & scale

- `ListTasks` paginated (default 25/page) and filterable by `container_id`; never unbounded.
- Eager loading required on all list/get endpoints: tasks with `status`, `team`, `assignees`, `stakeholders`; containers with `statusSet.statuses`, `users`, task counts via `withCount`.
- Multi-table writes wrapped in `DB::transaction()`: task create/update (task + two pivots + activity log rows), reorder (sibling shifts + task move).
- Sibling-shift reorder is one bulk `UPDATE` per affected group — fine at this scale; fractional ranking deliberately rejected as overkill.
- Activity log is append-only and write-only this slice; no read-path cost. Row growth ≈ a few rows per task mutation — trivial at this scale.
- Queued jobs: none.
- Caching: none (low traffic, internal).

### Risks & rollback

- **Risk:** unified Container model could get awkward if sprint-specific behavior grows (velocity, burndown). Mitigation: type enum + action-level branching is cheap to split later; data model stays valid.
- **Risk:** shared status sets mean editing a set silently changes all containers using it. Accepted by author (chose reusable sets). Guard rails: cannot delete a status in use or a set in use.
- **Risk:** activity log completeness depends on the no-bulk-writes constraint above — a future cleanup command or mass-update using the query builder would mutate tasks without log rows. Mitigation: constraint stated in this spec, checked in code review; any future bulk operation must either iterate models or write its own log rows.
- **Rollback:** fresh tables only — `migrate:rollback` removes everything; no existing data at risk.

---

## Part 2 — Execution plan

### Dispatch steps

1. **Install dependencies** (approved by MKF 2026-06-12) — run during orchestrate, before backend step: `composer require spatie/laravel-data spatie/laravel-typescript-transformer`.
2. **backend-agent** — migrations, enums, models (+factories, seeders), `LogsTaskActivity` trait + `TaskActivityLog` model, Data classes, actions, Web/Api controllers, routes (`routes/web.php` auth group, `routes/api.php` v1 group), typescript-transformer config + generated types. Covers all acceptance criteria except tests.
3. **frontend-agent** — n/a (deferred phase).
4. **tester-agent** — Pest action tests per testing-conventions skill (no RefreshDatabase): `tests/Feature/Actions/Team/*`, `tests/Feature/Actions/StatusSet/*`, `tests/Feature/Actions/Container/*`, `tests/Feature/Actions/Task/*`. Must cover: sprint end-date default, status-set validation on create/change-status, container-move remap, delete guards (status/set in use, container with tasks incl. trashed, last open/done status of a set), soft-delete behavior (task delete soft-deletes + excluded from lists), team-delete nulling, status set auto-seeding (Open + Done), type-preserving remap on container move (incl. active→open fallback), new-task default = first open status, ordering (append-to-end on create/status-change/move, reorder within group, atomic cross-group reorder with logged status change, sibling shifts correct), activity logging (status change via all three paths, created/deleted/moved events, actor recorded, type snapshots populated), activity read endpoint ordering.
5. **code-review-agent** — mandatory gate.
6. **documentation-agent** — skip (no user-facing docs yet; API is internal).

### Human checkpoints

- ~~Approve new dependencies~~ — approved by MKF 2026-06-12; orchestrate installs `spatie/laravel-data` + `spatie/laravel-typescript-transformer` directly.
- `php artisan migrate` after backend step.

### Frontend dependencies (backend-only specs)

- Generated TS types for: `TaskData`, `ContainerData`, `StatusSetData`, `StatusData`, `TeamData`, `UserData`, `TaskActivityLogData`, and the six enums (in `resources/js/types/generated.d.ts`).
- Web routes already registered; frontend phase creates the Inertia pages the web controllers render (`pages/tasks/*`, `pages/containers/*`, etc.).
- Status `color` field is ready for UI consumption.

### ADR required?

No — decisions are captured here; no long-lived architectural commitment beyond this spec's data model.
