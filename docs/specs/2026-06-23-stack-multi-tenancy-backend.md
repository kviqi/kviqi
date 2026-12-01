# Spec: Stack Multi-Tenancy & Public Container IDs (Backend-only)

**Date:** 2026-06-23
**Author:** MKF
**Status:** Implemented
**Scope:** Backend-only

> **Later changes:** invites replaced `POST /api/v1/users`, registration now creates a user only, and containers gained `stack` or `invited` visibility. See [backend requirements](../backend-requirements.md).

---

## Part 1 — Requirements

### Problem & goal

The app is currently a single-tenant internal tool: all containers, status sets, and teams are global, and `is_admin` is a platform-wide superuser flag. The product goal is a **multi-customer planning tool** where each customer workspace ("**stack**") is fully isolated.

API consumers should interact like ClickUp: pass only an opaque container id and a bearer token. If the container is in another stack or the user is not a member, the API returns **404** — never 403 — so resource existence is not leaked.

Key decisions:

- **One user belongs to exactly one stack**, permanently. Multi-stack membership is out of scope; a second stack requires a second user account (different email).
- **Signup is atomic:** one unauthenticated endpoint creates the stack, the first admin user, a default status set, and a default Backlog container, then returns a Sanctum token. There is no separate "create empty org" step — orphan stacks are avoided.
- **Stack admin vs member:** stack admins manage structure (containers, status sets, teams, membership). Members work inside containers they belong to. Platform `is_admin` remains for MKF internal ops only and bypasses stack checks.

> **Amended 2026-06-24** (see `2026-06-24-sprint-series-backend.md`): structural CRUD (containers, status sets, teams, sprint series) is open to **any stack member**. Stack admin is reserved for **user management** only until granular permissions exist. The authorization matrix below reflects the **original** design; implementation should follow the amended rule.
- **Container public IDs:** containers are addressed in URLs by an 8-character opaque `public_id` (not the internal integer `id`). Internal ids may still appear in nested payloads for now; route params use `public_id`.
- **Team stays a task label** ("responsible team"), scoped to a stack. Team ≠ Stack.
- **Pre-production migration policy:** the app is **not in production**. Implement schema changes by **editing existing migration files in place** — do **not** add new `add_*` / `alter_*` / backfill migrations. Fold new columns (e.g. `stack_id`, `public_id`, `is_admin`) into the original `create_*` migrations where they belong. After implementation, developers run `php artisan migrate:fresh` (or rollback + migrate) locally — not incremental alter migrations.

### Pre-production migration policy (mandatory)

This project is pre-production. The implementation agent **must**:

1. **Edit existing migrations directly** — update the original `create_*` files under `database/migrations/` rather than adding follow-up alter/backfill migrations.
2. **Merge split migrations where sensible** — e.g. fold `add_is_admin_to_users_table` into `create_users_table` and remove the standalone add migration.
3. **Add only net-new tables as new files** — e.g. `create_stacks_table.php` is fine because `stacks` did not exist before.
4. **No data backfill migrations** — seeders (`DatabaseSeeder`, `RegisterStack`) and factories provide dev data after a fresh migrate; do not write migrations that `UPDATE` existing rows.
5. **Document the fresh-migrate expectation** in human checkpoints below.

Migrations expected to be edited (not duplicated):

| File | Changes |
|---|---|
| `0001_01_01_000000_create_users_table.php` | add `stack_id`, `stack_role`, `is_admin` |
| `2026_06_12_145057_create_status_sets_table.php` | add `stack_id`; unique on `(stack_id, name)` |
| `2026_06_12_145046_create_teams_table.php` | add `stack_id`; unique on `(stack_id, name)` |
| `2026_06_12_145116_create_containers_table.php` | add `stack_id`, `public_id` |
| `2026_06_12_192442_add_is_admin_to_users_table.php` | **delete** — merged into users migration |

New file only:

| File | Purpose |
|---|---|
| `create_stacks_table.php` | new `stacks` table (before users FK) |


**Do not** start with "create org" alone — nobody owns it.

**Do not** require a separate "create stack" call after user registration — two-step onboarding is easy to get wrong and leaves half-created state.

**Do:** `POST /api/v1/register` (unauthenticated):

| Field | Notes |
|---|---|
| `stack_name` | Customer workspace name |
| `name` | Admin user's display name |
| `email` | Unique globally |
| `password` | Min 8 chars |

Creates atomically:

1. `stacks` row
2. `users` row with `stack_id`, `stack_role = admin`
3. Default status set (Todo open / In Progress active / Done done) owned by stack
4. Default Backlog list container with generated `public_id`
5. Sanctum token for the new user

Returns `RegisterStackResultData`: `{ token, user, stack, default_container }`.

Existing `POST /api/v1/auth/token` remains for returning users.

Stack admins invite/create additional users later via `POST /api/v1/users` (stack admin only, sets `stack_role = member`, assigns `stack_id` from auth user — user cannot specify another stack).

### In scope

