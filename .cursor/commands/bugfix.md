# bugfix

The **bugfix path** — restore existing behavior with the smallest change. Not for features.

## When to use

Use `/bugfix` when:

- Something that already exists is wrong (incorrect result, crash, broken UI, regression)
- The fix belongs in **either** the backend **or** the frontend, not both
- The correct outcome is already defined by current behavior elsewhere — you are repairing it, not designing it

Use `/fast` for typos and formatting. Use `/build` when the fix needs both backend and frontend, or when the remedy is new behavior.

---

## Protocol

### Step 1 — Emit the banner

```
▶ [BUGFIX] — <one-line defect>
```

### Step 2 — Classify (no spec)

Pick **one** domain:

- **backend** — `app/`, `routes/`, `database/`, `config/`
- **frontend** — `resources/js/`

State the domain in one line. If the defect cannot be fixed without touching both domains, or the remedy is a new feature, stop and recommend `/build`. Do not start implementing.

### Step 3 — Dispatch

1. **bugfix-agent** — the only implementer. Pass the domain, the defect, and the expected existing behavior.
2. **tester-agent** — only if the bug is in an action and a regression assertion can prove the old behavior. No new test surface beyond that assertion.
3. **code-review-agent** — mandatory. Review must reject drive-by refactors and new behavior.

Do not dispatch `backend-agent`, `frontend-agent`, or `documentation-agent`.

Emit a banner before each dispatch. If the agent reports the fix needs new behavior or the other domain, stop.

### Step 4 — Enforce gates

- Reject any change that adds a feature, a new code path, a dependency, or a refactor that is not required for the fix.
- Code Review is mandatory. If FAIL → re-dispatch the bugfix-agent (max 3 iterations) with the review notes.
- If `BLOCKERS` is non-empty → stop with `[HUMAN CHECKPOINT]`.

### Step 5 — Completion

```
✓ Bugfix complete.
  Domain        : backend | frontend
  Agents run    : <list>
  Files changed : <list>
  Code review   : PASS | PASS_WITH_NOTES
```
