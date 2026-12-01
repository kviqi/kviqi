---
name: stale-tasks
description: Use when listing a project's open tasks that haven't changed in a while.
---

# Stale tasks

List the open tasks in one project that nobody has touched for 7 days or more, so someone can pick them up or close them.

## What to read

1. `get_project` with the project's id. Its `needs_attention` lists the stuck tasks (in progress with no change for 7 days) and the overdue ones, with how long since they changed.
2. `get_task` for each stuck task, to see who has it and its status.

## The answer

- One line per task, oldest first: title, status, who has it (or "nobody"), and how many days since it changed.
- Then one line: "N stale tasks" or "No stale tasks today."
- Overdue tasks that did change recently are not stale; leave them out.

Keep it to the list. No advice unless a task has had no owner for over two weeks: then say "needs an owner".
