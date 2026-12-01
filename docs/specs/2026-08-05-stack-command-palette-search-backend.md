# Spec: Stack command-palette search (backend only)

**Date:** 2026-08-05
**Status:** Implemented
**Scope:** Backend-only

---

## Part 1 — Requirements

### Problem & goal

Authenticated stack users need a fast **Cmd+K-style search API** that finds work across their workspace: tasks, containers, comments, and personal todos. Results must never leak another stack’s data, and task/comment hits must respect the same container-membership visibility rules as existing list actions.

This backend installs Scout’s **database** driver on the searchable models, exposes one shared search action on web + API, and returns lean hit payloads so a later frontend command palette can navigate (comments → parent task) and merge client-side **actions** (add task, open todo modal) separately.

### Locked decisions

| Topic | Decision |
|---|---|
| Engine | Laravel Scout with `SCOUT_DRIVER=database` (package already installed) |
| Min query | `q` trimmed length **&lt; 3** → return empty groups (HTTP 200), do not run Scout |
| Types (v1) | **tasks**, **containers**, **comments**, **todos** |
| Result shape | **Grouped** `SearchResultsData` with four arrays (not a flat mixed list) |
| Per-type limit | **8** hits each |
| Soft deletes | Soft-deleted tasks, containers, and comments are never returned |
| Todos | Current user’s todos only; include completed (flag `is_completed` on hit) so they remain findable |
| Comment click | Hit includes `task_public_id` (+ main `container_public_id`) so UI can open the task |
| Visibility | Mirror `ListTasks` / `ListContainers`: stack scope + membership (stack admin = all in stack; platform admin = all) |
| Actions in palette | **Out of backend** — frontend command registry only |
| Meilisearch | Out of v1; Scout API keeps upgrade path |

### In scope

- Publish/configure Scout for the database engine (`config/scout.php`, `.env.example` `SCOUT_DRIVER=database`).
- `Searchable` on `Task`, `Container`, `TaskComment`, `Todo` with `toSearchableArray()` + Scout column strategy attributes.
- Full-text indexes on searchable text columns (additive migrations).
- `Search` action + Spatie Data contracts + `Web`/`Api` `SearchController`.
- Stack + membership (and todo ownership) constraints applied in Scout `query()` callbacks — never trust Scout alone for tenancy.
- Action tests for min length, stack isolation, membership visibility, soft-delete exclusion, todo ownership, comment→task ids, and limits.

### Out of scope

- Frontend Cmd+K UI, keyboard shortcuts, command registry (“Add task”, “Add todo”).
- Meilisearch / Algolia / Typesense.
- Searching users, teams, status sets, sprint series, activity logs, reactions, mentions-as-entities.
- Typo tolerance, facets, highlighting markup, “recent” / empty-query shortcuts.
- Changing create-task / create-todo endpoints (palette only *opens* existing flows later).
- Queued Scout sync jobs (database driver searches live columns; no external index).

### Acceptance criteria

- [ ] `GET` search with `q` of length 0–2 returns empty `tasks`, `containers`, `comments`, `todos` arrays (200).
- [ ] `q` length ≥ 3 returns up to 8 hits per type, relevance-ordered by Scout’s database engine.
- [ ] Task hits are limited to the user’s visible tasks (same rules as `ListTasks`); never another stack.
- [ ] Container hits are limited to the user’s visible containers (same rules as `ListContainers`).
- [ ] Comment hits only for comments on tasks the user can view; soft-deleted comments excluded; each hit includes `task_public_id` and main `container_public_id`.
- [ ] Todo hits only for the authenticated user; may include completed; never another user’s todos.
- [ ] Soft-deleted tasks/containers do not appear.
- [ ] Public payloads use opaque `public_id`s only (no internal numeric ids).
- [ ] Web and API call the same `Search` action.
- [ ] Action tests cover the criteria above (including cross-stack negative cases).

### Access model

