# Spec: Task comments (backend only)

**Date:** 2026-08-05
**Status:** Implemented
**Scope:** Backend-only

---

## Part 1 — Requirements

### Problem & goal

Tasks need a Slack-style conversation surface: top-level comments, one-level reply threads, @mentions of container members, emoji reactions, and a one-click path to turn a **comment** into a **personal todo** (linked to that comment, not only the parent task).

This backend ships schema, actions, policies, web + API routes, and observers (notification hooks stubbed for later). Inertia UI is a separate frontend spec.

### Locked decisions

| Topic | Decision |
|---|---|
| Body | Plain text; server parses `@Name` (or stable mention tokens) into mention rows |
| Who can comment | Users who can **view** the task (same visibility as `TaskPolicy::view` — main/secondary container membership + stack admin) |
| Edit/delete | Author may edit and soft-delete own comments; stack admin may soft-delete any in-stack comment |
| Soft edit | Updates set `edited_at`; body replaced (no revision history in v1) |
| Soft delete | `SoftDeletes` on comments; deleted comments hidden from default lists |
| Reactions | Fixed set: `thumbs_up`, `heart`, `laugh` (👍 ❤️ 😂). **One reaction per user per comment** (toggle same removes; different emoji replaces) |
| Mentions / notify | Persist mention rows only; **Eloquent Observer** on mention create is a no-op/stub ready for future notifications |
| Comment → todo | `todos.task_comment_id` FK; unique per user+comment; also set `task_id` from the comment’s task for convenience |
| Fancy features | Out: attachments, search, @everyone, websockets, nested reply-to-reply |

### In scope

- `task_comments` with optional `parent_id` (root vs reply; replies only to roots).
- Mentions table + parse-on-write helper.
- Reactions table + toggle action.
- List comments for a task (roots + nested replies, reaction aggregates, mention payloads).
- CRUD: create root, create reply, update (author), soft-delete (author or stack admin).
- Extend personal todos: `task_comment_id`, create-from-comment action/path.
- Policies, web + API controllers/routes, factories, action tests.
- `TaskCommentMentionObserver` (or equivalent) stub for future notifications.

### Out of scope

- Frontend UI (comment list, emoji picker, mention autocomplete, todo button).
- In-app / email / push notification delivery.
- File attachments, rich JSON documents, markdown rendering server-side.
- Nested threads deeper than one reply level.
- Editing/deleting reactions history beyond toggle.
- Realtime broadcasting.
- Comment search / filters.

### Acceptance criteria

- [ ] Container-visible user can list comments on a task they can view.
- [ ] User can create a root comment with body; mentions of stack users who are name-matched (or identified via explicit `mentioned_user_public_ids` — see contracts) are stored.
- [ ] User can reply to a **root** comment only; reply to a reply is rejected (422).
- [ ] Author can update own comment body; `edited_at` is set; mentions re-synced.
- [ ] Author can soft-delete own comment; stack admin can soft-delete any comment on a task in their stack.
- [ ] Soft-deleted comments are omitted from default list (replies under a deleted root: omit root and its replies, or omit root and orphan — **omit root + replies**).
- [ ] User can toggle a reaction in the fixed set; at most one reaction row per (comment, user).
- [ ] User can create a personal todo from a comment (`task_comment_id` set, `task_id` copied from comment); duplicate user+comment rejected.
- [ ] Creating from comment does not mutate the shared task or comment body.
- [ ] Web and API expose the same actions.
- [ ] Mention Observer is registered and invoked on mention create (stub body / TODO for notifications).
- [ ] Action tests cover thread depth rule, soft-delete visibility, reaction uniqueness, mention persistence, comment→todo uniqueness, and authorization edges.

### Access model

- **Routes:** authenticated only (`auth` + `verified` + `has.stack` web; `auth:sanctum` + `has.stack` API).
- **Authentication:** session (web) and Sanctum (API).
- **Authorization:**
  - List/create comment: `TaskPolicy::view` on parent task (and for create, same).
  - Update: author only (`TaskCommentPolicy::update`).
  - Delete: author **or** stack admin for that task’s stack (`TaskCommentPolicy::delete`).
  - React: same as view task.
  - Create todo from comment: `TodoPolicy::create` + can view the comment’s task.
