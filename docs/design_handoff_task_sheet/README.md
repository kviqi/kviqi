# Handoff: Task Sheet Panel

## Overview
A slide-in / modal panel for viewing and editing a single task in a task-management app
(a simpler ClickUp / Monday.com). It shows the task title, a compact table of task
properties, a description, an interactive subtasks list, secondary-container info, a
"Task details" accordion, and a Save action.

## About the Design Files
The file in this bundle (`Task Sheet.dc.html`) is a **design reference created in HTML** —
a prototype showing the intended look and behavior. It is **not production code to copy
directly**. It is written in a small streaming-template format (an `<x-dc>` body plus a
logic class); ignore that wrapper. Your job is to **recreate this design in the target
codebase** using its existing environment (React, Vue, Svelte, SwiftUI, etc.) and its
established component patterns and libraries. If no frontend environment exists yet, pick
the most appropriate framework for the project and implement it there.

## Fidelity
**High-fidelity.** Colors, typography, spacing, and interactions below are final. Recreate
the UI to match, using the codebase's existing primitives (Input, Select, Button, Checkbox,
etc.) where they exist — match these visual values, don't necessarily hand-roll new elements.

## Screens / Views

### Task Sheet Panel
- **Purpose**: View and edit all fields of one task; manage its subtasks.
- **Overall container**: 672px wide card, white (`#ffffff`) background, `1px solid #e5e7eb`
  border, `10px` border-radius, subtle shadow `0 1px 3px rgba(0,0,0,0.06)`. Vertical flex:
  header → scrollable body → footer. Sits on a `#f3f4f6` backdrop.
- **Font**: Inter (fallback `system-ui, sans-serif`) throughout. Base text color `#111827`.

#### 1. Header
- Layout: horizontal flex, `20px 24px` padding, bottom border `1px solid #eef0f2`, `14px` gap.
- **Avatar**: 40×40 circle, background `#e9eaec`, initials "MF", 13px / weight 600, color `#4b5563`.
- **Title block**:
  - Task name — "new stuff", 16px / weight 600, line-height 1.3.
  - Subtitle — "View and edit task fields. Stakeholders are read-only until email editing is added.",
    13px, color `#6b7280`, line-height 1.4, `2px` top margin.
- **Close button**: `×` glyph, 18px, color `#9ca3af`, right-aligned, no background.

#### 2. Title field
- Body padding starts `18px 24px 24px`.
- Label "Title": 12.5px / weight 600, `5px` bottom margin.
- Input: full width, 38px tall, `0 12px` padding, 13.5px text, border `1px solid #d1d5db`,
  radius `7px`. Value "new stuff".
- `14px` bottom margin below this block.

#### 3. Property table  ← the key compact section
Replaces what used to be a 2-column grid of full-width inputs. Now a single bordered table:
`1px solid #e5e7eb`, radius `8px`, `overflow:hidden`, `16px` bottom margin. Each property is
one row:
- Row: horizontal flex, `min-height: 34px`, bottom divider `1px solid #f1f2f4`.
- **Label cell (left)**: fixed `150px` width, `0 12px` padding, background `#fafbfc`,
  right border `1px solid #f1f2f4`, text 12.5px / weight 500, color `#6b7280`, vertically centered.
- **Value cell (right)**: fills remaining width. Borderless, transparent-background control
  (looks like plain text, editable on interaction), 13.5px, `0 12px` padding.
  - Select values show a `▾` chevron (`#c0c4ca`, 10px) pinned 11px from the right.
  - Empty/placeholder text uses color `#9ca3af`; filled values use `#111827`.

Rows, in order:
| Label | Control | Options / Value |
|-------|---------|-----------------|
| Type | select | task, bug, epic (default `task`) |
| Main container | select | tech sprint Backlog, design Backlog |
| Status | select | Unscoped, In progress, Done |
| Due date | text input | placeholder `dd . mm . åååå` |
| Priority | select | None, Low, Medium, High |
| ROI | select | None, Low, High |
| Time estimate (min) | number input | default `120` |
| Sprint points | number input | placeholder `—` |
| Team key | text input | placeholder `Optional team key` |

#### 4. Description
- Label "Description": 12.5px / weight 600, `5px` bottom margin.
- Textarea: full width, 4 rows, `10px 12px` padding, 13.5px, border `1px solid #d1d5db`,
  radius `7px`, `resize: vertical`. `18px` bottom margin.

#### 5. Subtasks  ← added section
- **Header row** (flex, space-between, `8px` bottom margin):
  - Left: label "Subtasks" (12.5px / 600) + count pill "`done`/`total`" — 11.5px / 500,
    color `#6b7280`, background `#f3f4f6`, radius `20px`, `1px 8px` padding.
  - Right: "+ Add subtask" text button, 12.5px / weight 500, color `#374151`.
