# Spec: Sprint Series (Recurring Sprint Folders) — Backend-only

**Date:** 2026-06-24
**Author:** MKF
**Status:** Implemented
**Scope:** Backend-only

---

## Part 1 — Requirements

### Problem & goal

Teams run **repeating sprints** (e.g. every two weeks) with the same workflow (status set) and a continuous timeline. Today each sprint is a standalone `container` of type `sprint`; users must manually create the next sprint, calculate dates, and move unfinished work.

This backend slice introduces a **Sprint Series** (folder/group) that:

- Owns the **status set** and **sprint length** for all sprint instances in the series.
- Creates the **first sprint** when the series is set up.
- Exposes `needs_next_sprint` on read payloads so a future UI can prompt the user (never auto-created server-side).
- Schedules the **next sprint back-to-back** from the previous end date — if the user confirms 3 days late, the new sprint still starts the day after the old sprint ended, not “today”.
- Supports **carry over tasks** from ended sprint → new sprint via one endpoint that dispatches an async job on queue `sprint-carry-over`.
- **Blocks adding new tasks** to a sprint that has ended.

**Who benefits:** any stack member setting up or running repeating sprints; continuous sprint boards without admin gatekeeping.

**Container type scope:** Sprint series applies **only** to containers with `type = sprint`. List/project containers are unaffected. `sprint_series_id` / `series_sequence` are set only on sprint instances. Ended-sprint rules (`hasEnded`, block new tasks) apply only to sprint containers (series-linked or standalone).

### Authorization revision (supersedes stack-tenancy admin-only structural CRUD)

The stack multi-tenancy spec originally split roles: **stack admin** manages structure (containers, status sets, teams); **members** only work inside assigned containers. That landed in code as `ContainerPolicy` and gate checks requiring `isStackAdmin()` — intentional product design for early multi-tenant isolation, **not** a technical limitation.

**Revised rule (2026-06-24):** any authenticated user in a stack may create and manage planning structure (containers, sprint series, status sets, teams) within their stack. **Stack admin remains reserved for user management only** (`POST /api/v1/users`, future membership admin) until granular permissions are added.

**Already implemented (pre–sprint-series build):**

| Change | Location | Rule |
|---|---|---|
| Container CRUD + sync membership | `app/Policies/ContainerPolicy.php` | Any user with matching `stack_id` |
| Status set CRUD | `manage-status-sets` gate in `AppServiceProvider` | Any stack member (`stack_id !== null`) |
| Team CRUD | `manage-teams` gate in `AppServiceProvider` | Any stack member |
| Stack user CRUD | `manage-stack-users` gate | Stack admin only (unchanged) |
| Auto-attach creator | `CreateContainer` action | Creator added to `container_user` on create |

Sprint series implementation **only adds** `SprintSeriesPolicy` following the same member-open rule. Do not re-implement the rows above.

### In scope (backend only)

- `SprintSeries` model + migration (`app/`, `database/`).
- Edit `create_containers_table` migration: `sprint_series_id`, `series_sequence`.
- Actions under `app/Actions/SprintSeries/` + Spatie Data classes with `#[TypeScript]`.
- `SprintSeriesPolicy` + controller `Gate::authorize()` (authorization in controllers, not actions). Mirror existing member-open rules — see **Already implemented** table above.
- On create series / create next sprint: **auto-attach creating user** to `container_user` on the new sprint container (same pattern as `CreateContainer`).
- Web + API controllers calling the **same** actions.
- `Container` helpers: `hasEnded()` (sprint type only); `is_ended` on output Data.
- Ended-sprint guards in `CreateTask`, `UpdateTask`, `AttachTaskToContainer`.
- `CarryOverSprintTasksJob` on queue `sprint-carry-over`.
- Route model binding by `public_id` on `SprintSeries` (8 chars, same generator pattern as containers).
- Factories; tester-agent writes action tests in `tests/Feature/Actions/`.

### Out of scope

- **Frontend** (`resources/js/`) — prompt UI, buttons, polling (flagged as dependencies below).
- Email/push when sprint ends.
- Auto-creating next sprint (scheduler/cron).
- Retroactive edit of series `length_days` / `status_set_id` affecting past sprints.
- Secondary-placement carry-over (main `container_id` only).
- Overlapping non-ended sprints in one series.
- Horizon install (job + queue name only).
- Standalone sprints without a series (unchanged).
- `spatie/laravel-permission` — deferred; coarse stack-member vs stack-admin (users only) for now.

### Acceptance criteria

**Authorization (already shipped — verify only, do not re-build):**

- [x] Any stack member can create/update/delete containers in their stack (`ContainerPolicy`).
- [x] Any stack member can CRUD status sets and teams (`manage-status-sets`, `manage-teams` gates).
- [x] Stack admin exclusive: `POST /api/v1/users` / `manage-stack-users` (unchanged).
- [x] `CreateContainer` auto-attaches creator to `container_user`.

**Sprint series (to implement):**

