# Design System

This file is the source of truth for UI agents. Read it before building any page or component.

---

## Look and feel

kviqi has its own look, set by Messages and carried across the app. We are not tied to shadcn's defaults: the primitives in `components/ui/` are a starting point, and you may restyle them (or build better ones) when a design calls for it.

- **Design first.** New screens are mocked up on the design canvas (a claude.ai Design artifact with one board per screen) and built to match it. When a board and this file disagree, the board wins for that screen; update this file if the board sets a new pattern.
- **Navigation.** A dark rail (`bg-rail`) with the main sections, and beside it a dark navy panel (`bg-sidebar`) that lists the section's places: projects and sprints, or chats in Messages. Both stay dark in light mode. The active item uses `bg-sidebar-primary text-sidebar-primary-foreground`, which follows the user's accent.
- **Type.** Body and list text is 14.5–15px. Page titles are 20–24px and bold, section headings 13px semibold in `text-muted-foreground`, and labels in pills are 12–12.5px bold.
- **Shape.** Controls and list items are rounded 7–8px (`rounded-[7px]`, `rounded-lg`), cards and board lanes 10–12px. Prefer soft gray surfaces (`bg-muted/60`) and thin borders over shadows; use a shadow only for things that float (sheets, menus, a card being dragged).
- **Density.** List rows are about 44px high with a hover background, not zebra stripes or table borders. Show actions on hover where it keeps a row calm, but keep them reachable by keyboard.
- **Statuses.** Show a status with `StatusPill` (its name on a soft tint of its color) or `StatusRing` (dashed when open, half full when active, a check when done, crossed when closed), from `components/status-sets/`. Never show a status by color alone.
- **Agents at work.** While an agent works on something, show it in teal (`messages-working`) with the agent's name, such as "Scout is working".
- **Project colors.** A project or sprint gets a stable color from `initialsToneClass(public_id)` in `lib/avatar-tone.ts`; use it for its dot in lists.
- **Dialogs.** `DialogContent` is the dialog card: 14px corners, one soft shadow (`shadow-dialog`), the close button top right, a bold 18px title with a one-line description, labels above 38px fields (`DialogFormField`), and a `DialogFooter` that runs edge to edge with Cancel first and the main action last, on the right (`DialogFormFooter`). Forms and confirms are 440px wide; pass a width class such as `sm:max-w-[560px]` for more room. A form with a long text beside its settings, such as Create agent, is 860px wide from `md` up, with the settings in a 340px column on the left. Destructive dialogs use `ConfirmDestructiveDialog`: a red icon tile, a title that names the thing, a description that says what happens and "This cannot be undone", Cancel focused first, and a red button that repeats the verb ("Delete message"). Titles and buttons are in sentence case ("New sprint series").
- **Chat in a panel.** Beside a list, a conversation uses the compact look (`isCompact`): 14px text, your messages as tinted bubbles on the right, everyone else's at full width under a small avatar, and what the chat is about inside the message box.
- **Choices.** Two to four choices side by side use `SegmentedControl` (a gray tray, the chosen one on a white tile) instead of a select.
- **Settings.** A settings page is a `SettingsPageHeader` and one `SettingsCard` per section, with `SettingsRow`s of a label (and hint) beside its control. A card that saves ends with `SettingsSaveFooter` (what changed, then Discard and Save); one that saves as you pick, like Appearance, has no footer. The red "Delete account" area sits last.

---

## Color tokens

All colors are defined as CSS custom properties and mapped to Tailwind via `@theme`. **Always use semantic token names — never raw OKLCH values or hex codes in components.**

### Light mode

