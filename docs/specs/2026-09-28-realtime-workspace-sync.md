# Spec: Realtime workspace sync (Laravel Reverb)

**Date:** 2026-09-28
**Author:** MKF
**Status:** Implemented
**Scope:** Full-stack

> **Note:** the rejection of TanStack Start below was true at the time. See [ADR-0002](../adr/0002-agent-platform-and-deployment-model.md).

---

## Part 1 — Requirements

### Problem & goal

Shared screens stay stale until someone refreshes. A change on one person's screen (a task, a comment, a todo, the dashboard) should show up on every other open screen in the same workspace without a manual reload.

Stay on Inertia. TanStack Start is out: websockets are a transport, not a reason to replace the UI. Laravel Cloud runs Reverb.

Writes stay normal HTTP requests. The socket only tells other clients that something changed. Those clients then partial-reload the Inertia props they are already allowed to see. The server remains the source of truth. There is no second client store and no CRDT.

### In scope

- Laravel Reverb as the broadcast driver, Laravel Echo in the authenticated app shell.
- Two private channels:
  - `stacks.{stackPublicId}` — every member of that stack.
  - `users.{userId}` — that user only (other tabs count; other people do not).
- After a successful mutation, broadcast a small invalidation (`subject` + `public_id`). Do not put the full record, secrets, or API keys on the socket.
- The originating Echo connection is excluded (`toOthers()` / `X-Socket-Id`). The tab that just saved already has the HTTP response. Other tabs and other people reload.
- Partial Inertia reload of the current page's data props plus shared `sidebar` and `next_todo`. No full document navigation.
- If a text field, textarea, or select is focused, skip that reload and run it when the field blurs, so an in-progress edit is not overwritten.
- Last write wins. The reload shows whatever the server saved.

Subjects that must broadcast:

| Subject | Channel | Who else should see it |
|---|---|---|
| Task create, update, delete, status, assignees, reorder, subtask moves, container attach/detach, backlog promotion, sprint carry-over | stack | Container board, task sheet, sidebar, dashboard assigned tasks and time chart |
| Task comment create, update, delete, reaction | stack | Open task sheet comments |
| Container create, update, delete, member sync | stack | Sidebar and container views |
| Status set and status create, update, delete | stack | Status sets page, sidebar, boards that use the set |
| Team create, update, delete | stack | Team screens |
| Sprint series create, delete, next sprint | stack | Sprint screens and containers those sprints own |
| Stack AI settings update | stack | Stack settings page. Payload is only "settings changed" — never the key |
| Todo create, update, delete, complete, reopen, create-from-comment | user | Todos page, todos sheet, header next-todo, dashboard todos card |
| Standup note queued, completed, or failed | user | Dashboard standup card |

Shared Inertia props `sidebar` and `next_todo` reload when their subject changes, on every authenticated app page.

### Out of scope

- TanStack Start, or replacing Inertia visits with a websocket write protocol.
- Presence, cursors, typing indicators, and "X is viewing".
- Auth pages, welcome, onboarding, profile, security, and appearance. Those are session-local.
- Quote of the day.
- Pushing full Data objects over the socket, or optimistic merge of a neighbor's edit into a dirty form.
- A public websocket API for Sanctum clients. API mutations still broadcast so open browsers update; API clients themselves do not subscribe in this spec.
- Clicking through the Laravel Cloud Reverb toggle. The human does that.

### Acceptance criteria

- [ ] With two browsers in the same stack, saving a task, comment, container, status, or sprint change in one browser updates the other browser's open board, sheet, sidebar, or dashboard without a manual refresh.
- [ ] Completing or editing a personal todo updates the owner's other tab (todos page, header next-todo, dashboard todos card) and does not update a teammate's screen.
- [ ] When a standup note finishes or fails, the owner's open dashboard standup card updates without a refresh.
- [ ] The browser that submitted the change does not apply a second reload from its own event.
- [ ] A focused input is not wiped by an incoming reload.
- [ ] AI settings broadcasts do not contain the API key or any secret.
- [ ] A user who is not in the stack cannot subscribe to that stack channel. A user cannot subscribe to another user's channel.
- [ ] Existing HTTP actions, Data classes, and authorization are unchanged aside from the broadcast call at the end of a successful write.

### Access model

- **Routes:** authenticated app shell only. Channel auth is private. Default-deny.
- **Authentication:** session for Inertia and for `/broadcasting/auth`. No new Sanctum broadcast client.
- **Authorization:** stack channel allows the user only when `hasStack()` and the stack public id matches their stack. User channel allows only `auth()->id()`. Reuse existing policies on the HTTP reload; the socket does not grant access to data.
- **Data sensitivity:** broadcast payload is `subject` and `public_id` only. Exclude AI API keys, passwords, tokens, and internal numeric ids where a public id already exists. User channel uses the numeric user id only as the channel key (already how Laravel private user channels work); the payload still uses public ids for todos and standup notes.