- **Routes:** authenticated only (default-deny).
- **Authentication:** session (web: `auth`, `verified`, `has.stack`) and Sanctum (API: `auth:sanctum`, `has.stack`).
- **Authorization:** no new Spatie permission strings. Controller may authorize a trivial `viewAny`-style gate or simply require auth + stack; **data visibility is enforced inside the action** via the same stack/membership/ownership constraints as list actions. Platform admins bypass stack filters consistently with `ListTasks` / `ListContainers`.
- **Data sensitivity:** titles, descriptions, and comment bodies are workspace (or personal) content; exclude internal `id` / FK integers from public Data. Do not return another user’s todo content.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `SearchQueryData` | input (query) | `app/Actions/Search/Data/` | `q: string` (required, string; min-length behavior handled in action — prefer not 422 so typeahead stays quiet) |
| `SearchResultsData` | output | `app/Actions/Search/Data/` | grouped arrays |
| `SearchHitData` | nested output | `app/Actions/Search/Data/` | one shape for all types |
| `SearchHitType` | enum | `app/Enums/` | `Task`, `Container`, `Comment`, `Todo` (backed string) |

**`SearchResultsData`:**

- `tasks: SearchHitData[]`
- `containers: SearchHitData[]`
- `comments: SearchHitData[]`
- `todos: SearchHitData[]`

**`SearchHitData` fields:**

| Field | Type | Notes |
|---|---|---|
| `type` | `SearchHitType` | discriminator |
| `public_id` | `string` | hit’s own public id |
| `title` | `string` | primary label (task title, container name, todo title, or truncated comment body / “Comment on {task}”) |
| `subtitle` | `string\|null` | secondary line (container name, task title for comments, todo description snippet, etc.) |
| `task_public_id` | `string\|null` | set for **comment** (required) and **todo** when linked; null otherwise |
| `container_public_id` | `string\|null` | main container for task/comment hits; the container itself for container hits; null for standalone todos |
| `is_completed` | `bool\|null` | set for **todo** hits only; null for other types |
| `snippet` | `string\|null` | optional short body/description excerpt (esp. comments); may duplicate subtitle — prefer `snippet` for body excerpt and `subtitle` for context (e.g. task title) |

- Sensitive fields excluded: internal numeric ids, raw stack ids, user emails
- Existing `JsonResource` / `FormRequest` to remove: none

**Frontend dependency:** all `#[TypeScript]` Data classes + `SearchHitType` enum above.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/Search/Search.php` | `GET /search` → `Web/SearchController@show` | `GET /api/v1/search` → `Api/SearchController@show` | query: `SearchQueryData`; both return `SearchResultsData` JSON |

- Controllers: authorize authenticated stack user, validate/resolve `SearchQueryData` from query string, call `Search::handle($user, $data)`.
- Transport exceptions: **none**.
- Response is JSON on both transports (palette uses XHR/`useHttp`, not an Inertia page).

**Action behavior:**

1. Trim `q`. If `mb_strlen(q) < 3`, return empty `SearchResultsData`.
2. Run four Scout searches in parallel conceptually (sequential in PHP is fine):

| Model | Searchable fields (suggested) | Scout `query()` scope |
|---|---|---|
| `Task` | `public_id` (prefix), `title`, `description` (fullText) | Same visibility as `ListTasks` |
| `Container` | `public_id` (prefix), `name`, `description` (fullText) | Same visibility as `ListContainers` |
| `TaskComment` | `public_id` (prefix), `body` (fullText) | Soft-delete excluded; `whereHas` task with `ListTasks` visibility |
| `Todo` | `public_id` (prefix), `title`, `description` (fullText) | `where('user_id', $user->id)` (platform admin: all todos **or** still only own — **own only** even for platform admin unless `is_admin` already bypasses elsewhere; match `Todo` route binding: admins may see any — **mirror Todo binding**: platform admin unrestricted, others `user_id`) |

3. `take(8)` per type; map to `SearchHitData` with eager-loaded relations as needed (`task.container` for comments, `container` for tasks).
4. Do not invent palette commands server-side.

### Database & migrations

- **Scout config:** publish `config/scout.php` if missing; document `SCOUT_DRIVER=database`.
- **No new tables.**
- **Additive full-text indexes** (MySQL/MariaDB/PostgreSQL as supported by the app’s DB):

| Table | Index columns |
|---|---|
| `tasks` | `fullText(['title', 'description'])` (and ensure `public_id` remains uniquely indexed — already) |
| `containers` | `fullText(['name', 'description'])` |
| `task_comments` | `fullText(['body'])` |
| `todos` | `fullText(['title', 'description'])` |

- Models use `#[SearchUsingFullText([...])]` / `#[SearchUsingPrefix(['public_id'])]` on `toSearchableArray()` per Laravel Scout database-engine docs.
- FK / unique: unchanged.
- Expected row growth (12 months): low thousands of tasks/comments; search stays fine with FTS + membership filters.
- Destructive migrations: **none**.

