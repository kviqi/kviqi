---
name: runtime-release
description: >-
  How to release a new version of the kviqi runtime (the `kviqi` program in
  services/runtime). Activate when asked to release, publish, tag or bump the
  runtime, when a change in services/runtime or crates/kviqi-api has to reach
  people's machines, or when server code needs a newer runtime version.
---

# Releasing the kviqi runtime

Installs download the latest release from the releases repo, `kviqi/runtime`, that `KVIQI_RELEASES_URL` points at (`config/services.php`). A release is a version bump merged to `main`, then a `runtime-vX.Y.Z` tag on that merge commit. How people install and update it is in the `runtime-install` skill and `docs/features/agents.md`.

## 1. Pick the version

Read the current one in `services/runtime/Cargo.toml`. Bump the minor (`0.9.0` → `0.10.0`) for anything people or the server notice: a new tool, a new kind of run, a changed flag. Bump the patch (`0.9.0` → `0.9.1`) for fixes only.

## 2. Check what needs the server first

The server must understand the new runtime before anyone installs it.

- **Sync protocol changed?** `SyncRuntime::PROTOCOL_VERSION` (PHP) and `PROTOCOL_VERSION` in `crates/kviqi-api/src/generated.rs` must match. A mismatch makes every sync fail with "Upgrade whichever side is older", so bump both, deploy the server, then release.
- **New values the server validates** (a tool id, a provider such as `deepseek`, a manifest field)? Merge and deploy the server change first. Runtime 0.7.0 went out this way, because older servers refused its new providers.
- **A server feature that needs the new runtime?** Gate it on the version the runtime reports (`$runtime->daemon_version`), with a constant next to the feature as `QueueAgentRun::PLANNING_RUNTIME_VERSION` does, and say in `docs/features/agents.md` which version it needs.

## 3. Bump the version

One commit, as its own PR or as the last commit of the feature PR:

1. Set `version` in `services/runtime/Cargo.toml`, then run `cargo check -p kviqi-runtime` so `Cargo.lock` follows.
2. Update `docs/features/agents.md` wherever it names a minimum version for a feature this release adds.
3. Run the Rust checks listed in `.cursor/agents/rust-agent.md` (fmt, clippy with `-D warnings`, tests). CI runs `cargo fmt --all --check`. If `cargo` isn't on `PATH`, use `~/.cargo/bin/cargo`.
4. Commit `Cargo.toml` and `Cargo.lock` as `Release the kviqi runtime X.Y.Z`, with one line on what's new.

## 4. Merge, then tag

Only merge when the owner says so. Then:

```bash
git checkout main && git pull
git tag runtime-vX.Y.Z
git push origin runtime-vX.Y.Z
```

The tag must be on a `main` commit with the bumped `Cargo.toml`. `.github/workflows/release-runtime.yml` refuses a tag that doesn't match the crate's version.

## 5. Watch the release

```bash
gh run list --workflow release-runtime.yml --limit 1
gh run watch <run-id>
```

It builds every platform and publishes `kviqi X.Y.Z`, with a `.sha256` per file, to the releases repo. That takes about 5 minutes. It uses macOS runner minutes, which count ten times. A 401 or 403 when publishing means the `KVIQI_RELEASES_TOKEN` secret has expired. Tell the owner, and don't work around it.

## 6. After publishing

- Releasing updates no machine by itself. Each machine updates by running the install command again, as `docs/features/agents.md` (installing the runtime) explains for Linux, macOS and Windows. A machine that installs on startup, like the Coder template in `services/coder/kviqi-docker`, updates when it restarts.
- Check with `kviqi --version` on the machine, or with `daemon_version` from `list_runtimes` in the kviqi MCP after its next sync.
- Tell the owner which version is out, link the GitHub release, and say what needs the server deployed first and which machines need updating.