| Token                    | OKLCH value                                                 | Tailwind class examples                     |
| ------------------------ | ----------------------------------------------------------- | ------------------------------------------- |
| `--background`           | `oklch(1 0 0)`                                              | `bg-background`                             |
| `--foreground`           | `oklch(0.145 0 0)`                                          | `text-foreground`                           |
| `--card`                 | `oklch(1 0 0)`                                              | `bg-card`                                   |
| `--card-foreground`      | `oklch(0.145 0 0)`                                          | `text-card-foreground`                      |
| `--popover`              | `oklch(1 0 0)`                                              | `bg-popover`                                |
| `--popover-foreground`   | `oklch(0.145 0 0)`                                          | `text-popover-foreground`                   |
| `--primary`              | `oklch(0.205 0 0)`                                          | `bg-primary`, `text-primary`                |
| `--primary-foreground`   | `oklch(0.985 0 0)`                                          | `text-primary-foreground`                   |
| `--secondary`            | `oklch(0.97 0 0)`                                           | `bg-secondary`                              |
| `--secondary-foreground` | `oklch(0.205 0 0)`                                          | `text-secondary-foreground`                 |
| `--muted`                | `oklch(0.97 0 0)`                                           | `bg-muted`                                  |
| `--muted-foreground`     | `oklch(0.556 0 0)`                                          | `text-muted-foreground`                     |
| `--accent`               | `oklch(0.97 0 0)`                                           | `bg-accent`                                 |
| `--accent-foreground`    | `oklch(0.205 0 0)`                                          | `text-accent-foreground`                    |
| `--destructive`          | `oklch(0.577 0.245 27.325)`                                 | `bg-destructive`, `text-destructive`        |
| `--border`               | `oklch(0.922 0 0)`                                          | `border-border`                             |
| `--input`                | `oklch(0.922 0 0)`                                          | `border-input`                              |
| `--ring`                 | `oklch(0.87 0 0)`                                           | `ring-ring`                                 |
| `--warning`              | `oklch(0.769 0.188 70.08)`                                  | `bg-warning` (the unsaved-changes dot)      |
| `--dialog-shadow`        | `oklch(0.17 0.025 266 / 0.32)` (dark: `oklch(0 0 0 / 0.6)`) | `shadow-dialog`, the shadow under a dialog  |
| `--priority-urgent`      | `oklch(0.577 0.245 27.325)`                                 | `fill-priority-urgent text-priority-urgent` |
| `--priority-high`        | `oklch(0.769 0.188 70.08)`                                  | `fill-priority-high text-priority-high`     |
| `--priority-low`         | `oklch(0.556 0 0)`                                          | `fill-priority-low text-priority-low`       |

Dark mode values are defined in the `.dark` class — do not duplicate or hardcode them.

Accent themes (`[data-accent='…']`) override `--primary`, `--ring` and the sidebar accent colors. This is why components must use tokens rather than fixed colors.

### Radius

| Variable      | Value                       | Tailwind     |
| ------------- | --------------------------- | ------------ |
| `--radius`    | `0.625rem`                  | base unit    |
| `--radius-sm` | `calc(var(--radius) - 4px)` | `rounded-sm` |
| `--radius-md` | `calc(var(--radius) - 2px)` | `rounded-md` |
| `--radius-lg` | `var(--radius)`             | `rounded-lg` |

### Typography

- **Font**: `Instrument Sans` (weights 400, 500, 600, loaded through the Bunny fonts option in `vite.config.ts`) — `font-sans`
- Headings use the same font.

---

## Component patterns

### Page layout

```tsx
// Page background
<div className="bg-background min-h-full">

// Page header
<div className="flex items-center justify-between">
  <div>
    <h1 className="text-2xl font-semibold">Page Title</h1>
    <p className="text-muted-foreground text-sm">Description of the page</p>
  </div>
  <Button>Primary Action</Button>
</div>
```

### Cards

```tsx
<div className="flex flex-col gap-6 rounded-xl border bg-card py-6 text-card-foreground shadow-sm">
    {/* card content */}
</div>
```

Or use the `<Card>` component from `resources/js/components/ui/card.tsx`.

### Buttons

Use the `<Button>` component from `resources/js/components/ui/button.tsx`.

