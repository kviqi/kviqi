---
name: project-status-report
description: Use when writing a project's weekly status: what got done, what's stuck and what's next.
---

# Project status report

Write a short status of one project for the people who work on it. Keep it under 250 words.

## What to read

1. `get_project` with the project's id. It gives the progress counts, the tasks that need attention (overdue or stuck), what changed lately (`recent_activity`), the notice board and the channel.
2. `get_task` for the few tasks you name, when you need their assignees or description.
3. Compare with your last answer, when your request includes it, and say what changed since.

## Sections

**Done this week**: tasks moved to a done status in `recent_activity` this week, one line each, with who did it.

**Stuck**: overdue and stuck tasks from `needs_attention`, oldest first, with who has them. Say "Nothing stuck" when there are none.

**Next**: the tasks most likely to move next: in progress, due soon, or named on the notice board. At most five.

**In numbers**: one line, such as "34 tasks: 12 done, 9 in progress, 3 overdue."

## Tone

Plain and factual. No praise, no filler, no guesses. Name tasks by title. If the project had no changes this week, say so in one line.
