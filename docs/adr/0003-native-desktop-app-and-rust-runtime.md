# ADR-0003: Native desktop app with GPUI, and a Rust runtime

**Status:** Accepted
**Date:** 2026-11-10
**Author:** MKF

## Context

[ADR-0002](0002-agent-platform-and-deployment-model.md) planned the desktop app as a late Electron shell that loads a server's web app, and the runtime as a TypeScript daemon.

The goal has changed. The desktop app is meant to be the main way to use kviqi once the agent work is in place, not a wrapper around a web page. It should feel fast and native, and it should run your agents for you, with no terminal and no Node.

[GPUI](https://www.gpui.rs/) is the UI framework behind the Zed editor. [GPUI Kit](https://gpui-kit.com/) (Apache-2.0, by Longbridge) builds on it with 75+ components: inputs, a text area, virtual lists, data tables, menus, dialogs, a sidebar, tabs, a command palette, Markdown rendering, a date picker, themes with dark mode, and AccessKit accessibility. It runs on Linux, macOS and Windows.

GPUI has no webview on Wayland. An app built on it cannot show the web app inside itself, so every screen in it is native.

## Decision

1. **The desktop app is a native Rust app built with GPUI Kit.** It replaces the Electron plan. It lives in `apps/desktop`.
2. **The browser version stays, as the React and Inertia app we have.** It stays complete, so nobody has to install anything. It is also the place for screens the desktop app does not have yet.
3. **The desktop app talks to the server only through `/api/v1`.** It uses the same actions and `Data` classes as the web app, so business logic stays in one place.
4. **The runtime is ported to Rust.** One Rust crate runs agents, both inside the desktop app and as the headless `kviqi` command for machines without the app. The TypeScript daemon in `services/runtime` is retired once the Rust one can do everything it does.
5. **The desktop app signs in through the browser.** It shows a code, you approve it in the web app, and it gets its own personal token. Passkeys and two-factor work without the app handling them.
6. **The app's runtime keeps its own credential.** The app holds a personal token for you and a separate runtime token for its built-in runtime, as ADR-0002 requires. Both are kept in the system keychain.
7. **`/api/v1` changes are additive.** A desktop app and a self-hosted server can be on different versions. `GET /api/v1/instance` says which API version the server has and the oldest desktop version it supports, and the app says clearly when one of them needs updating.

## Consequences

- There are two clients to keep up. To keep that manageable, the desktop app starts with the screens used every day, and everything else stays in the browser.
- The app no longer loads a server's web app, so it can drift out of step with the server. Additive API changes and the version check in `/api/v1/instance` handle this, replacing ADR-0002's reason for Electron.
- Anything the web app can do but `/api/v1` can't must get an API route before the desktop app can do it.
- Live updates need a Reverb connection from Rust, and broadcast channel authorization that accepts a personal token.
- The project gains a Rust toolchain, a Cargo workspace and a Rust job in CI. GPUI is pre-1.0 and changes often, so GPUI Kit is pinned and upgraded on purpose.
- Writing new runtime features once, in Rust, is cheaper than writing them in TypeScript and porting them later. So the port comes before the runtime grows in Phase 5.

## Relationship to ADR-0002

This replaces decision 7 (Electron) and the "TypeScript" part of decision 1. The daemon is still separate, connects outbound and has no database access. Everything else in ADR-0002 stands.

The plan is in the [desktop app spec](../specs/2026-11-10-desktop-app.md).
