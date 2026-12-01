# on_task_complete — Signal Format

Used by: Implementation agents (Backend, Frontend, Tester, Documentation)

Emit this signal when your work is finished and files are written.

```
TASK_ID: <id from your dispatch context>
AGENT: <your agent name>
FILES_CHANGED:
  - <path/to/file1>
  - <path/to/file2>
SUMMARY: <2–4 sentences: what was built, key decisions made, anything the reviewer should know>
ACCEPTANCE_CRITERIA_MET:
  - <criterion from dispatch> → <how it was addressed>
BLOCKERS: <any issues that prevented full completion, or "none">
```
