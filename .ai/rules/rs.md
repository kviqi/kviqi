---
paths:
  - '**/*.rs'
  - '**/Cargo.toml'
---

# Rust

## Approved Rust crates
Approved for the desktop app and Rust runtime: gpui-kit (pinned, it re-exports GPUI), serde, serde_json, an HTTP client (ureq, or reqwest with a small Tokio runtime), keyring, anyhow/thiserror, chrono, regex, clap (derive), and dev-only test crates. Anything else needs the owner's approval first. Upgrade gpui-kit on purpose, one version at a time — GPUI is pre-1.0 and breaks often.

## Desktop app talks only to /api/v1, tokens only in the keychain
The desktop app and Rust runtime call only /api/v1 routes, never web routes, and never hard-code a server URL. Check GET /api/v1/instance (api_version, min_desktop_version) on connect. The desktop app (and its built-in runtime from D3) keeps tokens only in the system keychain. The headless `kviqi` command keeps its runtime token in `~/.config/kviqi/config.json`, created and rewritten 0600 in a 0700 folder, because background services often can't reach a keychain. Either way, a token never appears in a log, an error, a panic or Debug output. Network and disk work never runs on the GPUI UI thread.
