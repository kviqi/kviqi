# Spec: Native desktop app and Rust runtime

**Date:** 2026-11-10
**Author:** MKF
**Status:** Draft
**Scope:** Desktop app (Rust, GPUI Kit), runtime port to Rust, and the API changes they need

This replaces Phase 10 (Electron) of the [agent platform plan](2026-10-30-agent-platform.md). The decisions behind it are in [ADR-0003](../adr/0003-native-desktop-app-and-rust-runtime.md). Each phase below gets its own `/build` run, or its own spec when it needs one.

---

## Part 1 — Requirements

### Problem & goal

Once agents work in the browser, kviqi should be used mostly from a fast native desktop app. The app runs your agents for you, so there is no terminal step and no Node to install. The browser version stays complete, for anyone who doesn't want to install anything.

### Order

| Step | What | When |
|---|---|---|
| D1 | Proof of concept: sign in, browse tasks, read and write comments | Next, right after Phase 4 |
| D2 | The runtime in Rust, replacing the TypeScript daemon | Right after D1, before Phase 5 |
| | Phases 5–7 in the browser: agents that act, coding agents, chat | As planned. Runtime work is done in Rust |
| D3 | First real release: the daily-use core, with the runtime built in | After Phase 7. From here the app is the main focus |
| D4 | macOS and Windows, packaging and updates | After D3 |

**Why this order:**

- **D1 early.** It is small, and it shows whether GPUI Kit, the API and browser sign-in work together before anything depends on them.
- **D2 before Phase 5.** Phases 5 and 6 add most of the runtime's code: the tool gateway, parked runs and working copies. Writing that once in Rust is cheaper than writing it in TypeScript and porting it later. The cost is that Phase 5 starts one step later.
- **D3 after Phase 7.** By then the agent features are settled, so the app is built once against a stable API instead of chasing it.

### In scope

- `apps/desktop`: a GPUI Kit app, Linux first.
- Sign-in through the browser with a code, for any server URL.
- The daily-use core in D3:
    - the sidebar
    - task list and board
    - the task sheet with details, subtasks, comments and `@`-mentions
    - todos
    - search
    - agents, runtimes and runs
- A Rust runtime crate, used by the app and by a headless `kviqi` command with today's commands.
- Live updates over Reverb, with polling as the fallback.
- OS notifications, a tray icon and starting at login.
- API routes for anything in the daily-use core that only the web app can do today.

### Out of scope

- Replacing the browser version.
- In the app, until later: stack settings, sprint planning, the dashboard, standups, container briefs and AI settings. These open in the browser.
- Offline use. The server is the source of truth.
- Mobile.
- An embedded webview. GPUI's webview does not work on Wayland.

### Acceptance criteria

**D1, proof of concept**

- [x] On Linux, `cargo run` in `apps/desktop` opens the app. You enter a server URL and sign in by approving a code in the browser.
- [x] It shows your containers, a container's tasks, and a task's details and comments.
- [x] You can post a comment and reply in a thread, and the app shows the result.
- [ ] Signing out deletes the token, both locally and on the server.

**Progress:** the server side of D1 (device sign-in, sign-out and the version fields) is built. The app is built in `apps/desktop` and its checks pass (`cargo fmt`, `clippy` and `cargo test`). It was tried by hand against a local server: signing in by code and posting a comment both work. How to run it is in the [desktop app guide](../features/desktop-app.md).

**D2, runtime in Rust**

- [x] `kviqi setup`, `login`, `start`, `stop`, `status` and `doctor` behave like the TypeScript version, with the same config file and systemd service.
- [x] The pretend agent and Claude Code run end to end against a real server. Redaction, time limits and budgets match today's.
- [x] Rust types for the sync protocol are generated from the `Data` classes, and CI fails when they are out of date.
- [x] The TypeScript daemon is removed, and the docs only describe the Rust one.

**Progress:** built. `services/runtime` is the Rust crate `kviqi-runtime`, and the server client and generated types are in `crates/kviqi-api`, shared with the app. `php artisan kviqi:rust-types` writes the types, and CI runs it with `--check`. A real research agent answered a comment tag through the Rust runtime on this machine. The pretend agent is covered by tests. The Rust version differs from the TypeScript one on purpose in four small ways: it doesn't follow redirects and says where the server moved, unknown flags are errors, the `env` file goes only to `claude`, and it has no Ctrl-C handler of its own. Stopping it still stops `claude`, and any empty temp folders left behind are removed on the next start.