- **Data sensitivity:** comment bodies and author names are workspace content; exclude internal numeric ids from public Data; no secrets.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `TaskCommentData` | output | `app/Actions/TaskComment/Data/` | `#[TypeScript]` |
| `CreateTaskCommentData` | input | … | `body`, optional `parent_public_id` |
| `UpdateTaskCommentData` | input | … | `body` |
| `ToggleTaskCommentReactionData` | input | … | `emoji` enum |
| `TaskCommentReactionSummaryData` | nested | … | `emoji`, `count`, `reacted_by_me` |
| `TaskCommentAuthorData` | nested | … | lean: `name` (and email only if already used elsewhere for members — prefer name only for list) |
| `TaskCommentMentionData` | nested | … | mentioned user lean: `name` (+ public identifier if users gain one; else email for mention targeting) |
| `CreateTodoFromCommentData` | input | `app/Actions/Todo/Data/` | optional overrides: title, description, deadline, todo_date, remind_at |

**`TaskCommentData` (proposed):**

- `public_id`
- `body`
- `author: TaskCommentAuthorData`
- `parent_public_id: string|null` (null = root)
- `edited_at: string|null`
- `created_at`
- `mentions: TaskCommentMentionData[]`
- `reactions: TaskCommentReactionSummaryData[]`
- `replies: TaskCommentData[]` (only on roots in list payload; empty on replies)
- `replies_count: int`

**Mention input strategy (v1):**

- Client may send plain body containing `@Display Name` **and/or** `mentioned_user_emails: string[]` (emails already identify users in this app).
- Server validates mentioned users are in the same stack and preferably task-visible; persists `task_comment_mentions` rows.
- Parser helper can also extract `@Name` tokens as best-effort; **emails array is the reliable path** for autocomplete UIs.

**Reaction enum:** `App\Enums\TaskCommentReactionEmoji`: `ThumbsUp`, `Heart`, `Laugh` (values `thumbs_up`, `heart`, `laugh`).

- Sensitive fields excluded: `id`, `user_id`, `task_id`, `parent_id`, pivot internals
- Existing FormRequest/JsonResource to remove: none

**Frontend dependency:** all `#[TypeScript]` Data above + extended `TodoData` with optional comment summary when linked.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `TaskComment/ListTaskComments` | `GET /tasks/{task}/comments` | `GET /api/v1/tasks/{task}/comments` | roots + nested replies |
| `TaskComment/CreateTaskComment` | `POST /tasks/{task}/comments` | `POST /api/v1/tasks/{task}/comments` | root or reply via `parent_public_id` |
| `TaskComment/UpdateTaskComment` | `PUT /comments/{comment}` | `PUT /api/v1/comments/{comment}` | author only |
| `TaskComment/DeleteTaskComment` | `DELETE /comments/{comment}` | `DELETE /api/v1/comments/{comment}` | soft delete |
| `TaskComment/ToggleTaskCommentReaction` | `POST /comments/{comment}/reactions` | `POST /api/v1/comments/{comment}/reactions` | toggle/replace |
| `Todo/CreateTodoFromComment` | `POST /comments/{comment}/todo` | `POST /api/v1/comments/{comment}/todo` | personal todo linked to comment |

Helpers (not routes):

- `TaskComment/Helpers/ParseTaskCommentMentions`
- `TaskComment/Helpers/EnsureCommentThreadDepth` (parent must be root on same task)
- `TaskComment/Helpers/GenerateTaskCommentPublicId`

Controllers: `Web/TaskCommentController`, `Api/TaskCommentController` (thin; authorize then call actions).

Extend `CreateTodo` / `TodoData` as needed so list/show can expose linked comment summary (`public_id`, body excerpt, task).

- Transport exceptions: **none**

### Database & migrations

**`task_comments`**

| Column | Type | Notes |
|---|---|---|
| `id` | bigint PK | |
| `public_id` | char(10) unique | |
| `task_id` | FK → tasks cascade | |
| `user_id` | FK → users cascade | author |
| `parent_id` | FK → task_comments nullOnDelete? **cascade** with parent soft-delete handled in app; use `nullOnDelete` only if hard — prefer **restrict** + soft deletes so parent soft-delete hides children via query | |
| `body` | text | |
| `edited_at` | timestamp nullable | |
| `created_at` / `updated_at` | | |
| `deleted_at` | soft deletes | |

Indexes: `(task_id, created_at)`, `(parent_id)`, `(user_id)`.