| Variant       | Use case                         |
| ------------- | -------------------------------- |
| `default`     | Primary actions                  |
| `destructive` | Delete, irreversible actions     |
| `outline`     | Secondary actions                |
| `secondary`   | Tertiary actions                 |
| `ghost`       | Low-emphasis, in-context actions |
| `link`        | Text-style navigation            |

All buttons use `rounded-md` (inherits from `--radius-md`). Only one primary (`default`) button per page.

### Badges

Always pair a color variant with a text label — never rely on color alone.

```tsx
<Badge variant="destructive">Inactive</Badge>
<Badge variant="secondary">Draft</Badge>
```

### Skeleton loaders

Use the `<Skeleton>` component for initial data loading — never full-page spinners.

```tsx
import { Skeleton } from '@/components/ui/skeleton';

// Example: table loading state
{
    isLoading ? (
        <div className="space-y-2">
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
            <Skeleton className="h-10 w-full" />
        </div>
    ) : (
        <Table>...</Table>
    );
}
```

### Sidebar and rail

The app shell uses the `<Sidebar>` component system from `resources/js/components/ui/sidebar.tsx` for collapsing and the phone sheet. The sidebar is dark navy in both themes; Messages' conversation list uses the same tokens.

| Token                  | Tailwind class            | Use                                   |
| ---------------------- | ------------------------- | ------------------------------------- |
| `--rail`               | `bg-rail`                 | The narrow section rail               |
| `--rail-foreground`    | `text-rail-foreground`    | Rail icons                            |
| `--rail-active`        | `bg-rail-active`          | The current section in the rail       |
| `--sidebar`            | `bg-sidebar`              | The navy panel                        |
| `--sidebar-foreground` | `text-sidebar-foreground` | Item text                             |
| `--sidebar-strong`     | `text-sidebar-strong`     | Headings and unread items             |
| `--sidebar-muted`      | `text-sidebar-muted`      | Group labels and counts               |
| `--sidebar-hover`      | `bg-sidebar-hover`        | Item hover                            |
| `--sidebar-control`    | `bg-sidebar-control`      | Inputs and buttons in the panel       |
| `--sidebar-border`     | `border-sidebar-border`   | Borders in the panel                  |
| `--sidebar-primary`    | `bg-sidebar-primary`      | The current item (follows the accent) |

---

## Theme

- Dark mode is toggled via the `.dark` class on the root element — **never hardcode light-only or dark-only styles**
- All CSS custom properties have both `:root` (light) and `.dark` values defined in `resources/css/app.css`
- The `@custom-variant dark (&:is(.dark *))` variant enables `dark:` utilities

---

## Dos and don'ts

| Do                                                                                                               | Don't                             |
| ---------------------------------------------------------------------------------------------------------------- | --------------------------------- |
| `bg-primary`                                                                                                     | `bg-[oklch(0.205_0_0)]`           |
| A data color (a status's own color) through a CSS variable, `style={{ '--status': color }}` with `bg-(--status)` | Hex colors written in components  |
| `text-muted-foreground`                                                                                          | `text-gray-500`                   |
| `border-border`                                                                                                  | `border-gray-200`                 |
| `<Button variant="destructive">`                                                                                 | `<button className="bg-red-500">` |
| `cn()` for conditional classes                                                                                   | String concatenation with `+`     |
| `<Dialog>` for destructive confirmations                                                                         | `window.confirm()`                |
| `sonner` toast for async feedback                                                                                | `window.alert()`                  |

---

## Available UI components

All live in `resources/js/components/ui/`. Always check here before building a new primitive.

`alert`, `avatar`, `badge`, `breadcrumb`, `button`, `card`, `checkbox`, `collapsible`, `dialog`, `dropdown-menu`, `icon`, `input`, `input-otp`, `label`, `navigation-menu`, `placeholder-pattern`, `select`, `separator`, `sheet`, `sidebar`, `skeleton`, `sonner`, `spinner`, `toggle`, `toggle-group`, `tooltip`
