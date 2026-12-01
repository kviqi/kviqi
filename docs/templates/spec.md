# Spec: <Feature name>

**Date:** YYYY-MM-DD
**Author:** <initials>
**Status:** Draft | Approved | Implemented | Superseded
**Scope:** Full-stack | Backend-only | Frontend-only

---

## Part 1 — Requirements

### Problem & goal

<Why this exists. What problem it solves and for whom.>

### In scope

- <item>

### Out of scope

- <item>

### Acceptance criteria

- [ ] <observable, testable criterion>
- [ ] <criterion>

### Access model

- **Routes:** <public | authenticated> (default-deny: private unless stated)
- **Authentication:** session (Inertia/web) and/or Sanctum token (API)
- **Authorization:** <policies or gates checked; new ones needed?>
- **Data sensitivity:** <PII or fields excluded from public Data classes, or "none">

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `Create<X>Data` | input | `app/Actions/<Domain>/Data/` | validated via `rules()` |
| `<X>Data` | output | `app/Actions/<Domain>/Data/` | `#[TypeScript]`, Inertia prop + API response |

- Sensitive fields excluded: <list or "none">
- Existing `JsonResource` / `FormRequest` to remove: <list or "none">

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `app/Actions/<Domain>/<Action>.php` | `METHOD /path` → `Web/<Domain>Controller@method` | `METHOD /api/v1/...` → `Api/<Domain>Controller@method` | both call the same action |

- Transport exceptions (exposed on only one): <list with justification, or "none">

### Database & migrations

- New tables/columns/indexes: <list or "none">
- FK cascade behavior: <...>
- Unique constraints: <...>
- Expected row growth (12 months): <...>
- Destructive migrations: <list + rollback risk, or "none">

### Performance & scale

- Large-table queries → chunking/indexes: <...>
- Eager loading required: <...>
- Multi-table writes → `DB::transaction()`: <...>
- Queued jobs (>1s operations): <name, trigger, retry strategy, queue, or "none">
- Caching: <...or "none">

### Risks & rollback

<What breaks if this is wrong; rollback plan.>

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — <scope: files/areas, acceptance criteria covered>
2. **frontend-agent** — <scope, or "n/a">
3. **tester-agent** — <action test files expected>
4. **code-review-agent** — mandatory gate
5. **documentation-agent** — <only if user-facing/contract/ADR; otherwise "skip">

### Human checkpoints

- <e.g. `php artisan migrate` after backend step>
- <e.g. new dependency approval>

### Frontend dependencies (backend-only specs)

<Generated TS types / new Data classes the frontend will consume later, or "none">

### ADR required?

<yes — title + decision, or "no">
