---
name: desktop-release
description: >-
  How to release a new version of the kviqi desktop app (apps/desktop): bump
  it, tag it, build and sign the Linux packages, and publish them to
  kviqi/desktop, where installed apps find their updates. Activate when asked
  to release, publish, tag or bump the desktop app, when a change in
  apps/desktop has to reach people, or when the server starts needing a newer
  desktop app.
---

# Releasing the kviqi desktop app

Installed apps update themselves from the releases repo, `kviqi/desktop`. Each checks `https://github.com/kviqi/desktop/releases/latest/download/latest.json` when it starts and every six hours (`apps/desktop/src/updater.rs`). A release has a `.deb`, an `.AppImage`, their signatures inside `latest.json`, and `SHA256SUMS`. `apps/desktop/release.sh` builds and publishes all of it.

Publishing reaches everyone who has the app, and can't be taken back, so **never tag or publish without the owner's go-ahead** for that version.

## The update key

Every update is signed with the owner's update key. Installed apps refuse anything else.

- The private half is `~/.tauri/kviqi-desktop.key` on the owner's computer, with its password, both backed up in their password manager. **Never** read it, copy it, print it, or put it in the repo, a CI secret or a task.
- The public half is `pubkey` in `apps/desktop/tauri.conf.json`. `release.sh` refuses to publish if it doesn't match `~/.tauri/kviqi-desktop.key.pub`.
- **If the key is lost**, installed apps can never update again: everyone must download the next version by hand. Changing the key works the same way. Don't change it without the owner.

## 1. Pick the version

Read the current one in `apps/desktop/Cargo.toml`. Every release bumps the patch (`0.1.0` → `0.1.1`), new features included. Bump the minor (`0.1.x` → `0.2.0`) only for a big release, and only when the owner says so.

## 2. Check what the server needs

- **The server needs a newer app** when it starts relying on something only the new app does. Release the app first, then raise `GetInstance::MIN_DESKTOP_VERSION`. Apps older than that minimum show **Update the app** on their connect page (`apps/desktop/src/version.rs`).
- **The app needs a newer server** when it uses an endpoint or field the server doesn't have yet. Deploy the server first.
- **The built-in runtime changed** (`services/runtime`)? The app carries its own copy, so releasing the app updates it. Check `runtime-release` for what the server must understand first.

## 3. Bump the version

1. Set `version` in `apps/desktop/Cargo.toml`, then run `cargo check -p kviqi-desktop` so `Cargo.lock` follows.
2. Run the Rust checks in `.cursor/agents/rust-agent.md` (fmt, clippy with `-D warnings`, tests).
3. Commit `Cargo.toml` and `Cargo.lock` as `Release the kviqi desktop app X.Y.Z`, with one line on what's new, and merge it once the owner agrees.

## 4. Tag, build and publish

On the owner's computer, which has the key, and only with their go-ahead:

To try the build and the key first without publishing anything: `apps/desktop/release.sh X.Y.Z --dry-run`. It needs only the version in `Cargo.toml` and the key.

```bash
git checkout main && git pull
git tag desktop-vX.Y.Z
git push origin desktop-vX.Y.Z
apps/desktop/release.sh X.Y.Z
```

The script refuses unless:
- the work tree is clean
- the commit is the pushed tag, on main
- `kviqi/desktop` has a commit (GitHub can't tag a release in an empty repo) and no `vX.Y.Z` yet
- `Cargo.toml` has that version
- the key matches the app's pubkey

Then it:
- asks for the key's password
- builds both packages without the key, then signs each with it, for the version
- checks every signature the way installed apps will (the key, the file, the version), and stops before publishing if one would be refused
- writes `latest.json` and `SHA256SUMS`
- publishes `vX.Y.Z` to `kviqi/desktop` as a draft, then makes it the latest release once every file is there

It needs `gh` signed in with write access to `kviqi/desktop`, Node with `npm install` done, and the Tauri build libraries (`docs/features/desktop-app.md`). The first AppImage build downloads Tauri's bundling tools from GitHub.

If a run fails after creating the release, it leaves a draft. Nobody can see or install a draft, so delete it (`gh release delete vX.Y.Z --repo kviqi/desktop`) and run the script again.

## 5. After publishing

- Open `https://github.com/kviqi/desktop/releases/latest/download/latest.json`. It should name the new version.
- Installed apps offer the update the next time they start, or within six hours. Apps built from source never update.
- Tell the owner which version is out, link the release, and say if the server's minimum desktop version can now be raised.

## If a release is broken

Never delete a published release that apps may have installed, and never publish a lower version: apps only move to a newer one. Fix it and release the next patch version.
