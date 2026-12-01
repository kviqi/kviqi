# Spec: Dashboard stats foundation

**Date:** 2026-07-09
**Author:** MKF
**Status:** Implemented
**Scope:** Full-stack

---

## Part 1 — Requirements

### Problem & goal

The dashboard page is currently an empty shell of placeholders. Users need a lightweight home view that surfaces **their assigned work** and a **time-allocation breakdown by container** so they can orient quickly without navigating into each container.

The layout should stay intentionally sparse: real widgets in two slots now, placeholders elsewhere so future cards can be added without restructuring.

**Does the proposed layout make sense?** Yes. A 3-column top row (two placeholders + one chart) and a 2-column bottom row (assigned-task list + placeholder) is a good v1 grid: it ships value immediately while reserving obvious extension points.

### In scope

- Replace `Route::inertia('dashboard', …)` with a controller that loads dashboard stats via a single backend action.
- **Top row (3 cards):**
  1. Placeholder card (unchanged pattern)
  2. Placeholder card (unchanged pattern)
  3. **Container time allocation** — simple chart of estimated minutes per container for tasks assigned to the current user
- **Bottom row (2 columns):**
  1. **Assigned tasks list** — lean list of tasks the current user is assigned to
  2. Placeholder card (unchanged pattern)
- All aggregation logic lives in **one action**; web (Inertia) and API (Sanctum JSON) both call it.
- New **stats API endpoint** exposing the same payload as the dashboard page.
- Lean Spatie `Data` contracts with TypeScript generation for the frontend.

### Out of scope

- Filling the three remaining placeholder cards with real data.
- Charts library adoption (Recharts, Chart.js, etc.) — use a minimal CSS/Tailwind bar visualization for v1.
- Filtering, sorting controls, or pagination UI on the dashboard.
- Stakeholder-based lists (only **assignees** count as “attached to”).
- Subtask-specific rollups (parent task assignee + estimate only; no subtask tree walk).
- Caching, polling, or real-time updates.
- Historical/trend stats (burndown, velocity, etc.).

### Acceptance criteria

- [ ] Authenticated user with a stack visiting `/dashboard` sees the 3+2 grid layout described above.
- [ ] Top-left and top-middle cards remain placeholders.
- [ ] Top-right card shows estimated time per container for the user’s assigned, non-done tasks with a non-null `time_estimate_minutes`.
- [ ] Chart rows show container name, estimated minutes (human-readable, e.g. `2h 30m`), and a proportional bar vs the largest container total.
- [ ] Bottom-left card lists up to **15** assigned tasks (title, container name, status label/color, optional due date); each row links to the task’s container board.
- [ ] Bottom-right card remains a placeholder.
- [ ] `GET /api/v1/dashboard` (Sanctum) returns the same `DashboardStatsData` JSON shape as the Inertia page props.
- [ ] Web and API controllers call `GetDashboardStats` — no duplicated query logic.
- [ ] Tasks the user cannot view (per existing container membership rules) are excluded even if they appear in `task_assignees`.
- [ ] Tasks in a **done** status are excluded from both widgets (active workload only).
- [ ] Action tests cover assignee scoping, done exclusion, estimate aggregation, and container grouping.

### Access model

- **Routes:** authenticated, private (`auth`, `verified`, `has.stack`).
- **Authentication:** session (Inertia/web) and Sanctum token (API).
- **Authorization:** `Gate::authorize('viewAny', Task::class)` in both controllers (same as tasks index). No new permissions.
- **Data sensitivity:** none beyond existing task/container fields; no new PII.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `DashboardStatsData` | output | `app/Actions/Dashboard/Data/` | aggregate root; `#[TypeScript]` |
| `DashboardAssignedTaskData` | output | `app/Actions/Dashboard/Data/` | lean row for assigned-task list |
| `DashboardContainerTimeData` | output | `app/Actions/Dashboard/Data/` | one row per container in the chart |

**`DashboardStatsData`**

| Property | Type | Notes |
|---|---|---|
| `assigned_tasks` | `DataCollection<DashboardAssignedTaskData>` | max 15 |
| `container_time_allocations` | `DataCollection<DashboardContainerTimeData>` | sorted by `total_minutes` desc |

**`DashboardAssignedTaskData`**

| Property | Type | Notes |
|---|---|---|
| `public_id` | `string` | task |
| `title` | `string` | |
| `container_public_id` | `string` | main container |
| `container_name` | `string` | main container |
| `status_name` | `string` | main status |
| `status_color` | `string` | hex or token used elsewhere |
| `due_date` | `?string` | `Y-m-d` |
| `time_estimate_minutes` | `?int` | optional display |

**`DashboardContainerTimeData`**

| Property | Type | Notes |
|---|---|---|
| `container_public_id` | `string` | |
| `container_name` | `string` | |
| `total_minutes` | `int` | sum of estimates for assigned, non-done tasks |
| `share_percent` | `float` | 0–100, server-computed vs chart total; largest = 100 |

