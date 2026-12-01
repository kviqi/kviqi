# Spec: Task sheet comments tab (vertical rail)

**Date:** 2026-08-05
**Status:** Implemented
**Scope:** Full-stack

---

## Part 1 — Requirements

### Problem & goal

The task sheet is a single scroll of task fields. Users need Slack-style comments **inside the same sheet**, reachable via a ClickUp-like **vertical icon rail** with two tabs: existing task data, and comments.

Backend comment APIs already exist (`docs/specs/2026-08-05-task-comments-backend.md`). This feature adds the Inertia UI plus a tiny backend signal so the Comments tab can show a **dot when any comments exist** without loading the full thread on every board row.

### Locked decisions

| Topic | Decision |
|---|---|
| Tabs | Vertical Lucide rail: **Task** (`ClipboardList`) then **Comments** (`MessageSquare`) |
| Indicator | Simple **dot** when `comments_count > 0` (no unread state) |
| Comments UI | **Full**: list threads, create/reply, reactions, edit/delete own, add comment → personal todo |
| Mentions | Simple `@` autocomplete from container/stack members |
| Load strategy | Board/sheet gets lean `comments_count`; full thread loaded when Comments tab is selected (`useHttp`) |
| Unsaved task form | Stays mounted when switching tabs; existing close/unsaved prompt unchanged |

### In scope

**Frontend**
- Vertical tab rail on the task sheet/panel (narrow column, active state highlight, Lucide icons).
- Tab 1: existing task sheet content (header/footer stay shared as appropriate).
- Tab 2: comments panel — roots + one-level replies; composer; reply; 👍/❤️/😂 toggle; edit/delete own; “Add to todo” → existing todo modal pattern with comment link.
- `@` mention autocomplete (members available to the user for this task/container).
- Dot badge on Comments icon when `comments_count > 0`.
- After comment mutations, refresh thread and bump/refresh `comments_count` (reload task props or local increment).

**Backend (glue only)**
- Add `comments_count: int` to `ContainerTaskData` (and map in `fromModel` / list query via `withCount('comments')` or equivalent on non-deleted comments).
- Ensure count excludes soft-deleted comments (and does not count replies under deleted roots inconsistently — count all non-deleted comments, or roots only; **prefer all non-deleted comments**).
- No new comment endpoints unless a lean members-for-mention list is missing (reuse stack users / container members already on page or sidebar).

### Out of scope

- Unread / “new since last visit” indicators.
- Extra rail tabs (activity, GitHub, apps, etc.).
- File attachments on comments.
- Realtime/websockets.
- Nested reply-to-reply.
- Changing comment backend contracts beyond `comments_count` (and optional tiny mention-helpers if needed).

### Acceptance criteria

- [ ] Task sheet shows a vertical icon rail with Task + Comments tabs (Lucide).
- [ ] Selecting Task shows the existing task editor UI.
- [ ] Selecting Comments shows the comments panel for that task.
- [ ] Comments icon shows a **dot** iff the task has at least one non-deleted comment (`comments_count > 0`).
- [ ] Opening Comments loads the thread via existing `GET /tasks/{task}/comments` (JSON / `useHttp` / `wantsJson` as needed).
- [ ] User can post a root comment and reply to a root (not to a reply).
- [ ] User can toggle 👍 / ❤️ / 😂 (one reaction per user).
- [ ] Author can edit/delete own comments; UI reflects soft-delete by removing from list.
- [ ] User can turn a comment into a personal todo in one click (calls `POST /comments/{comment}/todo`; optional mini confirm/fields matching existing “add to todos” simplicity).
- [ ] `@` autocomplete suggests members; selected mentions send `mentioned_user_emails` (and body with readable `@Name`).
- [ ] Switching tabs does not wipe unsaved task form state.
- [ ] Empty comments state has copy + CTA to write the first comment.
- [ ] Web board task payloads include `comments_count` so the dot works before the Comments tab is opened.

### Access model

