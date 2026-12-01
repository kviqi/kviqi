# Handoff: Expandable Subtasks in Task List

## Overview
Redesign of the "Tech Sprints Backlog" task list (tasks grouped by status). New capability: a parent task that has subtasks shows an expand affordance and a subtask-count badge; clicking it reveals the subtasks as indented rows directly under the parent, inside the same group table. Group totals (points and time) are computed from **parent tasks only** — subtask values are never added to group totals.

## About the Design Files
The bundled `Tech Sprints Backlog.dc.html` is a **design reference created in HTML** — a prototype showing intended look and behavior, not production code to copy directly. Recreate this design in the target codebase's existing environment (React/Vue/etc.) using its established components, table primitives, and patterns. The existing task-list UI should be kept as-is; this handoff only adds the subtask expansion behavior and its visual treatment.

## Fidelity
**High-fidelity.** Colors, spacing, typography, and interaction states are final intent. Where the real app already has equivalent tokens/components (row height, header styles, avatar placeholder), prefer those — the goal is that the list looks unchanged except for the new subtask affordances.

## Screens / Views

### Backlog list (single view)
- Page header: title 26px/700, subtitle 14px `#85878C`; "Add task" (filled dark) and "Customize" (outlined) buttons top-right. Unchanged from current app.
- Status groups ("New", "Unscoped", "Backlog", "Soon"), each a card: 1px border `#ECECEE`, radius 12px, vertical gap 14px between groups.
- Group header row (48px incl. padding 12px 16px): collapse chevron (rotates −90° when closed), 9px status dot, group name 15px/650, count in `#A9ABB0`, then right-aligned totals: `{pts} pts` and `{time}` at 12.5px `#85878C`.
- Column header row (34px, 12.5px `#85878C`, bottom border `#F0F0F2`): Task, Assigned to, Priority, Time estimate, ROI, Responsible team, Sprint points, Due date, Created at (right-aligned).
- Grid template: `minmax(260px, 1fr) 88px 78px 112px 70px 118px 100px 88px 108px`; each group's table has `min-width: 1060px` inside an `overflow-x: auto` wrapper so the Task column never collapses.
- Empty group body: "No tasks in this status yet." 13.5px `#A9ABB0`.

### Task row (parent)
- Height 42px, 14px text, bottom border `#F4F4F6`, hover background `#F8F8F9`.
- Leading control in the Task cell (22×22):
  - **Has subtasks** → expand button: 1px border `#E4E5E8`, radius 6px, white bg, right-pointing chevron (10×10, stroke `#55575C`). Chevron rotates 90° when expanded (`transition: transform 0.15s ease`). Hover: bg `#F0F0F2`, stroke `#17181A`.
  - **No subtasks** → the existing static task-lines icon in `#C3C5C9` (no button).
- Task name: 14px, weight 500, `#17181A`, single line with ellipsis.
- **Subtask-count badge** (only when the task has subtasks): pill after the name — bg `#F2F2F4`, radius 20px, padding 2px 8px, 12px/500 `#85878C`, small branch icon + count (e.g. "3").
- Other cells: dashed-circle avatar placeholder (26px, border `#C3C5C9`), em-dash `—` in `#B6B8BD` for empty values, real values in `#17181A`, Created at 13.5px `#55575C` right-aligned.

### Subtask row
- Rendered directly below its (expanded) parent, same grid and columns.
- Background `#FBFBFC` (vs white for parents).
- Task cell indented **36px** (make this a constant; 12–60px acceptable range) and prefixed with a branch icon (14×14, `#C3C5C9`: vertical line curving into a right arrow — "child of" glyph).
- Name: weight 400, color `#55575C`.
- No expand button, no badge (one level of nesting only in this design).
- Subtasks can carry their own estimates/points, displayed in their row like any task.

## Interactions & Behavior
- Click expand button → toggles that parent's subtasks; chevron rotates 0→90°. Independent per task; multiple parents can be expanded at once.
- Click group header → collapses/expands the whole group (existing behavior, keep).
- Row hover highlights the full row (`#F8F8F9`) for parents and subtasks alike.
- Expansion state should persist per user/session if the app already persists list UI state; otherwise default collapsed.
- **Totals rule:** group `pts` = sum of parent tasks' sprint points; group time = sum of parent tasks' time estimates, formatted as `X hours` under 8h and `X days` (hours ÷ 8, 1 decimal max) at 8h+; e.g. 32h → "4 days". Subtasks are excluded even when expanded. (If the app later wants roll-ups of subtasks into the parent, that's a separate product decision — not in this design.)

## State Management
- `expandedTaskIds: Set<TaskId>` — toggled by the expand button.
- `openGroups: Set<StatusId>` — existing group collapse state.
- Task model needs `subtasks: Task[]` (one level) or a `parentId` relation; rows render as parent followed by its subtasks when expanded.

## Design Tokens
- Text primary `#17181A`, secondary `#55575C`, muted `#85878C`, faint `#A9ABB0`, empty-value `#B6B8BD`, icon-muted `#C3C5C9`
- Borders: card `#ECECEE`, control `#E4E5E8`, row `#F4F4F6`, header `#F0F0F2`
- Fills: badge `#F2F2F4`, hover `#F8F8F9`, subtask row `#FBFBFC`, page `#FFFFFF`
- Radius: card 12px, buttons 9px, expand control 6px, badge pill 20px
- Row height 42px; column header 34px; subtask indent 36px
- Font: system UI stack (`-apple-system, "Segoe UI", "Helvetica Neue", sans-serif`); sizes 26/15/14/13.5/12.5/12
- Motion: chevron `transform 0.15s ease`

## Assets
No external assets. All icons are simple inline SVG strokes (chevron, branch/"child-of" glyph, task-lines, avatar placeholder) — replace with the app's existing icon set equivalents.

## Files
- `Tech Sprints Backlog.dc.html` — the full prototype (markup + interaction logic). Open in a browser to see expand/collapse and totals behavior live.
