# fast

Use for **fast-path** changes only (single-file, low-risk).

## Eligibility (must be true)

- **Small and localized** — at most 2–3 files, all closely related (e.g. a class + its test)
- No new dependencies
- No new/changed public API/contract
- No schema/data model changes
- No auth model changes
- No cross-domain ripple (backend ↔ frontend)

If any of the above is false, use `/bugfix` for one existing defect, `/build` for a feature, or `/architect` then `/orchestrate`.

---

## Fast-path template (copy/paste)

```
FAST_PATH: yes
GOAL: <one sentence>
FILE: <single file path>
BEHAVIOR_CHANGE: <yes|no> (if yes: describe in 1–2 bullets)
TEST: <smallest relevant command> | none_available
RISK: <low|medium> (if medium: add rollback)
ROLLBACK: <one sentence or "not needed">

CHANGE_REQUEST:
<exact change request>
```

---

## Execution rules

- Keep changes minimal and localized to the one file.
- If `BEHAVIOR_CHANGE: yes` and a test harness exists, run the `TEST` command.
- Run the **Code Review gate** (`/code-review-agent`) for anything beyond formatting/typo-level changes.
- Do not create specs, ADRs, or docs for fast-path unless explicitly requested.
