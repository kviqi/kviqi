# backend-orchestrate

Run a backend-only implementation task through the pipeline. Invokes `/backend-agent`, `/tester-agent`, and `/code-review-agent` only. No frontend agent, no documentation agent.

Use this after `/backend-architect` produces a spec, or directly for any backend-scoped task with clear requirements.

---

## When to use

Use `/backend-orchestrate` when:

- The task is backend-only (`app/`, `routes/`, `database/`, `config/`, `tests/`)
- You are building the backend first and will handle the frontend later
- A `/backend-architect` spec was produced

Use `/build` instead if: the task touches both backend and frontend in the same session.
Use `/orchestrate` instead if: a full-stack spec exists and both domains should be implemented now.

---

## Protocol

### Step 1 — Read the spec (or confirm alternate path)

If a kviqi task id was provided, read its spec with `get_task` (and `list_subtasks`) and validate:

- **Part 1** (requirements) is present and complete.
- **Part 2** (execution plan) targets backend only.

If no spec was provided and the task has **clear scope**, proceed directly. If ambiguous, recommend `/backend-architect` first.

### Step 2 — Emit the banner

```
▶ [BACKEND ORCHESTRATE] — <one-line goal>
```

### Step 3 — Invoke Backend Agent

Emit:

```
▶ [BACKEND (LARAVEL)] — <scope summary>
```

Invoke `/backend-agent` with the full spec or task description.

After it returns, surface files changed and any blockers.

**If `BLOCKERS` is non-empty**, stop and emit:

```
[HUMAN CHECKPOINT] — Backend Agent blocked.
  Reason: <blocker description>
  Required action: <what the human must decide or approve>
```

### Step 4 — Invoke Tester Agent

Emit:

```
▶ [TESTER] — writing tests for <N> changed files
```

Invoke `/tester-agent` with the list of changed files and acceptance criteria.

After it returns, surface test files created and any failures.

**If tests fail**, re-invoke `/backend-agent` with the failure details. Maximum 3 iterations. On the third failure, stop and surface an Escalation Report.

### Step 5 — Code Review gate (mandatory — never skip)

Emit:

```
▶ [CODE REVIEW] — reviewing backend changes
```

Invoke `/code-review-agent` with all changed files (implementation + tests).

Surface the verdict:

```
◼ [CODE REVIEW] — PASS | PASS_WITH_NOTES | FAIL
```

**If FAIL:** re-invoke `/backend-agent` with only the failing findings (strip full context). Maximum 3 iterations. On the third failure, stop and surface an Escalation Report.

### Step 6 — Completion

```
✓ Backend pipeline complete.
  Agents run    : Backend (Laravel), Tester, Code Review
  Files changed : <list>
  Tests added   : <list>
  Code review   : PASS | PASS_WITH_NOTES

  Frontend dependencies (if any): <list flagged by spec, or "none">
  Next step (if frontend work remains): /architect or /build for the frontend
```

---

## Human checkpoint conditions

- A migration was created and needs `php artisan migrate` — never run this automatically
- A new dependency was introduced — requires explicit approval
- Code review flags a breaking API contract change
- A task reaches iteration 3 without resolution

## What /backend-orchestrate does NOT do

- Does not touch `resources/js/`
- Does not invoke `/documentation-agent`
- Does not run `php artisan migrate`
- Does not push or create the PR — use `/pre-pr` when ready