- `Stack` model + CRUD read for own stack (`GET /api/v1/stack` — singular, derived from auth user).
- `users.stack_id` (required) + `users.stack_role` enum (`admin` | `member`).
- `stack_id` FK on: `containers`, `status_sets`, `teams`.
- `containers.public_id` — 8 uppercase alphanumeric chars, unique globally, generated on create.
- Custom route binding: `{container}` resolves by `public_id` **and** `stack_id = auth user's stack_id` **and** membership (non-admin) → else 404.
- Stack-scoped list queries for containers, status sets, teams, tasks.
- Authorization matrix using `stack_role` instead of global admin for tenant operations.
- `RegisterStack` action + API route.
- `CreateStackUser` action (stack admin creates member) + API route.
- Data classes updated: `ContainerData` exposes `public_id` as primary external id; route docs use public id.
- Edit existing create migrations in place for stack columns (see Pre-production migration policy); no alter/backfill migrations.
- 404-not-403 helper/policy pattern for cross-stack and non-member access.

### Out of scope

- Stack switching, multi-stack users, org invites by email link, SSO.
- Billing, domains, custom stack slugs/subdomains.
- `public_id` on tasks, status sets, teams in v1 (containers only — add later if needed).
- Self-service stack deletion.
- Frontend register page (backend contract only).
- Rate limiting.
- Replacing Fortify web registration (web can call same `RegisterStack` action later).

### Acceptance criteria

- [ ] `POST /api/v1/register` creates stack + admin + default status set + Backlog container + token atomically.
- [ ] Register rejects duplicate email globally (422).
- [ ] Every user has non-null `stack_id`; users cannot be moved between stacks.
- [ ] Stack admin can `POST /api/v1/users` to create members in their stack only.
- [ ] Stack member cannot create containers, status sets, teams, or users.
- [ ] Stack admin can CRUD containers, status sets, teams within their stack.
- [ ] `containers.public_id` is 8 chars, uppercase alphanumeric, unique, auto-generated.
- [ ] API routes use `{container}` = `public_id`; unknown/wrong-stack/non-member → **404**.
- [ ] `GET /api/v1/containers/{public_id}/tasks` works like ClickUp list tasks with token only.
- [ ] List endpoints never return rows from other stacks.
- [ ] Status set and team names unique **per stack**, not globally.
- [ ] Platform `is_admin` still bypasses all checks (internal ops).
- [ ] Schema changes live in edited create migrations only — no new alter/backfill migration files added.
- [ ] Action-level Pest tests; pint + phpstan clean.

### Access model

- **Routes:** `POST /api/v1/register` is public. All other `/api/v1/*` routes require Sanctum auth.
- **Authentication:** Sanctum bearer token. Token implies user → stack context.
- **Authorization:**
  - Platform admin: `is_admin = true` (Gate::before bypass).
  - Stack admin: `stack_role = admin` within own stack.
  - Stack member: read/write tasks in member containers; no structural admin.
  - Cross-stack or non-member resource access → **404** (model binding + policy), not 403.
- **Data sensitivity:** passwords never returned. Internal integer ids may appear in nested objects during transition; external route params use `public_id` for containers.

### Authorization matrix

| Ability | Platform admin | Stack admin | Stack member |
|---|---|---|---|
| Register new stack | yes (public endpoint) | — | — |
| View own stack metadata | yes | yes | yes |
| Create users in stack | yes | yes | no |
| CRUD status sets / teams | yes | yes | no |
| CRUD containers | yes | yes | no |
| Sync container membership | yes | yes | no |
| View container (member) | yes | yes (all in stack) | yes (member only) |
| CRUD tasks in member container | yes | yes | yes |
| View container (non-member, same stack) | yes | yes | **404** |
| Any cross-stack resource | yes | **404** | **404** |

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `RegisterStackData` | input | `app/Actions/Stack/Data/` | stack_name, name, email, password |
| `RegisterStackResultData` | output | `app/Actions/Stack/Data/` | token, user, stack, default_container |
| `StackData` | output | `app/Actions/Stack/Data/` | id, name, created_at |
| `CreateStackUserData` | input | `app/Actions/Stack/Data/` | name, email, password, stack_role? (default member) |
| `ContainerData` | output | update | add `public_id`; document as external id |
| `UserData` | output | update | add stack_role (not stack_id on public payloads) |

### Actions & routes

| Action | API route | Notes |
|---|---|---|
| `RegisterStack` | `POST /api/v1/register` | public; creates stack + admin + defaults + token |
| `GetStack` | `GET /api/v1/stack` | current user's stack |
| `CreateStackUser` | `POST /api/v1/users` | stack admin only |
| `ListStackUsers` | `GET /api/v1/users` | stack admin only |
| Existing container/task routes | unchanged paths, `{container}` binds by `public_id` | 404 scoping |

Web routes: defer Inertia register page; optionally add `Web\StackController` stubs calling same actions.

### Database & migrations

**Approach:** edit existing create migrations in place (see Pre-production migration policy). Do **not** add alter or data-backfill migrations.