**D3, first release**

- [ ] Everything in the daily-use core works in the app.
- [ ] The app pairs its own runtime in one step after sign-in. Your agents run while the app is open or in the tray, with nothing else installed.
- [ ] Changes made in the browser show up in the app within a few seconds.
- [ ] An agent's answer or question gives an OS notification. Clicking it opens the task.
- [ ] Screens not in the app open in the browser at the right page.
- [ ] The app says clearly when it or the server is too old for the other.

**D4, other platforms**

- [ ] Signed builds for macOS (15 or later) and Windows, a Linux `.deb` and tarball, and a way to update.
- [ ] Starting at login works on all three.

### Access model

- **Routes:** authenticated, except the device sign-in start and poll, which are public and throttled, like runtime pairing.
- **Authentication:**
    - The app uses a Sanctum personal token that it gets through device sign-in. The token is named after the machine, expires, and can be revoked from API token settings.
    - The built-in runtime uses its own runtime token, as today.
    - Both tokens are kept in the system keychain.
- **Authorization:** unchanged. The same actions and policies run for both clients. Broadcast channel authorization must also accept a personal token. Today `/broadcasting/auth` only accepts the web session.
- **Data sensitivity:**
    - Tool logins and API keys stay on the machine, as today.
    - The app never sees a password, a passkey or a 2FA code. Those only happen in the browser.

### Data contracts (Spatie Data)

| Class | Direction | Location | Notes |
|---|---|---|---|
| `StartDeviceSignInData`, `PollDeviceSignInData`, `ApproveDeviceSignInData` | input | `app/Actions/DeviceSignIn/Data/` | Same shape as runtime pairing |
| `DeviceSignInStartedData` | output | `app/Actions/DeviceSignIn/Data/` | The device code, user code, verification URL, expiry and poll interval |
| `DeviceSignInStatusData` | output | `app/Actions/DeviceSignIn/Data/` | Includes the token once approved |
| `DeviceSignInRequestData` | output | `app/Actions/DeviceSignIn/Data/` | The device name and code shown on `/device` |
| `InstanceData` | output | existing | Adds `api_version` and `min_desktop_version` |

- **Rust types:** an Artisan command generates Rust `serde` types from the `#[TypeScript]` `Data` classes into `crates/kviqi-api`, the same way the TypeScript types are generated. It is `php artisan kviqi:rust-types`, added in D2, because the sync protocol has to match exactly. D1 wrote the few types it needed by hand.
- **Sensitive fields excluded:** the token appears only in the one poll response that delivers it.

### Actions & routes

| Action | Web route | API route | Notes |
|---|---|---|---|
| `DeviceSignIn/StartDeviceSignIn` | n/a | `POST /api/v1/auth/device/start` | Public, throttled |
| `DeviceSignIn/PollDeviceSignIn` | n/a | `POST /api/v1/auth/device/poll` | Public, throttled |
| `DeviceSignIn/ShowDeviceSignIn`, `DeviceSignIn/ApproveDeviceSignIn` | `GET`/`POST /device` | n/a | You approve in the browser, where your login is. Works before you have a stack. Agents can't approve |
| `ApiToken/DeleteCurrentApiToken` | n/a | `DELETE /api/v1/auth/token` | Signs out by deleting the token the request used |
| `AgentRuntime/ApprovePairing` | existing | `POST /api/v1/agent-runtimes/pairings/approve` | New API route, so the app can pair its own runtime |
| Broadcast auth | n/a | `POST /api/v1/broadcasting/auth` | `auth:sanctum` |

- **Transport exceptions:** device approval is web-only, because it needs a browser login.
- **Gaps to close in D3:** compare the daily-use core's web routes with `/api/v1` and add what's missing. Most of it exists already: tasks, comments, todos, containers, navigation, search, agents, runs and runtimes.

### Database & migrations

- **New tables, columns and indexes:** `device_sign_ins`, shaped like `ai_runtime_pairings` but with no public id: `device_name`, a device code hash, a short user code, `approved_by` and `expires_at`. No token id is stored. The row is deleted when the token is issued.
- **Foreign keys:** `approved_by` sets null when the user is deleted.
- **Unique constraints:** the user code and the device code hash.
- **Expected row growth (12 months):** a few per person. Expired rows are deleted when a new sign-in starts.
- **Destructive migrations:** none.