### Performance & scale

- Cap 8 per type; no unbounded `get()`.
- Eager-load only what hits need for titles/subtitles (avoid N+1 on comment→task→container).
- No multi-table writes; no transactions required.
- Queued jobs: **none** for v1 database driver.
- Caching: **none**.
- Optional later: debounce is a frontend concern; backend may add light rate limiting via existing `throttle:api` on API routes (apply same family of throttle as other read APIs).

### Queue jobs

- **none**

### Risks & rollback

- **Tenancy bug in Scout query callback** → cross-stack leak — mitigate with explicit tests (two stacks, assert empty) and reuse the same visibility predicates as list actions (extract shared query scopes/helpers if duplication is painful).
- **Full-text index unsupported on some local DB modes** — confirm Herd MySQL/Postgres supports `fullText()`; if a driver fails, fall back to Scout default `LIKE` strategy without FTS attributes (document in human checkpoint).
- **Comment body noise** → long bodies clutter titles — truncate `title`/`snippet` server-side (~80–120 chars).
- **Rollback:** remove routes/controllers/actions/Searchable traits/config; reverse FTS migrations. No data loss beyond dropped indexes.

### Challenge / alternatives

- **Simplest alternative:** raw `whereFullText` / `LIKE` without Scout — fewer moving parts, but loses the Scout upgrade path to Meilisearch when typo-tolerant Cmd+K is needed. **Rejected** given explicit Scout choice and installed package.
- **Meilisearch now:** better typeahead polish; more ops + filterable tenancy risk. **Deferred.**
- **Flat hit list:** slightly harder for the UI to section; grouped arrays are clearer for Cmd+K. **Chosen.**
- **422 on short `q`:** noisier for typeahead; empty 200 is better. **Chosen.**

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — Scout config (`database` driver); `Searchable` on Task, Container, TaskComment, Todo; FTS migrations; `Search` action + Data + enum; Web/Api `SearchController` + routes; shared visibility helpers if needed to avoid copying `ListTasks`/`ListContainers` predicates incorrectly.
2. **frontend-agent** — n/a (separate Cmd+K / command-registry spec later).
3. **tester-agent** — `tests/Feature/Search/SearchTest.php` (or Actions-oriented Pest files per project convention): min length, stack isolation, membership, soft deletes, todo ownership, comment task/container ids, per-type limit, web+API smoke if required by convention (prefer action tests only).
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip (API contract is `#[TypeScript]` Data; no user-facing docs unless Scramble needs a note — optional follow-up).

### Human checkpoints

- Confirm `.env` has `SCOUT_DRIVER=database` (and `.env.example` updated).
- Run FTS migrations (`php artisan migrate`) after backend lands.
- If `fullText()` fails on the local engine, pause and switch those columns to Scout’s default `LIKE` strategy before merging.

### Frontend dependencies (out of scope)

- `SearchQueryData`, `SearchResultsData`, `SearchHitData`, `SearchHitType` (generated TS).
- `GET /search` and `GET /api/v1/search` for the Cmd+K palette XHR.
- Navigation expectations: comment/todo-with-task hits expose `task_public_id` (+ `container_public_id` when present).
- Palette **actions** (add task / open todo modal) remain 100% frontend — not returned by this API.

### ADR required?

no
