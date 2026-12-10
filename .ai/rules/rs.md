---
paths:
  - '**/*.rs'
  - '**/Cargo.toml'
---

# Rust

## Approved Rust crates
Approved for the desktop app and Rust runtime: tauri 2 and tauri-build, Tauri's official plugins (in use: opener, single-instance, window-state, dialog, updater; approved for later: notification, autostart), serde, serde_json, an HTTP client (ureq, or reqwest with a small Tokio runtime), keyring, anyhow/thiserror, chrono, regex, clap (derive), and dev-only test crates. `@tauri-apps/cli` is approved as a dev dependency for packaging. Anything else needs the owner's approval first. Stay on Tauri 2 until the owner decides to move to 3.

## The desktop app is a Tauri shell around the web app
The desktop app (apps/desktop) is a Tauri 2 window that loads the server's own web app; it has no screens of its own except the connect page in `apps/desktop/ui`. New features go in the web app, not in the desktop app. Its Rust side adds only what a browser can't: the built-in runtime, tray, OS notifications, autostart and updates. Remote pages never get Tauri commands: don't add a capability with `remote` URLs.

## Rust code talks only to /api/v1, tokens in the keychain or a private file
The desktop app's Rust side and the Rust runtime call only /api/v1 routes, never web routes, and never hard-code a server URL. Check GET /api/v1/instance (api_version, min_desktop_version) on connect. The desktop app keeps its built-in runtime's token in the system keychain, and only when there is none (such as on WSL; a locked or refusing keychain is an error, not a reason to use the file) in `~/.config/kviqi/desktop-runtime.json`, 0600 in a 0700 folder (decided by the owner on 2026-12-07). The headless `kviqi` command keeps its runtime token in `~/.config/kviqi/config.json`, created and rewritten 0600 in a 0700 folder, because background services often can't reach a keychain. Either way, a token never appears in a log, an error, a panic or Debug output. Network and disk work never runs on Tauri's main thread: use async commands with `spawn_blocking` for blocking calls.

## Updates come only from kviqi/desktop, signed with the owner's key
Packaged apps update from `https://github.com/kviqi/desktop/releases/latest/download/latest.json`, the one fixed address in the app: it is where the app comes from, not a kviqi server, and the check sends nothing about the person or their server. Updates must be signed with the owner's update key (`pubkey` and `requireSignedVersion` in `apps/desktop/tauri.conf.json`). The private key stays on the owner's computer: never in the repo, CI, a task or a log, and never read by an agent. Builds from source never update themselves. Releasing follows the `desktop-release` skill (decided by the owner on 2026-12-07).
