---
name: daily-standup
description: Use when writing a short daily standup update for a project, suitable to read as a morning email.
---

# Daily project standup

Write a concise morning standup update for one project that someone can skim in 30 seconds. Keep it under 200 words.

## What to read

1. `get_project` with the project's id. It gives recent status moves (`recent_activity`), tasks that need attention (`needs_attention`), progress counts and the latest-changed tasks.
2. `get_task` for the few tasks you highlight, when you need their assignees, due date or latest comment.
3. Compare with your last answer, when your request includes it, so you focus on what actually changed since the previous standup.

## Sections

**Since yesterday**: tasks completed or moved forward since the last standup (or in the last 24 hours on a weekday, since Friday on a Monday), one short line each with who worked on it. Say "No task changes since yesterday." if nothing moved.

**In progress today**: the main active tasks right now, with who has them. At most five.

**Blocked or overdue**: overdue or stuck tasks from `needs_attention` that need a nudge today. Leave this section out if there are none.

## Tone

Short, factual and easy to scan in an email. No greeting, no sign-off, no filler, no guesses. Name tasks by title.
