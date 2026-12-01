# Desktop app

A native kviqi app, built in Rust with [GPUI Kit](https://gpui-kit.com/). It lives in `apps/desktop`.

This is the proof of concept. It runs on Linux only, and it hasn't been tried by hand against a real server yet. The browser version stays complete. See the [plan](../specs/2026-11-10-desktop-app.md) and the roadmap.

## Install what it needs

Install Rust with [rustup](https://rustup.rs/). It needs Rust 1.92 or later.

Then the system libraries. On Ubuntu or Debian:

```bash
sudo apt-get install build-essential cmake libwayland-dev libx11-dev libx11-xcb-dev \
  libxkbcommon-dev libxkbcommon-x11-dev libfontconfig-dev libfreetype-dev \
  libvulkan-dev libssl-dev libdbus-1-dev libzstd-dev
```

You also need:

- **A working Vulkan driver.** GPUI draws with Vulkan.
- **A keychain.** GNOME Keyring or KWallet must be running. The app keeps its token there.

## Build and run

From the repo root:

```bash
cargo run -p kviqi-desktop
```

The first build takes a few minutes. If `cargo` isn't found, it's in `~/.cargo/bin`.

## Sign in

1. Enter your server's URL, such as `http://localhost:8000`, and press **Connect**. The app remembers it for next time.
2. Press **Sign in with your browser**. The app shows a code.
3. Press **Open the browser**, check that the code matches, and approve it. You approve in the browser, where you're already logged in, so the app never sees your password.
4. The app signs you in by itself once you approve.

The app refuses a server it can't work with, and says so. That happens when the server's API is a different version, or when the server needs a newer app.

**What's saved:** the token is kept in the system keychain. Only the server URL is saved to a file, `~/.config/kviqi/desktop.json`. If the keychain isn't available, you stay signed in until you close the app.

## What it can do so far

- The sidebar lists your containers: projects, sprints and lists.
- Pick a container to see its open top-level tasks.
- Pick a task to see its title, status, description and comment threads.
- Write a comment, or press **Reply** on one to answer in its thread.

For everything else, use the browser for now.

## Sign out

Press **Sign out** in the sidebar. The token is deleted on the server and in the keychain.

If the server rejects the token, for example because you revoked it in API token settings or it expired, the app takes you back to sign-in.
