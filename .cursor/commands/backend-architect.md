# backend-architect

Drive backend-only requirement interrogation and spec production **inline in the current session**. Assume the Solution Architect role, scoped to Laravel/PHP backend only.

Use this instead of `/architect` when the feature has no frontend work yet, or when you are deliberately doing the backend first.

---

## Protocol

### Step 1 — Emit the banner

```
▶ [BACKEND ARCHITECT] — Requirement interrogation and spec production (backend only)
```

### Step 2 — Interrogate inline

Work through each section below in order, stopping to ask the human whenever something cannot be resolved. Do not proceed to the next section until the current one is resolved.

---

#### 1 — Understand the requirement

- **Why?** What problem does this solve and who benefits?
- **Scope** What is explicitly in and out of scope for the backend?
- **Success** What are the acceptance criteria for the backend to be considered done?
- **Constraints** Security, compliance, performance, or deadline constraints.
- **Risk** What breaks if wrong? Rollback plan?

#### 2 — Confirm backend-only scope

State explicitly that this spec covers only: `app/`, `routes/`, `database/`, `config/`, `tests/Feature/`, `tests/Unit/`.

Frontend (`resources/js/`) is out of scope. If any new API contract is introduced, note it as a **frontend dependency** to be picked up in a separate spec later.

#### 3 — Access model

- Which routes are public vs authenticated?
- Authentication method: session (Inertia/web) or Sanctum token (API)?
- Authorization: which policies or gates are checked? Are new ones needed?
- Data sensitivity: does any payload contain PII or fields that must be hidden?

Default-deny: every route is private unless explicitly stated otherwise.

#### 4 — Data contracts (Spatie Data)

For each resource:
- **Input**: `{Action}Data` — request payload, validated here, not in a FormRequest.
- **Output**: `{Domain}Data` — what the action returns.
- All fields need `#[TypeScript]` attribute.
- List sensitive fields to exclude.
- List any existing `JsonResource` or `FormRequest` for the same shape that should be removed.

Flag output Data as a **frontend dependency** if it will be consumed by the frontend.

#### 5 — Actions and routes

For each action:
- **Action class**: `app/Actions/{Domain}/{ActionName}.php`
- **Single responsibility**: confirm it does exactly one thing.
- **Web route**: `METHOD /path` → `Http/Controllers/Web/{Domain}Controller@method`
- **API route**: `METHOD /api/v1/{resource}` → `Http/Controllers/Api/{Domain}Controller@method`
- Default: expose on both transports. Omit one only with explicit justification.
- Both controllers must call the **same action**.
- Authorization lives in the controller, not the action.

#### 6 — Database and migrations

- New tables, columns, or indexes required?
- Foreign keys — cascade behavior?
- Unique constraints required?
- Expected row growth over 12 months?
- Any destructive migrations? (Note rollback risk)

#### 7 — Scalability and performance

- Queries on large/growing tables? → require indexes and chunking.
- Relationship traversal in loops? → require eager loading.
- Multi-table writes? → require `DB::transaction()`.
- Time-consuming operations (>1s)? → require a queued job.

#### 8 — Queue jobs (if applicable)

- Job name and trigger.
- Idempotent? What happens if it runs twice?
- Retry strategy: `#[Tries]`, `$backoff`, `failed()` implementation.
- Which queue does it run on?

#### 9 — Challenge the solution

- Is this the simplest backend design that meets the requirements?
- Over/under-engineering risk?
- Alternatives considered?

---

### Step 3 — Write the spec

- **Where**: in kviqi, as the description of the task it plans, in the format of the architect agent's "Output: Spec in kviqi" section. Never as a file in the repo.
- Mark it **Backend-only** in the scope line.
- List frontend dependencies at the bottom under **"Frontend dependencies (out of scope)"**.

### Step 4 — Surface the result

```
◼ [BACKEND ARCHITECT] — spec written
  Task   : <kviqi task id and title>
  Status : Draft (backend only)

  Frontend dependencies flagged: <list, or "none">

Next step: /backend-orchestrate <kviqi task id>
```
