# review_complete — Signal Format

Used by: Code Review Agent

Emit this signal when your review is finished.

```
TASK_ID: <id from your dispatch context>
VERDICT: <PASS | PASS_WITH_NOTES | FAIL>
FILES_REVIEWED: <every file you actually read>
FINDINGS:
  - SEVERITY: <blocker | warning | note>
    FILE: <path:line>
    FINDING: <specific, actionable description>
  - <or "none" if PASS>
```

Severity meanings:
| Severity | Meaning | Effect |
|---|---|---|
| `blocker` | Must be fixed before proceeding — causes FAIL | Orchestrator re-dispatches the agent |
| `warning` | Should be addressed but does not block — causes PASS_WITH_NOTES | Orchestrator logs and continues |
| `note` | Informational only — causes PASS_WITH_NOTES | Orchestrator logs and continues |

| Verdict           | Meaning                                                    |
| ----------------- | ---------------------------------------------------------- |
| `PASS`            | All acceptance criteria met, no issues found               |
| `PASS_WITH_NOTES` | Criteria met, but minor non-blocking observations logged   |
| `FAIL`            | One or more acceptance criteria not met — task is returned |