- [ ] Any stack member can `POST` create a sprint series with name, status set, length (days), first sprint `start_date`; first sprint container created atomically; creator auto-added to sprint membership.
- [ ] Series and sprint instances are stack-scoped; list/get never leak cross-stack (404-not-403).
- [ ] `SprintSeriesData.needs_next_sprint` is `true` when latest sprint has ended and no newer sprint exists in the series.
- [ ] `CreateNextSprintInSeries` chains dates: `start = previous.end_date + 1 day`, `end = start + length_days - 1`, regardless of calendar “today”.
- [ ] `CreateNextSprintInSeries` returns 422 if previous sprint has not ended or a non-ended sprint already exists.
- [ ] New sprint copies `container_user` membership from previous sprint; `series_sequence` increments.
- [ ] Carry-over `POST` returns 202 and dispatches `CarryOverSprintTasksJob` on `sprint-carry-over`.
- [ ] Job moves non-done tasks by default (`include_done` optional); uses status remap + activity logging per task; idempotent skip if task already in target.
- [ ] `CreateTask` / move-into ended sprint → 422.
- [ ] Tasks already in ended sprint can still be updated (status, fields, reorder).
- [ ] Any stack member in the stack can `POST` carry-over and `POST` next-sprint (via `SprintSeriesPolicy`, not admin-only).
- [ ] Authorization enforced in controllers via policy; sprint series structural CRUD does **not** require stack admin.
- [ ] Action tests pass; pint + phpstan clean.

### Access model

- **Routes:** all authenticated (default-deny).
- **Authentication:** session (web/Inertia) + Sanctum (`/api/v1/`).
- **Authorization:**
  - **Any stack member** may create, update, delete sprint series; create next sprint; carry over tasks (within their stack) — **new `SprintSeriesPolicy`**.
  - **Any stack member** may create, update, delete containers; sync container users — **already live** (`ContainerPolicy`).
  - **Any stack member** may CRUD status sets and teams — **already live** (gates in `AppServiceProvider`).
  - **Stack admin only:** create/list stack users (`manage-stack-users` / `CreateStackUser`).
  - **viewAny / view (series):** any stack member sees all series in their stack; sprint container **board access** still follows `ContainerPolicy` membership rules.
  - **Carry-over / next-sprint:** any stack member in the stack (same as series mutations); source/target sprints must belong to the user's stack (404 if not).
  - Platform `is_admin` bypasses via `Gate::before`.

**`SprintSeriesPolicy` (new — mirror shipped `ContainerPolicy` stack scoping):**

| Ability | Stack member | Stack admin | Notes |
|---|---|---|---|
| `viewAny` | yes | yes | All series in user's stack |
| `view` | yes | yes | Series `stack_id` must match user's |
| `create` | yes | yes | Requires `stack_id !== null` |
| `update` | yes | yes | Same stack only |
| `delete` | yes | yes | Same stack only; 422 in action if linked containers have tasks |
| `createNextSprint` | yes | yes | Custom policy method or `update` — same stack |
| `carryOver` | yes | yes | Custom policy method — same stack; source/target validated in action |

Do **not** call `isStackAdmin()` for any ability except where stack-user management applies (that stays on `manage-stack-users`, not this policy).

- **Data sensitivity:** none.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `SprintSeriesData` | output | `app/Actions/SprintSeries/Data/` | `public_id`, name, `StatusSetData`, `length_days`, `current_sprint?`, `latest_sprint?`, `needs_next_sprint`, `created_at` |
| `CreateSprintSeriesData` | input | `app/Actions/SprintSeries/Data/` | name, `status_set_id`, `length_days?`, `start_date`, `first_sprint_name?` |
| `UpdateSprintSeriesData` | input | `app/Actions/SprintSeries/Data/` | name only (v1) |
| `CreateNextSprintInSeriesData` | input | `app/Actions/SprintSeries/Data/` | `name?` (default `"Sprint {n}"`) |
| `CarryOverSprintTasksData` | input | `app/Actions/SprintSeries/Data/` | `source_sprint_public_id`, `target_sprint_public_id`, `include_done?` |
| `CarryOverSprintTasksResultData` | output | `app/Actions/SprintSeries/Data/` | `job_id`, `queued_at` |
| `SprintSeriesSummaryData` | output | `app/Actions/SprintSeries/Data/` | nested on `ContainerData` |
| `ContainerSummaryData` | output | update | add `is_ended: bool` |

