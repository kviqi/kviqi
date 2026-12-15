# Desktop app

kviqi in its own window, built with [Tauri](https://v2.tauri.app/). It lives in `apps/desktop`.

The window shows your server's web app, so everything you can do in the browser works here too. It can also run your agents on this computer, with nothing else to install. Later versions add a tray icon, notifications and starting at login.

This is an early version, for Linux.

## Install it

Download the newest version from the [kviqi desktop releases](https://github.com/kviqi/desktop/releases/latest):

- **Ubuntu or Debian:** the `.deb`. Install it with `sudo apt install ./kviqi_*_amd64.deb`, then start **kviqi** from your apps.
- **Any other Linux:** the `.AppImage`. Put it somewhere of your own, such as `~/Applications`, make it runnable with `chmod +x kviqi_*_amd64.AppImage`, and start it. If it says no `fusermount` was found, install `fuse3`.

`SHA256SUMS` in each release lets you check a download: `sha256sum --check --ignore-missing SHA256SUMS`.

## Updates

The app looks for a newer version when it starts and every six hours. It downloads it in the background, checks that kviqi signed it, then asks you to **Restart now** or **Later**. Restarting stops agents running on this computer for a moment. Later asks again next time you start the app.

- The `.deb` asks for your password to install the update, as any system package does. If you cancel, it may ask once more in another window, then says the update failed. Nothing changes, and you can update next time.
- The AppImage replaces itself, with no password.

When your server needs a newer app, the connect page says so and shows **Update the app**.

To look for updates, the app reads `latest.json` from the releases on GitHub. It sends nothing about you or your server.

## Build it from source

Install Rust with [rustup](https://rustup.rs/). It needs Rust 1.92 or later.

Then the system libraries. On Ubuntu or Debian:

```bash
sudo apt-get install build-essential curl wget file libssl-dev libxdo-dev \
  libwebkit2gtk-4.1-dev libgtk-3-dev libayatana-appindicator3-dev librsvg2-dev
```

Other Linux systems: see [Tauri's list](https://v2.tauri.app/start/prerequisites/#linux).

From the repo root:

```bash
cargo run -p kviqi-desktop
```

The first build takes a few minutes. If `cargo` isn't found, it's in `~/.cargo/bin`. An app built from source never updates itself: pull the newest code and build it again.

## Connect to your server

1. Enter the address you open kviqi at in the browser, such as `https://kviqi.com` or `http://localhost:8000`, and press **Connect**.
2. Sign in as you do in the browser. The app opens your dashboard.

Next time the app connects to the same server by itself, and you stay signed in.

The app refuses a server it can't work with, and says why: when the address isn't a kviqi server, when the server needs a newer app, or when the server is too old for this app.

To use another server, press **Ctrl+Shift+S**.

## Using it

- **Links to other sites**, such as links in task descriptions and pull request links, open in your normal browser.
- **Signing in to an outside service**, for example when you add a connection, happens in the window and brings you back to kviqi.
- **Alt+←** and **Alt+→** go back and forward, and **Ctrl+R** or **F5** reloads the page.
- Starting the app again brings the open window to the front instead of opening a second one.
- The window opens at the size and place you left it.

## Agents on this computer

The app can run your kviqi agents here, with the AI tools installed on this computer: Claude Code, Codex, Gemini CLI, Cursor, Qwen Code or opencode. It's the same runtime as the `kviqi` command, built in.

The first time you connect, the app shows **Agents on this computer**. Open it again any time with **Ctrl+Shift+A**.

1. Press **Pair this computer and turn on**.
2. The window shows kviqi's Runtimes page, asking you to approve this computer. Give it a name you'll recognise, such as Work laptop, or leave it empty to use the computer's own name, and approve it. You can rename it later under **Settings → Runtimes**.
3. The app starts running agents. The page shows whether it's connected, how many agents are running, and which AI tools it found.

Agents run while the app is open. Quitting stops them. Next time you open the app, it starts again by itself. Press **Turn off** to stop running agents here.

If you install an AI tool while the app is open, quit the app and open it again so it finds the tool. The app finds tools in the folders your shell's `PATH` lists, such as the ones nvm adds, even when you start it from your apps menu. That works with bash, zsh and similar shells. With fish, start the app from a terminal, or install the tools in a folder on the system's `PATH`.

**Already using the `kviqi` service?** The app won't run a second runtime next to it. Keep using the service, or stop it with `kviqi stop` and turn on the app's instead.

**If you remove this computer** on the Runtimes page, the app stops running agents and forgets it. Turn it on again to pair it again.

**Where its key is kept:** in your system keychain: GNOME Keyring, or KWallet with its Secret Service support turned on. A computer without one, such as WSL, keeps it in `~/.config/kviqi/desktop-runtime.json`, which only you can read. If your keychain is locked, the app says so instead: unlock it and turn on again. Agents' clones and worktrees go in `~/.local/share/com.kviqi.desktop/runtime`.

## Good to know

**Passkeys** may not work in the window on Linux. Sign in with your password and two-factor code instead.

**What's saved:** the server's address and whether agents run here in `~/.config/kviqi/desktop.json`, the window's size and place, and your sign-in, the same way the browser keeps it, in `~/.local/share/com.kviqi.desktop`.
