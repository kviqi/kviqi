# Spec: Sprint series backlog and planned sprint promotion (backend-only)

**Date:** 2026-07-09
**Author:** n/a
**Status:** Implemented
**Scope:** Backend-only

---

## Part 1 — Requirements

### Problem & goal

Sprint planning needs a canonical backlog per sprint series and a fast backend path to promote backlog tasks into planned sprint work. Today, sprint series create sprint containers but not a required backlog container, and creating an upcoming sprint is blocked while a current sprint is still active. This slows planning and encourages manual, inconsistent workflows.

Goal: every newly created sprint series always includes exactly one backlog container, and backlog tasks can be moved to current or upcoming sprint via dedicated backend actions/routes that set the sprint as the task's main container.

### In scope

- Auto-create one backlog container when creating a sprint series.
- Backlog container defaults to statuses: `New`, `Unscoped`, `Backlog`, `Soon`.
- Backlog statuses remain user-editable through existing status-set/status flows.
- Enforce one backlog container per sprint series (required invariant).
- Prevent deleting the series backlog container unless deleting the entire sprint series.
- Add "promote from backlog to current sprint" action (main container move).
- Add "promote from backlog to upcoming sprint" action (main container move).
- Allow creating next sprint even if current sprint is not ended (upcoming planning support).
- Expose all new logic on both web and API transports.
- Update existing migrations (no new additive migration file), assuming `migrate:fresh` in non-production.

### Out of scope

- Frontend UX implementation (buttons, modal/prompt, confirmation flows, placement in UI).
- Changes to historical data migration strategy for existing sprint series.
- Reworking generic task move behavior outside backlog-to-sprint promotion actions.

### Acceptance criteria

- [ ] Creating a sprint series always creates: (a) first sprint container and (b) one backlog container linked to the same series.
- [ ] Backlog container has exactly default status names `New`, `Unscoped`, `Backlog`, `Soon` at creation time and can later be edited like any other container statuses.
- [ ] Series has exactly one backlog container (DB + domain invariant).
- [ ] Deleting backlog container directly is rejected with validation/authorization-safe error; deleting sprint series removes its backlog as part of cascade/transaction.
- [ ] New action/route moves a backlog task to current sprint by changing task main container to that sprint.
- [ ] New action/route moves a backlog task to upcoming sprint by changing task main container to that sprint.
- [ ] If upcoming sprint does not exist, backend returns response metadata indicating "create upcoming sprint" option so frontend can prompt user.
- [ ] Creating upcoming sprint is allowed even while a current sprint is active.
- [ ] Promotion target status always resolves to target sprint's first `open` status.
- [ ] Web and API controllers both call shared actions for this behavior.

### Access model

- **Routes:** authenticated (private by default)
- **Authentication:** session (Inertia/web) and Sanctum token (API)
- **Authorization:** existing task/container/sprint-series policy checks (`view`, `update`, `delete`, `create`/`storeNextSprint` equivalents). For promotion: require `update` on task + membership/visibility to target sprint container in same stack.
- **Data sensitivity:** none beyond existing task/container fields; no new sensitive fields exposed.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `PromoteBacklogTaskData` | input | `app/Actions/Task/Data/` | includes target mode (`current` / `upcoming`) and prompt-confirm flag if needed |
| `PromoteBacklogTaskResultData` | output | `app/Actions/Task/Data/` | includes moved task payload and optional prompt metadata when upcoming sprint missing |
| `CreateSprintSeriesData` (updated) | input | `app/Actions/SprintSeries/Data/` | no UI change required; backlog auto-created internally |
| `SprintSeriesData` (updated) | output | `app/Actions/SprintSeries/Data/` | include `backlog_container` summary for frontend discovery |
| `ContainerSummaryData` (reuse/extend) | output | `app/Actions/Container/Data/` | used for current/upcoming/backlog references |

