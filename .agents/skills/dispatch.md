# Orchestrator Dispatch Formats

Used by: Orchestrator Agent

## TASK_ID convention

Generate once at the start of an orchestration run and reuse across all dispatches:

```
<verb>-<kebab-feature-name>-<YYYYMMDD>
```

Examples: `add-product-export-20260407`, `fix-translation-filter-20260407`

---

## dispatch_task message

```
TASK_ID: <id>
AGENT: <backend-agent|frontend-agent|tester-agent|documentation-agent|code-review-agent>
GOAL: <one sentence>
CONTEXT: <relevant spec sections only>
ACCEPTANCE_CRITERIA:
  - <criterion 1>
  - <criterion 2>
FILES_EXPECTED: <comma-separated list>
```

## dispatch_review message

```
TASK_ID: <id>
FILES_TO_REVIEW: <from on_task_complete.files_changed>
ACCEPTANCE_CRITERIA: <from original dispatch>
SUMMARY: <from on_task_complete.summary>
```

## Re-dispatch after FAIL

```
PREVIOUS_ATTEMPT: FAILED
REVIEWER_FINDINGS:
  - <finding 1>
  - <finding 2>
```