- Sensitive fields excluded: none.
- Existing `JsonResource` / `FormRequest` to remove: none.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/Dashboard/GetDashboardStats.php` | `GET /dashboard` → `Web/DashboardController@show` | `GET /api/v1/dashboard` → `Api/DashboardController@show` | both call the same action |

- Transport exceptions: none.

**`GetDashboardStats` behaviour (single action, two internal queries):**

1. **Assigned task list**
   - Source: `tasks` joined to `task_assignees` where `user_id = $user->id`.
   - Visibility: same stack + container membership rules as `ListTasks` (platform admin: all stacks; stack admin: stack-wide; member: main or secondary container membership).
   - Exclude tasks whose **main** status `type` is `done`.
   - Eager-load: `container`, `status`.
   - Order: `due_date` ascending (nulls last), then `updated_at` desc.
   - Limit: 15.
   - Map to `DashboardAssignedTaskData`.

2. **Container time allocation**
   - Same assignee + visibility filters as above.
   - Exclude done tasks.
   - Include only tasks with `time_estimate_minutes IS NOT NULL` and `> 0`.
   - Group by **main container** (`tasks.container_id`).
   - `SUM(time_estimate_minutes)` per container.
   - Compute `share_percent` relative to the largest bucket (if total is 0, return empty collection).
   - Sort buckets by `total_minutes` descending.
   - Map to `DashboardContainerTimeData`.

### Database & migrations

- New tables/columns/indexes: **none** (read-only aggregation on existing tables).
- FK cascade behaviour: n/a.
- Unique constraints: n/a.
- Expected row growth (12 months): tasks/assignees grow linearly; queries are indexed via existing `task_assignees.user_id`, `tasks.container_id`, `tasks.status_id`.
- Destructive migrations: none.

### Performance & scale

- Two bounded queries; list capped at 15; chart groups by container count (typically &lt; 50 rows).
- Eager loading required: `container`, `status` on assigned-task query.
- Aggregation query uses `groupBy` on `container_id` — acceptable at current scale; add composite index later only if profiling warrants.
- Multi-table writes → n/a (read-only).
- Queued jobs: none.
- Caching: none for v1.

### Risks & rollback

- **Wrong workload picture** if done tasks or stakeholders are included — mitigated by explicit done exclusion and assignee-only scope.
- **Chart empty** when users don’t set estimates — acceptable; show empty state copy (“No time estimates on your assigned tasks”).
- **Rollback:** revert controller routes to `Route::inertia('dashboard')` and remove new action/Data classes; no migration to undo.

### Assumptions (v1 defaults)

| Topic | Decision |
|---|---|
| “Attached to” | `task_assignees` only (not stakeholders) |
| Container for chart | Task **main** container |
| Done work | Excluded (`status.type === done`) |
| Missing estimates | Excluded from chart; task may still appear in list |
| Chart library | CSS/Tailwind horizontal bars (no new npm dependency) |
| API path | `GET /api/v1/dashboard` |

### Alternatives considered

| Option | Why not (for v1) |
|---|---|
| Reuse `ListTasks` + client-side aggregation | Violates “logic backendwise”; ships heavy `TaskData` payload |
| Separate API endpoints per widget | More routes/contracts than needed for a paired dashboard |
| Include stakeholders | User said “attached to”; assignee is the actionable workload signal |
| Full chart library | Over-engineering for a single proportional bar list |

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent**
   - Add `GetDashboardStats` action + three Data classes under `app/Actions/Dashboard/`.
   - Add `Web/DashboardController` and `Api/DashboardController`.
   - Replace `Route::inertia('dashboard', …)` with `DashboardController@show` in `routes/web.php`.
   - Add `GET /api/v1/dashboard` in `routes/api.php`.
   - Run `php artisan typescript:transform`.
   - Run Pint on dirty PHP files.

2. **frontend-agent**
   - Update `resources/js/pages/dashboard.tsx` to the 3+2 grid.
   - Add `resources/js/components/dashboard/assigned-tasks-card.tsx`.
   - Add `resources/js/components/dashboard/container-time-chart-card.tsx`.
   - Keep `PlaceholderPattern` for the three placeholder slots.
   - Wire Inertia props from `DashboardStatsData`.
   - Link task rows to `containers.tasks(container_public_id)` (optionally with task hash/query later — v1: container board is enough).

3. **tester-agent**
   - `tests/Feature/Actions/Dashboard/GetDashboardStatsTest.php`
   - Cases: assignee sees own tasks; non-assignee excluded; done tasks excluded; estimate sums per container; `share_percent` math; member vs stack-admin visibility; empty states.

4. **code-review-agent** — mandatory gate.

5. **documentation-agent** — skip (no public contract beyond generated types; API discoverable via Scramble on new route).

### Human checkpoints

- None expected (no migrations, no new dependencies).

### Frontend dependencies (backend-only specs)

Generated types:

- `DashboardStatsData`
- `DashboardAssignedTaskData`
- `DashboardContainerTimeData`

### ADR required?

No — follows existing action + dual-controller + Spatie Data patterns.