- Sensitive fields excluded: none
- Existing `JsonResource` / `FormRequest` to remove: none

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/SprintSeries/CreateSprintSeries.php` (update) | `POST /sprint-series` → `Web/SprintSeriesController@store` | `POST /api/v1/sprint-series` → `Api/SprintSeriesController@store` | now creates required backlog container + first sprint in one transaction |
| `app/Actions/SprintSeries/CreateNextSprintInSeries.php` (update) | `POST /sprint-series/{sprintSeries}/next-sprint` | `POST /api/v1/sprint-series/{sprintSeries}/next-sprint` | remove guard that blocks while current sprint exists; support planned/upcoming sprint |
| `app/Actions/Task/PromoteBacklogTaskToSprint.php` (new) | `POST /tasks/{task}/promote-from-backlog` | `POST /api/v1/tasks/{task}/promote-from-backlog` | main-container move only; target current/upcoming |
| `app/Actions/Container/DeleteContainer.php` (update) | `DELETE /containers/{container}` | `DELETE /api/v1/containers/{container}` | reject deletion of required series backlog container |

- Transport exceptions (exposed on only one): none

### Database & migrations

- New tables/columns/indexes:
  - Update existing sprint/container migrations to represent series backlog explicitly (recommended: `containers.sprint_series_role` enum/string with values like `sprint` / `backlog`; or equivalent invariant-safe marker).
  - Add unique constraint to guarantee one backlog per series (e.g., unique `(sprint_series_id, sprint_series_role)`).
  - Ensure `containers.sprint_series_id` remains indexed for lookup.
- FK cascade behavior:
  - Deleting `sprint_series` cascades to containers (including backlog).
  - Task/container relations remain existing behavior.
- Unique constraints:
  - Exactly one backlog container per sprint series.
- Expected row growth (12 months):
  - ~1 backlog container per series plus sprint cadence containers; linear with number of series and sprint frequency.
- Destructive migrations:
  - Yes (editing existing migration files by request). Rollback risk limited to dev/non-prod because `migrate:fresh` is planned.

### Performance & scale

- Large-table queries → chunking/indexes:
  - Backlog promotion target resolution uses indexed series/container lookups (`sprint_series_id`, role/type).
- Eager loading required:
  - Promotion action should eager load task main container, sprint series, and target sprint status set/statuses.
- Multi-table writes → `DB::transaction()`:
  - Required for sprint series create (series + first sprint + backlog + memberships).
  - Required for backlog promotion move (task container/status updates + related placement cleanup as existing move logic dictates).
- Queued jobs (>1s operations):
  - none
- Caching:
  - none

### Risks & rollback

If invariants are wrong, planning can break (missing backlog, duplicate backlog, wrong target sprint). If promotion mapping is wrong, tasks may land in unexpected statuses.

Rollback plan (dev): revert code + migration edits, run `php artisan migrate:fresh --seed` (or project-standard fresh flow), and re-run focused action tests.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — implement series backlog invariant, update sprint creation behavior, add promotion action/routes on web+api, update Data contracts.
2. **frontend-agent** — n/a (backend-only spec; frontend dependency list provided below).
3. **tester-agent** — add/extend action tests:
   - `CreateSprintSeriesTest`
   - `CreateNextSprintInSeriesTest`
   - new `PromoteBacklogTaskToSprintTest`
   - `DeleteContainerTest`/equivalent backlog-protection coverage
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip (no user-facing docs requested in this task).

### Human checkpoints

- Confirm migration-file edits are acceptable before implementation starts (requested: yes).
- Run `php artisan migrate:fresh` after backend implementation.
- Validate web/api consumer behavior for "create upcoming sprint?" prompt metadata.

### Frontend dependencies (backend-only specs)

- Generated TS updates for:
  - `SprintSeriesData` backlog reference field(s)
  - `PromoteBacklogTaskResultData` (including prompt metadata when upcoming sprint missing)
- New web/api Wayfinder route functions for backlog promotion endpoint(s).
- UI must implement prompt flow:
  - If backend indicates no upcoming sprint, prompt user to create one and then retry promotion.

### ADR required?

no