### Performance & scale

- The app re-fetches after a broadcast hint, as the web app does. It never polls faster than the web app.
- Long lists use GPUI Kit's virtual list and data table.
- Network calls run off the UI thread. Decided in D1: a blocking HTTP client, `ureq`, on GPUI's background executor. There is no Tokio.

### Risks & rollback

| Risk | Mitigation |
|---|---|
| GPUI is pre-1.0 and changes often | Pin GPUI Kit. Upgrade on purpose, one version at a time |
| GPUI's docs are thin | Lean on GPUI Kit's docs and examples. D1 exists to find the hard parts early |
| Two clients drift apart | Business logic stays in actions. The app covers only the daily-use core. The browser stays complete |
| App and server versions drift apart | Additive `/api/v1` changes and the version check in `/api/v1/instance` |
| GPUI Kit lacks a kanban board and an `@`-mention picker in a text area | Build both from GPUI drag-and-drop and a popover |
| Linux needs Vulkan, and macOS needs version 15 or later | Say so in the install guide. `doctor` checks it |
| Accessibility differs between platforms | GPUI Kit uses AccessKit. Test with a screen reader on each platform before D4 ships |
| Signing and notarizing for macOS and Windows costs money and setup | Left until D4. Linux needs neither |
| The runtime port breaks working agents | Run both side by side in D2. Remove TypeScript only when Rust matches it on the same tests |

**Rollback:** the app and the new routes are additive, so the browser keeps working without them. The TypeScript daemon stayed as a fallback until the end of D2, and is now removed.

---

## Part 2 — Execution plan

### Proposed layout

```text
Cargo.toml              workspace
apps/desktop/           the GPUI Kit app (binary: kviqi-desktop)
services/runtime/       the runtime crate and the headless `kviqi` binary
crates/kviqi-api/       the server client and the generated types, shared by both
```

Each crate decides its own internal modules. The API client moved from `apps/desktop/src/api` to `crates/kviqi-api` in D2, when the runtime needed it. A new top-level folder needs your approval.

### Dispatch steps

Rust work goes to **rust-agent** (`.cursor/agents/rust-agent.md`), which follows the Rust rules in `.ai/rules/rs.md`.

1. **D1:** **rust-agent** builds the app. **backend-agent** builds device sign-in.
2. **D2:**
    - **rust-agent** ports `services/runtime`, test by test.
    - **backend-agent** writes the Rust type generator and the CI check.
3. **D3:**
    - **backend-agent** closes the API gaps and adds token-based broadcast auth.
    - **rust-agent** builds the screens, the tray, notifications and live updates.
4. **D4:** **rust-agent** does packaging and updates.
5. For every step:
    - **tester-agent**: action tests for new PHP. Rust tests run with `cargo test`.
    - **code-review-agent**: mandatory.
    - **documentation-agent**: install guide, `features/agents.md`, roadmap.

### Testing

- PHP: action tests, following `.agents/skills/testing-conventions/SKILL.md`. Device sign-in and token broadcast auth are transport contracts, so they also get route tests, like pairing.
- Rust: unit tests for the API client and the runtime. For the runtime, a fake server and a fake CLI, as the TypeScript tests use today. GPUI Kit's UI test helpers for key screens.
- CI: a Linux Rust job running `cargo fmt --check`, `clippy` and `cargo test`, with GPUI's system libraries installed. It also checks that the generated Rust types are up to date.

### Human checkpoints

- **Dependency approvals:**
    - In D1: the Rust toolchain in CI, `gpui-kit` (Apache-2.0), an HTTP client, `serde`, and a keychain crate.
    - In D3: a WebSocket client for Reverb, and a notification crate.
- **Approve the layout:** a root `Cargo.toml` and any new top-level folder.
- `php artisan migrate` after D1's backend step.
- **D4:** an Apple Developer account and a Windows code signing certificate, or a decision to ship unsigned for now.

### Frontend dependencies

The web app gains one page: approving a device sign-in, at `/device`. Nothing else in the React app changes.

### ADR required?

Yes. [ADR-0003](../adr/0003-native-desktop-app-and-rust-runtime.md): a native GPUI app instead of Electron, and a Rust runtime instead of TypeScript.
