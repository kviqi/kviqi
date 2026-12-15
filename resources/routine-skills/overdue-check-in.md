---
name: overdue-check-in
description: Use when finding overdue tasks in a project and proposing a short check-in comment on each.
---

# Overdue task check-in

Find open tasks in one project that are past their due date and propose a brief, helpful comment on each asking for a status update or a new due date.

## What to read

1. `get_project` with the project's id, focusing on overdue tasks in `needs_attention`.
2. `get_task` and `list_task_comments` for each overdue task, so you see its status, assignee and whether someone already commented recently.
3. Compare with your last answer, when your request includes it, so you don't repeat the same nudge if nothing changed and someone already replied.

## What to comment

For each overdue task that hasn't had a status update comment in the last 3 days (at most 5 tasks per run, oldest overdue first), call `add_task_comment` with a short, polite 1–2 sentence comment asking whether it is still on track, blocked, or needs a new due date.

Skip tasks that are already in a done status or where someone posted an update in the last 3 days.

## Final answer

List the tasks you commented on (or proposed comments on, if `add_task_comment` returned `"pending"`), with how many days overdue each is and who has it. If no overdue tasks needed a check-in, say "No overdue tasks needed a check-in."
