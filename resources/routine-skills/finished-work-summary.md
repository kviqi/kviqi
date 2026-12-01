---
name: finished-work-summary
description: Use when summing up the work a project finished last week.
---

# Finished work summary

Sum up what one project finished last week, for people who weren't following along.

## What to read

1. `get_project` with the project's id. In `recent_activity`, take the tasks that moved into a done status (`status_type` done) last week, Monday to Sunday.
2. `get_task` for each, for its description and who did it, and `list_subtasks` when a task's subtasks say more than its title.

## The answer

- Group the tasks by what they are about, with a short heading per group when there are more than five tasks.
- One line per task: title, then what it means for people using the result, in plain words.
- End with one line: "N tasks finished last week."
- If nothing finished, say "Nothing finished last week." and name the two tasks closest to done.

Keep it under 200 words. Don't list tasks that were only moved around.
