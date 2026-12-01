# Specs

Specs record what was decided when a feature was built. They are not kept in sync with later changes, so check [the backend requirements](../backend-requirements.md) and the code for what is true today.

Statuses were last reviewed on 2026-10-30 by comparing specs with routes, actions and pages. That review did not re-check every acceptance criterion.

| Spec | Status | Later changes |
|---|---|---|
| [API agents](2026-11-30-api-agents.md) | Accepted, built | General agents that run on kviqi's server through an OpenAI, OpenRouter or Anthropic key, with outside MCP servers. Planned as tasks in the kviqi launch project |
| [Project files and the project's knowledge](2026-11-25-project-files.md) | Approved, not built | Files on projects, summaries and search for agents. Planned as tasks in the kviqi launch project |
| [Coding agents ask, and plan first](2026-11-24-coding-agent-questions.md) | Implemented, not checked by hand | Coding agents ask in comments when unsure, and can plan before coding. Planned as tasks in the kviqi launch project |
| [Routines](2026-11-23-routines.md) | Implemented, not checked by hand | Agents that work on a schedule. Planned as tasks in the kviqi launch project |
| [Shared agents](2026-11-17-shared-agents.md) | Draft, built for review | Phase 8 of the agent platform plan |
| [Agent approvals](2026-11-11-agent-approvals.md) | Implemented | Phase 5, slice 3 of the agent platform plan |
| [Inbox, agent questions and follow-ups](2026-11-11-agent-inbox.md) | Implemented | Phase 5, slice 2 of the agent platform plan |
| [Chat](2026-11-14-chat.md) | Approved, slice 1 built | Phase 7 of the agent platform plan |
| [Laravel Cloud deploy](2026-11-14-laravel-cloud-deploy.md) | Draft, a checklist | Runs the server on Laravel Cloud instead of the homelab |
| [Coding agents and pull requests](2026-11-12-coding-agents.md) | Implemented, not checked by hand | Phase 6 of the agent platform plan |
| [Homelab deploy](2026-11-10-homelab-deploy.md) | Draft, waiting for the VM | Deploys `main` to a home server, with an always-on runtime |
| [Desktop app and Rust runtime](2026-11-10-desktop-app.md) | Draft. D1 and D2 are built | Replaces Phase 10 of the agent platform plan |
| [Agent platform](2026-10-30-agent-platform.md) | Approved, in progress | Current plan. Progress is planned as tasks in kviqi itself |
| [Realtime workspace sync](2026-09-28-realtime-workspace-sync.md) | Implemented | |
| [Live workspace updates](2026-09-28-live-workspace-updates.md) | Superseded | Replaced by realtime workspace sync: stack and user channels instead of a per-viewer channel |
| [Task sheet comments tab](2026-08-05-task-sheet-comments-tab.md) | Implemented | |
| [Task comments](2026-08-05-task-comments-backend.md) | Implemented | |
| [Command-palette search](2026-08-05-stack-command-palette-search-backend.md) | Implemented | |
| [Personal todos frontend](2026-08-05-personal-todos-frontend.md) | Implemented | |
| [Personal todos backend](2026-08-04-personal-todos-backend.md) | Implemented | |
| [Sprint backlog and planned promotion](2026-07-09-sprint-series-backlog-and-planned-promotion-backend.md) | Implemented | |
| [Dashboard stats](2026-07-09-dashboard-stats-foundation.md) | Implemented | |
| [Sidebar and container view](2026-07-07-sidebar-and-container-view-foundation.md) | Implemented | |
| [Subtasks and task moves](2026-06-25-subtasks-backend.md) | Implemented | |
| [Sprint series](2026-06-24-sprint-series-backend.md) | Implemented | |
| [Secondary task containers](2026-06-23-secondary-task-containers-backend.md) | Implemented | |
| [Stack multi-tenancy](2026-06-23-stack-multi-tenancy-backend.md) | Implemented | Invites replaced `POST /users`. Registration creates a user only, and the stack comes from onboarding. Containers gained `stack` or `invited` visibility |
| [Task management core](2026-06-12-task-management-core.md) | Implemented | The UI was built around `containers/tasks`, so some planned web pages were never built |

Features with no spec: tags, saved views, default container view, container briefs and standup AI (see [the feature guide](../features/standup-ai.md)).

## Mentions of TanStack Start

Older specs mention TanStack Start as a possible client or as a rejected alternative. Those lines are historical. The current position is in [ADR-0002](../adr/0002-agent-platform-and-deployment-model.md).
