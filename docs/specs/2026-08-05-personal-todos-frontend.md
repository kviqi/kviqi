# Spec: Personal todos frontend (Inertia)

**Date:** 2026-08-05
**Author:** MKF
**Status:** Implemented
**Scope:** Full-stack

> **Note:** mentions of a TanStack Start client below are historical. See [ADR-0002](../adr/0002-agent-platform-and-deployment-model.md).

---

## Part 1 — Requirements

### Problem & goal

Personal todos backend already exists. Users need an Inertia UI that makes the inbox **always visible and fast**:

1. A dedicated **Todos** page (nav link).
2. A **breadcrumb-row control** on every authenticated app page showing the **next todo title** and opening a **global sheet** with the quick list.
3. From a container task, **Add to my todos** with a small modal for personal fields.

Goal: answer “what should I do next?” without leaving the current page, and support full manage/create/edit when needed.

### In scope

- Hardcoded **Todos** sidebar link (above container list; always present when user has a stack).
- Full page `todos/index` (and reuse/show detail via sheet/modal — dedicated `todos/show` page optional; prefer edit modal from list).
- Breadcrumb header (`AppSidebarHeader`): next-todo title (truncated) + control to open global todos sheet.
- Empty next-todo: rotate among ~5 fun phrases (client-side), e.g. “No todos — go relax”, “Take a chill pill”, “Go touch grass”, etc.
- Global sheet: default open list (title + deadline / todo_date hints), complete, open edit, add todo, link to full page.
- Full page: list + sort (`deadline` / `created_at_asc` / `created_at_desc`), toggle include completed, create/edit, complete/reopen/delete.
- Shared create/edit UI (modal or nested sheet): title, description, deadline, todo_date, remind_at; optional linked-task summary (read-only when linked).
- Task detail: **Add to my todos** → simple modal prefilled with task title + `task_public_id`; personal description/deadline/todo_date/remind_at.
- Small backend glue:
  - Share lean `next_todo` on Inertia pages (`HandleInertiaRequests`).
  - Ensure list is fetchable for the sheet without a full page visit (`wantsJson` on web `GET /todos` and/or client `useHttp` against existing JSON surface).
  - After mutations, refresh `next_todo` + page/sheet todos (`only` / shared prop reload).

### Out of scope

- TanStack Start client (API already ready).
- Comment-linked todos.
- Custom drag-and-drop order.
- Changing `/api/v1/navigation` to pin todos (hardcoded sidebar instead).
- Push/email reminder delivery.
- Sharing todos.
- Status sets / assignees / subtasks on todos.
- Dedicated heavy analytics for completed todos.

### Acceptance criteria

- [ ] Authenticated stack user sees a **Todos** item in the sidebar above containers; it navigates to `/todos`.
- [ ] On every app layout page with breadcrumbs header, the top-right shows either the **next open unsnoozed todo title** or a **rotating empty-state phrase**.
- [ ] Clicking the header control opens a **sheet** listing personal todos (loaded on open, not on every page load).
- [ ] From the sheet the user can complete a todo, open edit, create a new standalone todo, and navigate to the full Todos page.
- [ ] Full Todos page lists todos with default deadline sort; user can switch sort and optionally show completed.
- [ ] Create/edit is available from page and sheet via the same fast modal/sheet form.
- [ ] From task detail, **Add to my todos** opens a simple modal; submit creates a task-linked todo without mutating the shared task.
- [ ] Completing the current next todo updates the header title after success.
- [ ] Empty header phrases rotate (stable per empty session is fine — e.g. pick one at random when `next_todo` is null).
- [ ] Existing backend policies/routes are used; no duplicate business logic in the frontend.

### Access model

- **Routes:** authenticated (`auth`, `verified`, `has.stack`) — existing `/todos*` web routes.
- **Authentication:** session (Inertia).
- **Authorization:** existing `TodoPolicy` / `TaskPolicy::view` for task-link create.
- **Data sensitivity:** personal titles/descriptions; only the owning user’s todos appear (backend-enforced).

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `TodoData` | output | existing | list + edit payloads |
| `CreateTodoData` | input | existing | standalone + `task_public_id` |
| `UpdateTodoData` | input | existing | full replace fields |
| `ListTodosData` | input (query) | existing | filters + sort |
| `NextTodoData` (new) | output | `app/Actions/Todo/Data/` | lean: `public_id`, `title` only — shared Inertia prop |
| `GetNextTodo` (new action) | — | `app/Actions/Todo/` | first item of default list order, or null |

