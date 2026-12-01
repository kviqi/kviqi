# Spec: Secondary Task Containers (Backend-only)

**Date:** 2026-06-23
**Author:** MKF
**Status:** Implemented
**Scope:** Backend-only

---

## Part 1 — Requirements

### Problem & goal

The current task model treats a container as a task's only home. That is too limiting for planning boards where a sprint, project, or custom list needs to include work that canonically belongs somewhere else.

This change keeps one canonical **main container** per task while allowing the same task to appear in many **secondary containers**. Secondary containers do not take ownership of the task; they provide additional board/list membership with their own local status and order.

Example: a tech sprint can include tasks created directly in that sprint, plus two SEO tasks, four project-specific tasks, and three bugs from a bug container. On the sprint board, users can see each task's main container, main status, assignees, and sprint-local status. On a task's main board, users can see every secondary container the task appears in and the task's status inside each secondary container.

Key decisions:

- `tasks.container_id` remains the task's **main container**. It is not renamed in the database to avoid churn, but Data classes and documentation should describe it as the main/canonical container.
- A task may be attached to many secondary containers through a new placement table.
- A task cannot have its main container duplicated as a secondary container.
- A secondary placement stores its own `status_id` and `sort_order`.
- Secondary statuses are independent from the task's main `status_id`.
- Initial secondary status defaults to the secondary container's first `open` status by `sort_order`.
- Moving a task's main container keeps all secondary placements, except any placement for the new main container is removed to preserve the no-duplicate invariant.
- Non-admin users can see a task if they belong to either the task's main container or at least one secondary container where the task appears.
- Deleting a container is blocked if it contains any task as main or secondary, including soft-deleted tasks and soft-deleted secondary placements.
- Secondary attach, detach, and secondary status changes are written to `task_activity_logs`.

### In scope

- Add secondary task-container placements for tasks.
- Store independent status and sort order per secondary container placement.
- Add read models/Data payloads that expose:
  - the task's main container and main status;
  - the task's secondary containers and each secondary status;
  - the status/order of the task in the currently viewed container.
- Add actions and routes to attach a task to a secondary container, detach it, change its secondary status, and reorder it inside a secondary container.
- Update container task listing so a board can show both main tasks and secondary tasks for the viewed container.
- Update task visibility so non-admin users can access tasks through main or secondary container membership.
- Update delete guards for containers and statuses to account for secondary placements, including soft-deleted rows.
- Update task activity logging to record secondary attach, detach, and secondary status changes.
- Add factories and action-level Pest tests for the new behavior.

### Out of scope

- Frontend pages/components under `resources/js/`.
- New container types. Custom containers should use the existing `list` container type unless a later spec adds a richer custom-container taxonomy.
- Tags, saved filters, due-date dashboards, or cross-container search beyond explicit secondary placement.
- Bulk attach/detach endpoints. This spec uses one task/container placement per action to avoid accidental mass edits.
- Notifications/comments for secondary placement changes.
- Queue jobs; all operations are small synchronous database mutations.

### Acceptance criteria

