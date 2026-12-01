# Spec: Sidebar and container view foundation

**Date:** 2026-07-07
**Status:** Implemented
**Scope:** Full-stack

---

## Part 1 — Requirements

### Problem & goal

The current UI foundation does not provide a stack-aware navigation sidebar or a container-first task view.  
Goal: implement the left navigation and container board foundation so users can quickly browse accessible containers, expand statuses, and move tasks between statuses with one click.

### In scope

- Sidebar lists all containers the current user can access in their stack.
- Sidebar groups sprint containers by sprint series.
- Sidebar removes non-essential navigation focus (members/invitations/settings links are deferred).
- Container task view page renders statuses as accordions.
- Status accordion header displays status color and indicates when a status is of type `done`.
- Each task row shows a left status-color circle button.
- Clicking the status-color circle opens a status dropdown for that viewed container.
- Selecting a status updates the task status immediately (no extra confirm step).
- Task list ordering within each status uses existing backend sort order.

### Out of scope

- Task details sheet / modal.
- Sorting, filtering, and search controls.
- Members/invitations/settings sidebar IA.
- New task creation/edit UX beyond current existing endpoints.
- Drag-and-drop reordering.

### Acceptance criteria

- [ ] Authenticated users with a stack see a sidebar section listing all accessible containers.
- [ ] Sprint containers are visually grouped under sprint-series headings; non-sprint containers are listed separately.
- [ ] Sidebar container links navigate to a container task board view.
- [ ] Container board renders statuses in a collapsible accordion list.
- [ ] Every status accordion header shows its color marker and a visible `Done` label when status type is `done`.
- [ ] Every task row shows a left color-circle status control.
- [ ] Opening the control shows all statuses from the viewed container.
- [ ] Selecting a status triggers an immediate update and refreshes UI state to show the new placement.
- [ ] For tasks viewed in main container, status updates call main status endpoint.
- [ ] For tasks viewed via secondary placement, status updates call secondary placement status endpoint.
- [ ] No sorting/filter/search UI appears in this foundation iteration.

### Access model

- **Routes:** authenticated (private).
- **Authentication:** session (Inertia/web), reuse existing auth middleware.
- **Authorization:** existing policies/gates (`view`/`viewAny` on containers/tasks, `changeStatus` on task).
- **Data sensitivity:** none beyond existing task/container visibility rules; no new sensitive fields.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `ContainerData` | output | `app/Actions/Container/Data/` | already includes `status_set` + optional `sprint_series` |
| `ContainerTaskData` | output | `app/Actions/Task/Data/` | includes `is_main_container`, `viewed_status`, `secondary_placements` |
| `ChangeTaskStatusData` | input | `app/Actions/Task/Data/` | main-container status update |
| `ChangeTaskSecondaryStatusData` | input | `app/Actions/Task/Data/` | secondary placement status update |
| `SidebarContainerData` (new, lean) | output | `app/Actions/Container/Data/` | minimal shared sidebar payload (id, name, type, sprint series summary) |

- Sensitive fields excluded: none (no new sensitive fields exposed).
- Existing `JsonResource` / `FormRequest` to remove: none.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/Container/ListContainers.php` (reuse) | shared via Inertia middleware + existing pages | `GET /api/v1/containers` | source list for sidebar |
| `app/Actions/Task/ListContainerTasks.php` (reuse) | `GET /containers/{container}/tasks` → `Web/ContainerController@tasks` | `GET /api/v1/containers/{container}/tasks` (existing parity via API controller if present) | container board payload |
| `app/Actions/Task/ChangeTaskStatus.php` (reuse) | `PATCH /tasks/{task}/status` → `Web/TaskController@changeStatus` | `PATCH /api/v1/tasks/{task}/status` | main-container tasks |
| `app/Actions/Task/ChangeTaskSecondaryStatus.php` (reuse) | `PATCH /tasks/{task}/secondary-containers/{container}/status` → `Web/TaskController@changeSecondaryStatus` | `PATCH /api/v1/tasks/{task}/secondary-containers/{container}/status` | secondary-placement tasks |

- Transport exceptions (exposed on only one): none expected for in-scope behavior.

### Database & migrations

- New tables/columns/indexes: none.
- FK cascade behavior: unchanged.
- Unique constraints: unchanged.
- Expected row growth (12 months): unchanged.
- Destructive migrations: none.

### Performance & scale

- Sidebar data should be lean (avoid full `ContainerData` payload in shared props if unnecessary).
- Eager loading required for sidebar grouping: sprint series relation only.
- Container board uses existing sorted task payload from `ListContainerTasks`.
- Multi-table writes for status updates remain handled in existing actions.
- Queued jobs (>1s operations): none.
- Caching: none in this foundation step.

### Risks & rollback

Main risk is overloading shared props by injecting heavy container payload into all authenticated pages.  
Mitigation: introduce lean sidebar data class and scoped query shape.  
Rollback: revert sidebar shared prop and keep existing static sidebar while preserving container board page work.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — Add lean sidebar shared data pipeline (new `SidebarContainerData`, middleware share wiring), ensure grouping metadata is available without heavy payload.
2. **frontend-agent** — Replace sidebar nav with grouped container list, build container board page UI with status accordions and instant status-change dropdown control.
3. **tester-agent** — Add/adjust action tests for any backend-side additions (sidebar data action/wiring if added) and ensure existing status change flows still pass.
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip (no user-facing docs/API contract docs requested in this iteration).

### Human checkpoints

- Confirm visual grouping semantics for non-sprint containers (`Ungrouped` / `General`) after first frontend pass.
- Manually verify instant status change UX behavior in browser for both main and secondary placements.

### Frontend dependencies (backend-only specs)

- Generated TS types must include any new `SidebarContainerData` class shape before frontend integration (`resources/js/types/generated.d.ts`).

### ADR required?

no