- Sensitive fields excluded: none.
- Existing `JsonResource` / `FormRequest` to remove: none.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `ListSprintSeries` | `GET /sprint-series` → `Web\SprintSeriesController@index` | `GET /api/v1/sprint-series` → `Api\SprintSeriesController@index` | |
| `GetSprintSeries` | `GET /sprint-series/{sprintSeries}` → `…@show` | `GET /api/v1/sprint-series/{sprintSeries}` → `…@show` | `needs_next_sprint` |
| `CreateSprintSeries` | `POST /sprint-series` → `…@store` | `POST /api/v1/sprint-series` → `…@store` | series + sprint 1 |
| `UpdateSprintSeries` | `PUT /sprint-series/{sprintSeries}` → `…@update` | `PUT /api/v1/sprint-series/{sprintSeries}` → `…@update` | |
| `DeleteSprintSeries` | `DELETE /sprint-series/{sprintSeries}` → `…@destroy` | `DELETE /api/v1/sprint-series/{sprintSeries}` → `…@destroy` | 422 if tasks exist |
| `CreateNextSprintInSeries` | `POST /sprint-series/{sprintSeries}/next-sprint` → `…@storeNextSprint` | `POST /api/v1/sprint-series/{sprintSeries}/next-sprint` → `…@storeNextSprint` | |
| `CarryOverSprintTasks` | `POST /sprint-series/carry-over-tasks` → `…@carryOverTasks` | `POST /api/v1/sprint-series/carry-over-tasks` → `…@carryOverTasks` | 202 Accepted |

- Transport exceptions: none.
- Controllers: `Gate::authorize()` before each mutating action; read actions use policy + binding.

### Database & migrations

**New file** `database/migrations/…_create_sprint_series_table.php`:

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| stack_id | FK → stacks | indexed |
| public_id | char(8) unique | |
| name | string | unique per `(stack_id, name)` |
| status_set_id | FK → status_sets | restrictOnDelete |
| length_days | unsignedSmallInteger | default 14 |
| timestamps | | |

**Edit in place** `database/migrations/2026_06_12_145116_create_containers_table.php`:

| Column | Type | Notes |
|---|---|---|
| sprint_series_id | FK nullable → sprint_series | sprint containers only |
| series_sequence | unsignedSmallInteger nullable | 1-based |

- FK cascade: do not cascade-delete containers when series deleted; block delete if any linked container has tasks.
- Expected row growth (12 months): tens of series / hundreds of sprint containers per busy stack.
- Destructive migrations: pre-production — `php artisan migrate:fresh` after edit.

### Performance & scale

- Carry-over: `chunkById(100)` on tasks; per-task move via shared helper (no bulk query-builder updates on `tasks`).
- Eager load: `latestSprint`, `currentSprint` on series list/show.
- Multi-table writes: `CreateSprintSeries`, `CreateNextSprintInSeries` in private helpers with single `DB::transaction()` each.
- **Queued job:** `CarryOverSprintTasksJob`
  - **Trigger:** `CarryOverSprintTasks` action after validation.
  - **Queue:** `sprint-carry-over`
  - **Idempotent:** skip tasks whose `container_id` already equals target.
  - **Retries:** `$tries = 3`, `$backoff = [30, 60, 120]`; log failures per task, do not fail entire job on single task error unless unrecoverable.
  - **Horizon:** human adds later.
- Caching: none.

### Risks & rollback

- **Date boundaries:** compare `Carbon` dates in app timezone only.
- **Partial carry-over:** job logs per-task failures; safe to re-dispatch.
- **Ended-sprint bypass:** enforce in all task-entry actions, not only `CreateTask`.
- **Rollback:** `migrate:fresh`; remove routes, job, policy.

### Challenge & alternatives

| Alternative | Verdict |
|---|---|
| Auto-create next sprint (scheduler) | Rejected — user wants manual confirm |
| Folder as `ContainerType` | Rejected — series metadata + sprint instances cleaner |
| Sync carry-over | Rejected — user wants job offload |
| Synchronous prompt via notifications | Out of scope — API flag only |

Simplest design: one `sprint_series` table, FK on existing sprint containers, reuse container/task actions for moves.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — migrations, model, **`SprintSeriesPolicy` only** (authorization baseline already shipped), helpers, actions, job, web/api controllers, routes, Data updates, factories, auto-attach creator on new sprint containers in series actions.
2. **frontend-agent** — n/a (separate spec/session later).
3. **tester-agent** — sprint series action tests, ended-sprint guards, `needs_next_sprint`, date chaining, carry-over job. Authorization regression for containers/teams/status sets already covered in `StackAuthorizationTest` + `CreateContainerTest`.
4. **code-review-agent** — mandatory; focus date logic, job idempotency, ended-sprint entry points.
5. **documentation-agent** — skip.

### Human checkpoints

- `php artisan migrate:fresh` after backend implementation.
- `php artisan queue:work --queue=sprint-carry-over` to test carry-over locally.
- `php artisan typescript:transform` after Data classes (for future frontend).

### Frontend dependencies (out of scope)

- TS types from new/updated Data classes (`SprintSeriesData`, carry-over payloads, `ContainerSummaryData.is_ended`).
- UI when `needs_next_sprint === true`: “Start next sprint” → `POST …/next-sprint`.
- “Carry over tasks” → `POST …/carry-over-tasks`; poll/refetch until tasks appear in new sprint.
- Wayfinder routes after `wayfinder:generate`.

### ADR required?

No.
