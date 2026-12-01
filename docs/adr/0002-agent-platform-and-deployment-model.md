# ADR-0002: Agent platform and deployment model

**Status:** Accepted. Decision 7 and the TypeScript part of decision 1 are replaced by [ADR-0003](0003-native-desktop-app-and-rust-runtime.md)
**Date:** 2026-10-30
**Author:** MKF

## Context

The product is moving toward AI agents working on tasks, and it must run both on an instance we host and on anyone's own server. Only one of these has to be available at first.

An earlier outside proposal suggested replacing the Inertia frontend with a standalone React app, moving Laravel to `apps/api`, shipping an Electron app before any agent work, and adding Redis, Horizon and S3. A review against this repo found that those parts would delay agents and make self-hosting harder. The core of the proposal was sound: Laravel as control plane, a separate daemon for execution, and a clear split between tasks, runs and attempts.

Earlier documents, including the rejected alternatives in ADR-0001, were written for a narrower product and do not limit these choices.

## Decision

1. **Laravel is the control plane and source of truth.** A separate TypeScript daemon runs agents on a machine the user controls. It connects outbound and has no database access.
2. **Inertia stays for now.** Agent UI goes into the existing task sheet. This is not a permanent ban on a standalone frontend: the question reopens when there is a need Inertia cannot meet.
3. **Laravel stays at the repo root.** New code goes in `services/runtime` and `apps/desktop`.
4. **One codebase, one image, no deployment-mode branches.** Hosted and self-hosted differ only in configuration.
5. **Hosted is available first, self-hosted second.** The hosted environment already exists, while self-hosting needs packaging. Rules in the plan keep self-hosting from being blocked in the meantime.
6. **The required services are Postgres, Reverb and a queue worker.** A scheduler, Redis and S3 stay optional.
7. **Electron comes late and loads a server URL.** *(Replaced by ADR-0003: a native GPUI app.)* One build works with any server, and it cannot drift out of step with a self-hosted server's version.
8. **Agents are personal, and run their owner's own tools.** You create an agent, pick one of your machines and a tool found on it, such as your own `claude`, and only you can start it. Anything shared across a stack runs elsewhere later: a hosted sandbox such as Coder, or an API key through a service such as OpenRouter. Running them is at the owner's own risk, and kviqi says so but never blocks it. See [the agents guide](../features/agents.md#your-own-risk).
9. **Agents are represented by non-login `users` rows.** Existing assignees, comments, activity logging and policies then work unchanged. Agents aren't container members: their owner decides where they are assigned.
10. **Daemon and run credentials are separate from Sanctum personal tokens.** Nothing checks Sanctum abilities today, and a runtime cannot be a guard user.
11. **Run state is authoritative in Laravel.** A stale daemon cannot change a run, and anything that may have had side effects is never retried automatically. Lease expiry is left out until stuck runs prove to be a real problem, because Cancel always clears one.
12. **Agents are teammates, built into everything.** Assigning a task to an agent starts the work based on what it is good at, tagging one in a comment asks it something, and you can chat with one. Results land on the task, so nobody needs a separate tab. Agents are a main section in the sidebar, not a setting.
13. **It is built for the owner and their work first, then open source.** There are no paid plans. Pricing only comes up again if real use makes server costs a problem.

The details and the phases are in the [agent platform plan](../specs/2026-10-30-agent-platform.md).

## Consequences

- Agent work can start without a frontend rewrite, and the first useful release needs no new hosting.
- Self-hosting stays simple: one image and a handful of processes.
- Some web-specific behaviour stays tied to Inertia, so a future non-browser client would rely on the existing `/api/v1` API.
- The desktop app needs a network connection, which is acceptable because the server is the source of truth.
- In the first release a runtime is trusted by its owner. Shared runtimes need real isolation first.
- The daemon and server release separately, so the sync protocol must be versioned from the start.
- `.ai/rules/appconfig.md` (one `ai` queue) changes when server-run agents are built.

## Relationship to ADR-0001

The realtime mechanism in ADR-0001 stays: small hints on private channels, with clients re-fetching through authorized requests. Its rejected alternatives are history, not a standing constraint.