- [ ] A task still has exactly one main container through `tasks.container_id`.
- [ ] A task can be attached to multiple secondary containers through `task_container_placements`.
- [ ] A task cannot be attached to its own main container as a secondary placement; attempting this returns 422.
- [ ] A task cannot have duplicate secondary placements for the same container; attempting this returns 422.
- [ ] Attaching a task without `status_id` uses the secondary container's first `open` status by `sort_order`.
- [ ] Attaching a task with `status_id` requires that status to belong to the secondary container's status set; otherwise returns 422.
- [ ] Secondary placement status is independent from the task's main status.
- [ ] Secondary placement sort order is scoped to `(container_id, status_id)` on `task_container_placements`.
- [ ] Reordering a secondary placement shifts sibling secondary placements in the target `(container, status)` group.
- [ ] Changing a secondary placement's status appends it to the end of the target secondary `(container, status)` group unless the reorder action provides a target position.
- [ ] Moving a task's main container preserves existing secondary placements, except a secondary placement for the new main container is removed automatically.
- [ ] Main task status changes do not modify secondary placement statuses.
- [ ] Secondary placement status changes do not modify the task's main status.
- [ ] Listing a container's board returns main tasks and secondary tasks visible in that container.
- [ ] Each container board row identifies whether the task is main or secondary in the viewed container.
- [ ] Each container board row exposes the task's main container, main status, assignees, and viewed-container status.
- [ ] Task detail output exposes all secondary containers with their local statuses.
- [ ] Non-admin users can see tasks if they belong to the main container or at least one secondary container where the task is placed.
- [ ] Deleting a container with active or soft-deleted main tasks is rejected with 422.
- [ ] Deleting a container with active or soft-deleted secondary placements is rejected with 422.
- [ ] Deleting a status referenced by any task main status or secondary placement status is rejected with 422.
- [ ] Deleting a task soft-deletes the task and soft-deletes its secondary placements; list/get endpoints exclude soft-deleted tasks and placements.
- [ ] Secondary attach, detach, and secondary status changes write `task_activity_logs` rows with actor, container, status snapshots, and event type.
- [ ] Existing activity log behavior for create/delete/main status/main container move still works.
- [ ] Every new or changed action has Pest action tests and the affected suite passes.
- [ ] `vendor/bin/pint --dirty --format agent` is clean after backend implementation.

### Access model

- **Routes:** authenticated only. No public routes.
- **Authentication:** session (`auth`) for web routes and Sanctum token (`auth:sanctum`) for `/api/v1/` routes.
- **Authorization:** no new Spatie permissions in this slice. Existing authentication and admin/container-membership visibility rules apply.
- **Data sensitivity:** no new sensitive fields. Nested users remain limited to non-sensitive `UserData` fields such as id and name; user email/password are not exposed.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `AttachTaskToContainerData` | input | `app/Actions/Task/Data/` | `container_id`, optional `status_id`; validates secondary container exists, status belongs to that container when provided |
| `ChangeTaskSecondaryStatusData` | input | `app/Actions/Task/Data/` | `status_id` required; must belong to the placement container's status set |
| `ReorderTaskSecondaryPlacementData` | input | `app/Actions/Task/Data/` | `position` 0-based, optional `status_id` for atomic secondary status + position change |
| `TaskContainerPlacementData` | output | `app/Actions/Task/Data/` | `container: ContainerSummaryData`, `status: StatusData`, `sort_order`, `created_at`, `updated_at`; `#[TypeScript]` |
| `ContainerSummaryData` | output | `app/Actions/Container/Data/` | lightweight id, type, name payload for nesting without full container task lists; `#[TypeScript]` |
| `ContainerTaskData` | output | `app/Actions/Task/Data/` | board row for a viewed container: task fields, `is_main_container`, main container/status, viewed container/status, assignees/stakeholders, secondary placements; `#[TypeScript]` |
| `TaskData` | output | `app/Actions/Task/Data/` | extend existing payload with `main_container: ContainerSummaryData` and `secondary_placements: TaskContainerPlacementData[]`; `container_id` remains for backward-compatible main container id |
| `TaskActivityLogData` | output | `app/Actions/Task/Data/` | extend event enum support for secondary attach/detach/status events; no sensitive fields |