**`task_comment_mentions`**

| Column | Notes |
|---|---|
| `id` | PK |
| `task_comment_id` | FK cascade |
| `mentioned_user_id` | FK cascade |
| unique `(task_comment_id, mentioned_user_id)` | |

**`task_comment_reactions`**

| Column | Notes |
|---|---|
| `id` | PK |
| `task_comment_id` | FK cascade |
| `user_id` | FK cascade |
| `emoji` | string enum values |
| unique `(task_comment_id, user_id)` | one reaction per person |
| timestamps | optional |

**`todos` alteration**

- Add nullable `task_comment_id` FK → `task_comments` (`nullOnDelete` or `cascadeOnDelete` — **cascade** so todo disappears if comment hard-removed; soft-delete of comment leaves todo but link still resolves with `withTrashed` or clears — prefer **cascade only on hard delete**; soft-deleted comment: todo remains, `GetTodo` may show comment as deleted).
- Partial unique index: `(user_id, task_comment_id) WHERE task_comment_id IS NOT NULL`
- Keep existing `(user_id, task_id)` unique for task-only links; when creating from comment, set both `task_id` and `task_comment_id`. **Conflict:** unique `(user_id, task_id)` would block a second todo on same task via a different comment.  
  **Resolution:** replace single unique with:
  - Partial unique `(user_id, task_id) WHERE task_id IS NOT NULL AND task_comment_id IS NULL`
  - Partial unique `(user_id, task_comment_id) WHERE task_comment_id IS NOT NULL`  
  (PostgreSQL — matches current DB.)

Expected growth: hundreds–thousands comments per active stack / year; indexes above sufficient.

Destructive migrations: none (additive + index replace on todos).

### Performance & scale

- List comments: one query for roots + one for replies (`whereIn parent_id`) or single query grouped in PHP; eager-load `user`, `mentions.mentionedUser`, `reactions`.
- Reaction toggle: single upsert/delete in transaction.
- Create comment + mentions: `DB::transaction()`.
- No queues in v1 (Observer stub only).
- Caching: none.

### Observer

- Register `TaskCommentMentionObserver` on `TaskCommentMention`.
- `created`: empty method with clear TODO / optional log — **do not** send mail yet.
- Laravel Observer is the correct pick for “when mention row exists → later notify”.

### Risks & rollback

- Unique index change on `todos` must be migrated carefully if duplicate task-only todos already exist (should not, given current unique).
- Soft-deleted roots: list must filter `whereNull('deleted_at')` on roots and replies.
- Mention parsing ambiguity for duplicate names → prefer email list from UI.
- Rollback: drop new tables/columns; remove routes/actions/observer; todos lose `task_comment_id`.

### Challenge / alternatives

- **Nested unlimited threads:** rejected — Slack-style one level only.
- **JSON rich text:** deferred — plain text + mention rows enough for chip UI.
- **Polymorphic reactions:** overkill for three fixed emoji.
- **Notify inline in action:** rejected — Observer keeps notification concern swappable later.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — migrations (comments, mentions, reactions, todos.task_comment_id + partial uniques); models/factories/enums; Data classes; actions + helpers; policies; Web/Api controllers + routes; Mention Observer registration; Pint; `typescript:transform`.
2. **frontend-agent** — n/a (backend-only).
3. **tester-agent** — `tests/Feature/Actions/TaskComment/*`, todo-from-comment tests, uniqueness/auth/thread depth.
4. **code-review-agent** — mandatory gate.
5. **documentation-agent** — skip unless ADR needed (no).

### Human checkpoints

- Run `php artisan migrate` after backend lands (partial unique indexes on Postgres).
- Frontend follow-up: `/architect` or `/build` for comment UI + “Add to todo” on comment row + emoji/reply controls per reference design.

### Frontend dependencies (out of scope)

- Generated TS: `TaskCommentData`, create/update/reaction/todo-from-comment Data, reaction emoji enum.
- Routes under `/tasks/{task}/comments`, `/comments/{comment}`, `/comments/{comment}/reactions`, `/comments/{comment}/todo` (web + `/api/v1/...`).
- Extended `TodoData` optional `comment` summary when `task_comment_id` set.
- UI reference: avatar + name + timestamp, body with mention chip, 👍/❤️/😂 + add reaction, Reply, Add-to-todo control.

### ADR required?

no