**New table `stacks`** (new migration file, must run before `users`):

| Column | Type | Notes |
|---|---|---|
| id | bigint PK | internal |
| name | string | display name |
| timestamps | | |

**Edit `create_users_table`** (merge in former `add_is_admin` migration; delete that file):

| Column | Type | Notes |
|---|---|---|
| stack_id | FK → stacks, NOT NULL | |
| stack_role | string enum admin/member | default member |
| is_admin | boolean | default false; platform superuser |

**Edit `create_containers_table`, `create_status_sets_table`, `create_teams_table`:**

| Column | Type | Notes |
|---|---|---|
| stack_id | FK → stacks, NOT NULL | all three tables |
| public_id | char(8) unique | **containers only** |

**Indexes (in the edited create migrations):**

- unique (`stack_id`, `name`) on status_sets and teams (replace global unique on name)
- unique (`public_id`) on containers
- index (`stack_id`) on all scoped tables

**Dev data after fresh migrate:**

- Use `RegisterStack` or updated seeders — not migration backfills.
- `DatabaseSeeder` may call seeders that assume a stack exists, or document that register is the primary onboarding path.

**Public id generation:**

- Charset: `0123456789ABCDEFGHJKLMNPQRSTUVWXYZ` (32 chars, no I/O/1/0 ambiguity).
- Length: 8 → ~1 trillion combinations.
- Loop until unique on `containers.public_id`.
- Helper: `App\Actions\Container\Helpers\GenerateContainerPublicId`.

**FK cascade:**

- Deleting a stack is out of scope (blocked or not implemented).
- Deleting a user: unchanged (detach pivots).

### 404-not-403 pattern

1. **Route binding** — `Container::resolveRouteBinding($value)`:
   - Query `where('public_id', $value)->where('stack_id', auth()->user()->stack_id)`.
   - For members: also require `container_user` membership unless stack admin/platform admin.
   - Return `null` → Laravel 404.

2. **Tasks** — resolve by internal id but verify task's container (main or secondary) is in stack and visible; else 404.

3. **Policies** — prefer binding scoping; policies handle edge cases. Never `abort(403)` for "exists but denied" on show routes.

### Performance & scale

- All list queries add `where('stack_id', $user->stack_id)` — indexed.
- Public id lookup indexed unique — O(1).
- RegisterStack: one transaction (stack, user, status set, statuses, container, token).

### Risks & rollback

- **Risk:** Missing stack scope on one query leaks cross-tenant data. Mitigation: central `BelongsToStack` trait/global scope on stack-scoped models + audit all list actions.
- **Risk:** Route binding regression breaks web routes using numeric ids. Mitigation: web routes also switch to public_id, or bind both during transition (prefer single public_id everywhere).
- **Rollback:** revert code and run `migrate:fresh` locally; pre-production only — no production rollback plan needed.

---

## Part 2 — Execution plan

### Phase 1 — Foundation (backend-agent)

1. **Edit migrations in place:** new `create_stacks_table`; edit users/containers/status_sets/teams create migrations; delete merged `add_is_admin` migration.
2. Models: Stack, BelongsToStack trait, StackRole enum, User relations.
3. RegisterStack action + POST /api/v1/register.
4. GenerateContainerPublicId helper; public_id on container create.
5. Container route binding by public_id + stack + membership → 404.
6. Stack-scope all list actions (containers, status sets, teams, tasks).
7. Replace tenant CRUD authorization: stack_admin replaces is_admin for structural ops.
8. Update ContainerData and related payloads.

### Phase 2 — Users & polish (backend-agent)

1. CreateStackUser, ListStackUsers, GetStack actions + routes.
2. Update seeders (remove hardcoded global admin; document register flow).
3. Scramble/docs update for register + public_id paths.

### Dispatch steps

1. **backend-agent** — Phase 1, then Phase 2 after review.
2. **frontend-agent** — n/a until backend contracts stable.
3. **tester-agent** — RegisterStack, route binding 404, stack scoping, public_id generation tests.
4. **code-review-agent** — mandatory; focus on stack scope leaks.
5. **documentation-agent** — skip unless ADR requested.

### Human checkpoints

- Run **`php artisan migrate:fresh`** locally after Phase 1 (required — existing DB is incompatible with edited migrations; do not rely on incremental migrate).
- Optionally run seeders or `POST /api/v1/register` to create first stack + admin.
- Re-issue API tokens if needed (unchanged tokens work; container URLs now use `public_id`).
- Update any saved Postman paths from numeric ids to `public_id`.

### Frontend dependencies

- New TS types: `RegisterStackData`, `RegisterStackResultData`, `StackData`, `StackRole`, `ContainerData.public_id`.
- Container URLs in frontend must use `public_id`.
- Register page will call `POST /api/v1/register`.

### ADR required?

**Yes — recommended title:** "Stack as sole tenancy boundary with opaque container public IDs."

Decision: one stack per user, atomic register, 404-not-403, containers addressed by 8-char public_id in API routes.
