# build

The **medium path** — for multi-file features with clear scope. Default for most day-to-day work.

## When to use

Use `/build` when the task:

- Touches **more than 2–3 files** or crosses backend ↔ frontend
- Adds a **new API endpoint, page, model, or component**
- Has **clear scope** — you know what to build without interrogation
- Does **not** require architectural trade-off decisions, new patterns, or new infrastructure

Use `/fast` instead if: single file, no contracts, no schema, no cross-domain.
Use `/bugfix` instead if: one existing defect in either the backend or the frontend, fixed by the smallest patch.
Use `/architect` → `/orchestrate` instead if: unclear requirements, significant trade-offs, new long-lived pattern.

---

## Protocol

### Step 1 — Emit the banner

```
▶ [BUILD] — <one-line goal>
```

### Step 2 — Assess scope (no interrogation, no spec)

Determine which domain agents are needed (Backend, Frontend, or both), whether tests are needed (yes if behavior changes), and whether docs are needed (yes if user-facing feature).

Do **not** write a spec file. If you realize the task is too complex mid-build, stop and recommend `/architect`.

### Step 3 — Dispatch domain agents

1. **Domain agents**: Invoke `/backend-agent` and/or `/frontend-agent`
2. **Tester**: Invoke `/tester-agent` if code was produced or behavior changed
3. **Code Review**: Invoke `/code-review-agent` — mandatory gate
4. **Documentation**: Invoke `/documentation-agent` only if user-facing or architectural changes

Emit banners before each dispatch. Surface results and blockers after each.

### Step 4 — Enforce gates

- Code Review is mandatory. If FAIL → re-dispatch (max 3 iterations).
- If `BLOCKERS` non-empty → stop with `[HUMAN CHECKPOINT]`.
- Never skip the Code Review gate.

### Step 5 — Completion

```
✓ Build complete.
  Agents run    : <list>
  Files changed : <list>
  Code review   : PASS | PASS_WITH_NOTES
```
