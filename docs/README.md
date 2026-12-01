# Documentation

| Where | What |
|---|---|
| [../README.md](../README.md) | **Start here:** what kviqi is and how to run it |
| [../CHANGELOG.md](../CHANGELOG.md) | What each release changed, also shown on the `/changelog` page |
| [specs/2026-10-30-agent-platform.md](specs/2026-10-30-agent-platform.md) | The plan for agents. What's next is planned as tasks in kviqi itself |
| [specs/2026-11-10-desktop-app.md](specs/2026-11-10-desktop-app.md) | The plan for the native desktop app and the Rust runtime |
| [specs/2026-11-10-homelab-deploy.md](specs/2026-11-10-homelab-deploy.md) and [specs/2026-11-14-laravel-cloud-deploy.md](specs/2026-11-14-laravel-cloud-deploy.md) | Where the server runs: a homelab VM, or Laravel Cloud |
| [adr/](adr/) | Architecture decisions. [ADR-0002](adr/0002-agent-platform-and-deployment-model.md) sets the current direction, and [ADR-0003](adr/0003-native-desktop-app-and-rust-runtime.md) changes the desktop app and runtime |
| [backend-requirements.md](backend-requirements.md) | What the backend does today |
| [specs/](specs/README.md) | Feature specs, with an index showing which are implemented or superseded |
| [features/](features/) | User-facing feature guides |
| [features/desktop-app.md](features/desktop-app.md) | How to build, run and sign in to the desktop app |
| [features/mcp.md](features/mcp.md) | Use kviqi from your own Claude or another AI, through MCP |
| [features/routines.md](features/routines.md) | Agents that work on a schedule by themselves |
| [features/files.md](features/files.md) | A project's files, how kviqi reads them, and where they're stored |
| [ideas.md](ideas.md) | Product ideas that have shipped |
| [templates/spec.md](templates/spec.md) | Spec template |
| `design_handoff_*/` | Design references used to build a feature. These are prototypes, not the current design system |
| [../DESIGN.md](../DESIGN.md) | The current design system, and the source of truth for UI work |
| [../AGENTS.md](../AGENTS.md) | Conventions and workflow for coding agents |
| [../.ai/rules/](../.ai/rules/index.md) | Short, path-scoped project rules |

**If documents disagree:** the code is right about what exists today, and ADR-0002 and the agent platform plan are right about where the product is going. Older specs record what was decided at the time.
