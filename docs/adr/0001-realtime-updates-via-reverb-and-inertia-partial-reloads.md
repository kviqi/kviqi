# ADR-0001: Realtime updates via Reverb and Inertia partial reloads

**Status:** Accepted, mechanism still in use
**Date:** 2026-09-28
**Author:** MKF

> **Update 2026-10-30:** The realtime mechanism below is still how the app works. The rejected alternatives, including TanStack Start, reflect the product at the time and are no longer standing constraints. See [ADR-0002](0002-agent-platform-and-deployment-model.md).

## Context

Shared workspace screens stay stale until a manual refresh. Teammates editing tasks, comments, containers, statuses, sprints, or related stack data on one browser should see those changes on other open screens without replacing Inertia or introducing a second client state model.

Alternatives considered included a full client store with CRDT-style merge, TanStack Start as a new UI runtime, and pushing full records over websockets. Those would duplicate authorization and data contracts already owned by the server, increase secret-exposure risk on the socket, and pull the product away from the existing Inertia + Spatie Data stack. Laravel Cloud already supports Reverb, so a broadcast transport that invalidates and reloads server-authored props fits the current architecture.

## Decision

Use **Laravel Reverb** as the broadcast driver and **Laravel Echo** in the authenticated Inertia app shell.

- **Writes stay normal HTTP requests.** Controllers and actions keep their existing request/response contracts. The websocket is not a write protocol.
- **After a successful write commits**, a queued `ShouldBroadcast` event notifies other clients with `{ subject, public_id }` only. No full records, secrets, or API keys on the socket. Stack AI settings events signal that settings changed and never include the API key.
- **Private channels only:**
  - `stacks.{stackPublicId}` — shared stack work (tasks, comments, containers, statuses, teams, sprint series, AI settings).
  - `users.{userId}` — that user’s todos and standup note lifecycle.
- **Other browsers** map the subject to an Inertia `router.reload({ only })` of the props they are already allowed to see (page data plus shared `sidebar` / `next_todo` when relevant). The originating connection is excluded (`toOthers()` / `X-Socket-Id`). There is no second client store, no CRDT, and no TanStack Start.
- **Environment:** `.env.example` keeps `BROADCAST_CONNECTION=log` (Laravel Cloud uses `reverb`). A queue worker must be running for queued broadcasts to reach Reverb; without it the app still works over HTTP while other screens stay stale.

## Consequences

- The server remains the source of truth. Authorization on HTTP reloads continues to gate data; channel auth only decides who may hear that something changed.
- Clients stay simple: Echo subscription plus targeted partial reloads, with reload deferred while a text field, textarea, or select is focused so in-progress edits are not wiped.
- Last write wins: a reload shows whatever the server saved.
- Operational dependency on the queue worker and Reverb (or Cloud’s Reverb) for live sync; rollback is returning `BROADCAST_CONNECTION=log` and removing the Echo subscription—no migrations to undo.
- Payload size stays small, but every in-scope mutation must call the broadcast actions after commit, or peer screens will not update.
