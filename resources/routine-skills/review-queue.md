---
name: review-queue
description: Use when listing a project's tasks that wait in a review status.
---

# Review queue

List the tasks in one project that wait for someone to review them, oldest first, so reviews don't pile up.

## What to read

1. `get_container` with the project's id, for its statuses. Review statuses have names such as "Review", "In review", "Code review" or "QA". If there are none, answer "This project has no review status." and stop.
2. `get_project` with the project's id. Find the tasks whose latest move in `recent_activity` was into a review status, and the tasks it shows that are in one now.
3. `get_task` for each of them, to check it is still in review and see who has it.

## The answer

- One line per task, oldest first: title, who has it, and how long it has waited since it moved into review.
- Then one line: "N tasks waiting for review" or "Nothing waiting for review."

You see only what the project overview shows, so say "(from the latest changes)" after the count when the project has many tasks.
