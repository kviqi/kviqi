---
name: weekly-report-file
description: Use when writing a project's weekly status report and saving it as a Markdown file in the project's Files.
---

# Weekly report to files

Write a clear weekly status report for one project and save it to the project's Files so everyone on the project can read it and agents can search it later.

## What to read

1. `get_project` with the project's id for progress counts, `recent_activity`, `needs_attention`, the notice board and existing files.
2. `get_task` for key finished, blocked or upcoming tasks when you need their assignees, due dates or details.
3. Compare with your last answer, when your request includes it, so you highlight what changed this week.

## Save the file

Call `save_project_file` on the project with:

- `name`: `weekly-report-YYYY-MM-DD.md` using today's date.
- `content`: a clean Markdown report with a title and date, **Summary** (2–3 sentences with task counts), **Done this week**, **Blocked or overdue**, and **Up next** (at most five tasks).

If the tool returns `"pending"`, note in your final answer that the report is waiting for approval before it is saved.

## Final answer

Keep your final answer to 3–5 lines: the file name, whether it was saved or is waiting for approval, and a one-line headline of the week's progress.