- **Progress bar**: 4px tall track `#eef0f2`, radius 4px; fill is `#111827`, width = % complete,
  `transition: width .2s`. `10px` bottom margin.
- **List card**: border `1px solid #e5e7eb`, radius `8px`, `overflow:hidden`. Each subtask row:
  - flex, `9px 12px` padding, `11px` gap, bottom divider `1px solid #f1f2f4`.
  - **Checkbox**: 17×17, radius `5px`, `1.5px` border. Unchecked: border `#d1d5db`, white bg.
    Checked: border + bg `#111827`, white `✓` (10px).
  - **Title**: 13.5px, ellipsis-truncated. Done state → color `#9ca3af`, `line-through`.
    Not done → `#111827`.
  - **Assignee tag**: initials, 11px / 500, color `#6b7280`, bg `#f3f4f6`, radius `5px`, `2px 7px`.
  - **Remove button**: `×`, 15px, color `#c0c4ca`.
  - **Add-row** (last row, no divider): dashed `+` box (17×17, `1.5px dashed #d1d5db`, color
    `#9ca3af`) + borderless input, placeholder "Add a subtask and press Enter".
- Seed data: 5 subtasks, first two done —
  1. "Draft API contract for task fields" — MF — done
  2. "Wire up status dropdown to backend" — JL — done
  3. "Add validation for time estimate" — MF
  4. "Build subtask list component" — RS
  5. "QA pass on mobile layout" — —

#### 6. "This task in other containers"
- Bordered card `1px solid #e5e7eb`, radius `8px`, `14px 16px` padding, `12px` bottom margin.
- Title "This task in other containers": 13px / 600. Body "This task is not placed in any
  secondary containers.": 12.5px, `#6b7280`.

#### 7. "Task details" accordion (collapsed)
- Full-width button, flex, `13px 16px` padding, border `1px solid #e5e7eb`, radius `8px`, white bg.
- `›` chevron (`#9ca3af`, 12px) + "Task details" label (13px / 600, `#111827`).

#### 8. Footer
- Flex, right-aligned, `14px 24px` padding, top border `1px solid #eef0f2`.
- **Save changes** button: bg `#111827`, white text, radius `7px`, `9px 18px` padding,
  13.5px / weight 500.

## Interactions & Behavior
- **Subtask checkbox**: toggles `done`; updates the strikethrough/color, the count pill, and
  the progress-bar width.
- **Remove subtask**: deletes the row; count and progress update.
- **Add subtask**: typing in the inline input and pressing **Enter** appends a new subtask
  (assignee "—", not done) and clears the input. The "+ Add subtask" header button appends a
  subtask titled "New subtask" (or the current draft text if present).
- **Progress bar**: width = `round(done / total * 100)%`; animates over 200ms.
- Selects/inputs are standard native editable controls (swap for the codebase's own components).
- "Task details" is a collapsed accordion — expansion behavior is not specified here; wire it
  to reveal extended fields per your app.

## State Management
- `subtasks: Array<{ id, title, assignee, done }>` — the editable list.
- `draft: string` — the inline add-subtask input value.
- Derived: `doneCount`, `totalCount`, `progressPct`.
- Task field values (title, type, status, due date, priority, ROI, time estimate, sprint
  points, team key, description) — bind to your task model.

## Design Tokens
**Colors**
- Text primary: `#111827`
- Text muted / labels: `#6b7280`
- Placeholder / tertiary: `#9ca3af`
- Faint icon: `#c0c4ca`
- Label-cell text on subtitle: `#4b5563`, `#374151` (button text)
- Backdrop: `#f3f4f6`
- Surface: `#ffffff`
- Tinted label column / pills: `#fafbfc`, `#f3f4f6`
- Borders: outer `#e5e7eb`; dividers `#f1f2f4`; header/footer `#eef0f2`; input `#d1d5db`
- Accent / action / checked / progress fill: `#111827`

**Typography** — Inter. Sizes: 11 / 11.5 / 12.5 / 13 / 13.5 / 16px. Weights: 400 / 500 / 600.

**Spacing** — panel padding `20–24px`; field gaps `12–18px`; row padding `9px 12px`; table row min-height `34px`.

**Radius** — cards/inputs `7–10px`; small chips/checkbox `5px`; pill `20px`.

**Shadow** — panel `0 1px 3px rgba(0,0,0,0.06)`.

## Assets
None. Avatar is text initials; all icons are unicode glyphs (`×`, `▾`, `›`, `✓`, `🗓`, `+`)
— replace with the codebase's icon set.

## Files
- `Task Sheet.dc.html` — the full high-fidelity design reference (all sections above).