- **Routes:** existing authenticated comment + todo-from-comment routes; no new public routes.
- **Authentication:** session (Inertia).
- **Authorization:** existing `TaskPolicy` / `TaskCommentPolicy` / `TodoPolicy`.
- **Data sensitivity:** comment bodies; owner-scoped todos when creating from comment.

### Data contracts (Spatie Data)

| Class | Direction | Change |
|---|---|---|
| `ContainerTaskData` | output | **Add** `comments_count: int` (`#[TypeScript]`) |
| Existing `TaskCommentData` etc. | output/input | Reuse as-is |
| `CreateTodoFromCommentData` | input | Reuse |

- Sensitive fields excluded: unchanged
- FormRequest/JsonResource to remove: none

**Frontend dependency:** regenerated `ContainerTaskData` + existing comment types.

### Actions & routes

| Action | Web | API | Notes |
|---|---|---|---|
| Existing comment CRUD/react/todo | already registered | already registered | FE via Wayfinder + `useHttp` / Inertia |
| List/board task mapping | — | — | `withCount` comments where `deleted_at` null |

**Web comments JSON:** If `Web\TaskCommentController@index` does not yet return JSON for XHR, mirror the todos/subtasks `wantsJson()` pattern so the sheet can load without a full Inertia page.

- Transport exceptions: none for comment APIs; `comments_count` is payload enrichment only.

### Database & migrations

- none (count via query/`withCount`)

### Performance & scale

- Board list: `withCount(['comments' => fn ($q) => $q->whereNull('deleted_at')])` — avoid N+1.
- Full thread: load only when Comments tab selected (or when sheet opens **and** user already on Comments — default tab is Task).
- Mentions autocomplete: use members already on container prop / sidebar users — no unbounded fetch.
- After post/delete: refetch comments list; update local/dot count from response length or reload task `only` if available.

### Risks & rollback

- **Stale dot** after posting while staying on Comments — refetch list and set count from data.
- **Heavy board query** — `withCount` is cheap vs loading bodies.
- Rollback: remove rail UI; drop `comments_count` field from Data.

### Challenge / alternatives

- **Fetch full comments on every sheet open for the dot:** rejected — wasteful; `comments_count` is enough.
- **Horizontal tabs:** rejected — user wants vertical ClickUp-style rail.
- **Defer reactions/todo:** rejected — full implementation requested.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — add `comments_count` to `ContainerTaskData` + list/show mapping (`withCount`); ensure web comments index supports `wantsJson()` if missing; Pint + `typescript:transform`.
2. **frontend-agent** — vertical rail layout in task sheet; task tab = existing form body; comments tab panel (list, composer, reply, reactions, edit/delete, add-to-todo, @autocomplete); wire Wayfinder; empty/loading states; preserve form state across tabs.
3. **tester-agent** — action/unit coverage that `ContainerTaskData` / list includes correct `comments_count` (exclude soft-deleted); optional comment JSON wantsJson if new.
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip.

### Human checkpoints

- none (no migration)

### Frontend dependencies (backend-only specs)

n/a — this is the UI spec. Consumes comment APIs + new `comments_count`.

### ADR required?

no

### UX notes (for frontend-agent)

**Rail**
- Narrow vertical strip on the sheet edge (ClickUp-like): stacked icon buttons, muted icons, active = subtle filled rounded square.
- Comments icon: absolute **dot** (small circle) when `comments_count > 0` — not a numeric badge.

**Layout**
- Sheet body: `flex` row — rail | active panel.
- Header (title/close) and footer (Save / Move / …) remain outside the tab panel or always visible with Task actions; Comments tab does not need Save footer — hide or keep task footer only on Task tab (prefer **task footer only on Task tab**).

**Comment row** (from prior design reference)
- Avatar + author name + relative/absolute timestamp.
- Body with mention chips.
- Actions: reaction toggles + reply + add-to-todo (and edit/delete for author).
- Replies indented under root (one level).

**Composer**
- Textarea + send; `@` opens member list; submitting includes `mentioned_user_emails`.