- Sensitive fields excluded: user email/password and any authentication fields.
- Existing `JsonResource` / `FormRequest` to remove: none.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/Task/ListContainerTasks.php` | `GET /containers/{container}/tasks` → `Web/ContainerController@tasks` | `GET /api/v1/containers/{container}/tasks` → `Api/ContainerController@tasks` | Returns `ContainerTaskData` rows for main and secondary tasks in the viewed container |
| `app/Actions/Task/AttachTaskToContainer.php` | `POST /tasks/{task}/secondary-containers` → `Web/TaskController@attachContainer` | `POST /api/v1/tasks/{task}/secondary-containers` → `Api/TaskController@attachContainer` | Creates one secondary placement; defaults status to first open status |
| `app/Actions/Task/DetachTaskFromContainer.php` | `DELETE /tasks/{task}/secondary-containers/{container}` → `Web/TaskController@detachContainer` | `DELETE /api/v1/tasks/{task}/secondary-containers/{container}` → `Api/TaskController@detachContainer` | Soft-deletes the placement; does not delete the task |
| `app/Actions/Task/ChangeTaskSecondaryStatus.php` | `PATCH /tasks/{task}/secondary-containers/{container}/status` → `Web/TaskController@changeSecondaryStatus` | `PATCH /api/v1/tasks/{task}/secondary-containers/{container}/status` → `Api/TaskController@changeSecondaryStatus` | Updates placement status only; appends to target secondary status group |
| `app/Actions/Task/ReorderTaskSecondaryPlacement.php` | `PATCH /tasks/{task}/secondary-containers/{container}/position` → `Web/TaskController@reorderSecondaryPlacement` | `PATCH /api/v1/tasks/{task}/secondary-containers/{container}/position` → `Api/TaskController@reorderSecondaryPlacement` | Reorders within secondary board; optional status change + position |
| `app/Actions/Task/UpdateTask.php` | existing `PUT /tasks/{task}` | existing `PUT /api/v1/tasks/{task}` | Preserve secondary placements on main container move, but remove placement for new main container |
| `app/Actions/Task/GetTask.php` | existing `GET /tasks/{task}` | existing `GET /api/v1/tasks/{task}` | Include main container and secondary placements |
| `app/Actions/Container/DeleteContainer.php` | existing `DELETE /containers/{container}` | existing `DELETE /api/v1/containers/{container}` | Reject if main tasks or secondary placements exist, including soft-deleted rows |
| `app/Actions/StatusSet/DeleteStatus.php` | existing `DELETE /statuses/{status}` | existing `DELETE /api/v1/statuses/{status}` | Reject if main task statuses or secondary placement statuses reference it |

- Transport exceptions: none. Every action is exposed on both web and API transports.
- Controllers remain thin: authorize/access-check, call action, return Data or redirect/no-content.
- Authorization lives in controllers or policies, not inside actions. Actions may still enforce domain invariants and return validation failures.

### Database & migrations

- Migration strategy:
  - This project is not in production and the current task/container migrations may be modified directly.
  - Keep the migration set clean: update existing migrations where that produces the intended final schema more clearly than adding corrective follow-up migrations.
  - The human will roll back current migrations before running `/backend-orchestrate`.
- New tables/columns/indexes:
  - `task_container_placements`
    - `id`
    - `task_id` FK to `tasks`, `cascadeOnDelete`
    - `container_id` FK to `containers`, `restrictOnDelete`
    - `status_id` FK to `statuses`, `restrictOnDelete`
    - `sort_order` unsigned integer default `0`
    - timestamps
    - soft deletes
    - partial unique index on `(task_id, container_id)` where `deleted_at IS NULL`, so each task/container pair has at most one active placement while historical soft-deleted placements remain possible
    - index `(container_id, status_id, sort_order)`
    - index `(task_id, container_id)`
    - index `status_id`
  - `task_activity_logs.event` enum values gain:
    - `secondary_container_attached`
    - `secondary_container_detached`
    - `secondary_status_changed`
- FK cascade behavior:
  - `task_container_placements.task_id` cascades on hard delete; normal task deletion is soft delete and should soft-delete placements in the action/model flow.
  - `task_container_placements.container_id` restricts hard delete.
  - `task_container_placements.status_id` restricts hard delete.
  - Existing `tasks.container_id` remains restrict-on-delete.
- Unique constraints:
  - No duplicate active placement for `(task_id, container_id)`, enforced by a PostgreSQL partial unique index where `deleted_at IS NULL` and guarded by the attach action with `withTrashed()` awareness.
  - Main container cannot also be a secondary placement, enforced by attach/update actions.
- Expected row growth (12 months): internal tool scale. Low thousands of tasks, likely low thousands of placement rows. Indexes above are sufficient.
- Destructive migrations: allowed against the current unpublished local migrations when they improve the final schema clarity. Existing `tasks.container_id`, `tasks.status_id`, and `tasks.sort_order` are still preserved conceptually as the main container/status/order fields.

Soft-delete behavior:

- Detaching a task from a secondary container soft-deletes the placement.
- Re-attaching a task to a container with a previously soft-deleted placement should restore and update that placement rather than creating a duplicate historical row.
- Deleting a task soft-deletes all active secondary placements in the same transaction.
- Container delete guard checks `tasks` with trashed rows and `task_container_placements` with trashed rows.

### Performance & scale

- Large-table queries → chunking/indexes:
  - Container board listings query main tasks and secondary placements with pagination.
  - Use indexes on `tasks(container_id, status_id, sort_order)` and `task_container_placements(container_id, status_id, sort_order)`.
- Eager loading required:
  - Board listing loads task `status`, `container`, `team`, `assignees`, `stakeholders`, and active `secondaryPlacements.container/status`.
  - Placement listing loads `task`, `container`, and `status` without relationship traversal in loops.
- Multi-table writes must be atomic, but the implementation should keep transaction handling out of the main business-flow readability path:
  - prefer small private action methods such as `createPlacementAtomically()` / `movePlacementAtomically()` when several writes must succeed or fail together;
  - use Laravel's database transaction support inside that helper as an implementation detail rather than exposing `DB::transaction()` throughout the action body.
  - attach secondary container;
  - detach secondary container;
  - change secondary status;
  - reorder secondary placement;
  - update task main container when it must remove a conflicting secondary placement;
  - delete task with placement soft-deletes.
- Queued jobs (>1s operations): none.
- Caching: none. This is low-traffic internal tooling and data changes frequently enough that cache invalidation would add unnecessary complexity.

### Risks & rollback

The main risk is conceptual complexity: a task now has one main status plus many secondary statuses. The backend must always return enough context for the frontend to avoid showing an ambiguous "status" without saying which container it belongs to. Mitigation: introduce `ContainerTaskData` for board rows and use explicit names like `main_status`, `viewed_status`, and `secondary_placements`.

A second risk is accidental data loss when deleting containers or detaching tasks. Mitigation: container deletion is blocked if any active or soft-deleted main task or secondary placement exists, and detach soft-deletes placement rows.

Rollback is straightforward while the feature is unused: roll back the local migrations, remove `task_container_placements` from the clean migration set, remove the new enum values/actions/routes/Data additions, and return task listing to main-container-only behavior. Once users rely on secondary placements, rollback requires exporting or accepting loss of secondary board membership/status data.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — add `TaskContainerPlacement` model/factory, update the existing unpublished migrations where cleaner than adding follow-up migrations, add relationships, Data classes, actions, controllers, routes, delete/status guards, visibility updates, activity log event support, and generated TypeScript types. Covers all backend acceptance criteria except tests.
2. **frontend-agent** — n/a for this backend-only spec.
3. **tester-agent** — action tests expected under `tests/Feature/Actions/Task/` and updates under `tests/Feature/Actions/Container/` and `tests/Feature/Actions/StatusSet/`. Must cover attach/detach, duplicate/main-container guard clauses, default secondary status, invalid secondary status, secondary status independence, secondary reorder, main container move cleanup, board listing, visibility through secondary containers, container/status delete guards, task delete soft-deleting placements, and activity logging.
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip unless implementation changes public docs; generated TS/API payload changes are captured as frontend dependencies below.

### Human checkpoints

- Human rolls back existing local migrations before `/backend-orchestrate`, then runs `php artisan migrate` after backend implementation.

### Frontend dependencies (backend-only specs)

- Generated TypeScript updates for:
  - `TaskData`
  - `TaskContainerPlacementData`
  - `ContainerSummaryData`
  - `ContainerTaskData`
  - `TaskActivityLogData`
  - `TaskActivityEvent`
- New board endpoint: `GET /containers/{container}/tasks` and API equivalent.
- New task secondary-container mutation endpoints for attach, detach, secondary status change, and secondary reorder.
- Frontend must display status with container context:
  - main board rows show secondary containers/statuses;
  - secondary board rows show main container/status;
  - viewed-container status should be treated as the board column/status.

### ADR required?

No separate ADR required. This spec records the architectural decision: `tasks.container_id` remains the canonical main container, while `task_container_placements` adds secondary board membership with independent status/order.