### Data contracts (Spatie Data)

No HTTP Data contract changes. Existing Data classes stay the read and write shapes. The reload returns those same props.

| Class | Direction | Location | Notes |
|---|---|---|---|
| none new | — | — | Socket payload is an event, not a Data response |

- Sensitive fields excluded: AI API key, secrets, passwords, tokens. They must not be added to the event.
- Existing `JsonResource` / `FormRequest` to remove: none

### Actions & routes

No new web or API routes for the feature itself. `/broadcasting/auth` is the framework channel-auth endpoint (session, private).

Each mutating action below calls one new action after a successful write:

- `app/Actions/Realtime/BroadcastStackChange.php` — stack channel, `toOthers()`.
- `app/Actions/Realtime/BroadcastUserChange.php` — user channel, `toOthers()`.

Call `BroadcastStackChange` from the existing task, comment, container, status-set, team, sprint-series, and AI-settings write actions.

Call `BroadcastUserChange` from the existing todo write actions and from standup note status transitions (`RunStandup` and `GenerateStandupNoteJob` success and failure).

- Transport exceptions: broadcast is not an HTTP response. Web and API controllers keep calling the same write actions, so both transports emit the same event. Reason: one write path, browsers update either way.

### Database & migrations

- New tables/columns/indexes: none
- FK cascade behavior: n/a
- Unique constraints: n/a
- Expected row growth (12 months): n/a
- Destructive migrations: none

### Performance & scale

- Broadcasts implement `ShouldBroadcast` (queued on the `database` queue already in `.env.example`). The HTTP response does not wait for Reverb.
- Payload is a few strings. No full task graphs on the socket.
- Clients reload only the current page's props (`router.reload({ only })`), not the whole app.
- Multi-table writes stay in the transactions the actions already use. Broadcast after commit.
- Queued jobs: the broadcast itself. `GenerateStandupNoteJob` already exists and must broadcast when the note completes or fails.
- Caching: none

### Environment

Agents add keys only to `.env.example`. They do not open `.env`. The human copies values and points Laravel Cloud at Reverb.

Add, with empty or placeholder values:

- `REVERB_APP_ID`
- `REVERB_APP_KEY`
- `REVERB_APP_SECRET`
- `REVERB_HOST`
- `REVERB_PORT`
- `REVERB_SCHEME`
- `VITE_REVERB_APP_KEY`
- `VITE_REVERB_HOST`
- `VITE_REVERB_PORT`
- `VITE_REVERB_SCHEME`

Leave `BROADCAST_CONNECTION=log` in the example and comment that Laravel Cloud uses `reverb`. Leave `QUEUE_CONNECTION=database`.

### Risks & rollback

- Wrong channel auth would leak "something changed" events (not record bodies) to the wrong user. Mitigation: private channels and a test that the broadcast action targets the caller's stack and user only.
- A reload during typing would wipe text. Mitigation: defer reload while a field is focused.
- If the queue worker is down, other screens stay stale and the app still works over HTTP. Rollback: set `BROADCAST_CONNECTION=log` and remove the Echo subscription. No migration to undo.

---

## Part 2 — Execution plan

### Dispatch steps

1. **backend-agent** — Add `laravel/reverb` only after the human checkpoint below. Configure broadcasting, `routes/channels.php`, and the two broadcast actions. Call them at the end of each in-scope write action and from the standup job. Document new keys in `.env.example` only. Do not change Data validation or add HTTP endpoints.
2. **frontend-agent** — Add `laravel-echo` and `pusher-js` only after the same checkpoint. Subscribe in the authenticated sidebar layout. Map `subject` to a partial reload of the current page props plus `sidebar` / `next_todo`. Exclude the originating socket. Defer reload while a field is focused. Do not introduce a parallel client cache.
3. **tester-agent** — Action tests with `Event::fake` (or the broadcast fake) that one task write, one comment write, one todo write, and the standup job completion each dispatch the correct channel and subject, and that the AI settings broadcast payload has no key. No HTTP tests. No `RefreshDatabase`.
4. **code-review-agent** — mandatory gate. Reject full-record payloads, public channels, and any reload that navigates the whole page.
5. **documentation-agent** — ADR only: "Realtime updates via Reverb and Inertia partial reloads". Decision: invalidation plus partial reload, not a second store and not TanStack Start.

### Human checkpoints

- Approve dependencies before they are installed: `laravel/reverb`, `laravel-echo`, `pusher-js`.
- Human copies the new `.env.example` keys into `.env` and enables Reverb on Laravel Cloud. Agents must not open `.env`.
- Queue worker must be running or broadcasts stay queued. No migrate step.

### Frontend dependencies (backend-only specs)

none — this spec is full-stack. Echo event shape the frontend consumes:

```
{ subject: string, public_id: string | null }
```

### ADR required?

yes — "Realtime updates via Reverb and Inertia partial reloads". Invalidation and partial reload. Writes stay HTTP. TanStack Start is not part of this work.