- Sensitive fields excluded: internal ids (already excluded on `TodoData`)
- Existing `JsonResource` / `FormRequest` to remove: none
- Frontend uses generated TS types from `typescript:transform`

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| existing Todo CRUD/complete/reopen | already registered | already registered | frontend consumes via Wayfinder + Inertia Form / router / `useHttp` |
| `Todo/GetNextTodo` (new) | n/a (shared prop only) | optional later | used from `HandleInertiaRequests` only in v1 |

**Web list for sheet:**

- Extend `Web\TodoController@index`: if `$request->wantsJson()`, return `ListTodos` collection as JSON (same pattern as task subtasks). Inertia page render unchanged otherwise.
- Sheet uses `useHttp` (or equivalent) to `GET /todos?...` with `Accept: application/json`.

**Shared prop:**

```php
// HandleInertiaRequests (when user has stack)
'next_todo' => fn () => GetNextTodo->handle($user) // NextTodoData|null
```

- Transport exceptions: `GetNextTodo` shared-prop-only in v1 (API clients can use `GET /api/v1/todos` and take first item). Justification: avoids a one-off endpoint until TanStack needs it.

### Database & migrations

- none

### Performance & scale

- `next_todo`: single indexed query (`user_id` + filters + order + `limit 1`); share as deferred/lazy closure like sidebar.
- Sheet list: fetched only when sheet opens; default excludes completed/snoozed.
- After mutations: `router.reload({ only: [...] })` or re-fetch sheet list + invalidate shared `next_todo` via Inertia reload of shared data.
- No queues/caching.

### Risks & rollback

- **Stale next_todo in header** after complete → always reload shared `next_todo` on mutation success.
- **Sheet vs page double sources of truth** → both call same endpoints; sheet refetches on open.
- **Empty phrase flicker** → choose phrase once when `next_todo` becomes null (don’t reshuffle every render).
- **Rollback:** remove UI components + shared prop + `GetNextTodo`; backend todos remain.

### Challenge / alternatives

- **Share full todo list on every page:** rejected (D) — too heavy.
- **Pin via `/navigation` API:** deferred; hardcoded sidebar is enough and always-on.
- **Dedicated `todos/show` Inertia page:** optional; edit modal from lists is faster (F). Keep web `show` route for deep links / future; UI may open edit modal when visiting show or redirect to index with selected id — prefer opening edit modal from list for v1; `show` can render a thin page that embeds the same editor or redirects to index.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — `NextTodoData`, `GetNextTodo`; share `next_todo` in `HandleInertiaRequests`; `Web\TodoController@index` JSON when `wantsJson()`; Pint + `typescript:transform`.
2. **frontend-agent** — sidebar Todos link; `AppSidebarHeader` next-todo + sheet trigger; global todos sheet; `todos/index` page; shared todo form modal; task-detail “Add to my todos”; Wayfinder wiring; empty-state phrase rotation helper.
3. **tester-agent** — action tests for `GetNextTodo` (order, filters, null when empty); optional feature coverage if any new validation.
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip (no user-facing docs/ADR).

### Human checkpoints

- none (no migration, no new packages)

### Frontend dependencies (backend-only specs)

n/a — this is the frontend (+ glue) spec. Consumes existing Todo Data types + new `NextTodoData`.

### ADR required?

no

### UX notes (for frontend-agent)

**Header (`AppSidebarHeader`):**
- Left: existing trigger + breadcrumbs.
- Right: truncated next title (or rotating empty phrase) + button/icon to open sheet. Entire right cluster clickable to open sheet is OK if accessible.

**Empty phrases (examples — frontend may refine copy):**
1. No todos — go relax
2. Take a chill pill
3. Go touch grass
4. Inbox zero — enjoy it
5. Nothing due — make some coffee

**Sheet:**
- Header: “Todos” + link “Open full page”
- List rows: title, optional deadline/todo_date, complete control, click row → edit
- Footer/primary: Add todo

**Page:**
- Title + Add
- Sort select + “Show completed” toggle (query params on `/todos`)
- Same row actions as sheet

**Task “Add to my todos” modal fields:** title (default task title, editable), description, deadline, todo_date, remind_at — keep layout compact (single column).
