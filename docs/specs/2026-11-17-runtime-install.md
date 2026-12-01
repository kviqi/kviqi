# Spec: Install kviqi with one command

**Date:** 2026-11-17
**Author:** MKF
**Status:** Accepted. Slice 1 in progress
**Scope:** The `kviqi` runtime's release builds, install scripts, pairing with a token, and the Runtimes page

## Why

Agents never run on the kviqi server. They run in `kviqi`, a small program on your own computer, a server, or a Coder workspace. Today the Runtimes page shows a command but gives no way to get the program. The only way to get it is to build it from the repo with Rust.

Installing should be as easy as this: copy one command from the Runtimes page, paste it into a terminal, and you're done.

## What you do

1. Open **Settings → Runtimes** and choose **Connect this computer**. The page picks your operating system.
2. Copy the command and run it in a terminal:
   - Mac and Linux: `curl -fsSL https://<server>/kviqi/install.sh | sh -s -- --token <token>`
   - Windows, in PowerShell: `$env:KVIQI_TOKEN="<token>"; irm https://<server>/kviqi/install.ps1 | iex`
3. The command downloads `kviqi`, checks it, installs it, pairs it with your account and starts it in the background. It comes back by itself whenever you log in. There is no code to approve, because the token says who you are.

The same command works on a server over SSH, and in a Coder workspace's startup script.

Anyone who would rather not pipe a script into a shell can download the file for their system, then run `kviqi setup --server <server>` and approve the code it shows, as before.

## Decisions

- **A command, not a double-click installer.** A browser download of an unsigned app is blocked on macOS and gets a SmartScreen warning on Windows, and signing both costs money every year. A terminal download has neither problem. Later, the desktop app can be signed and run agents itself.
- **Builds come from GitHub Actions, not the server.** Laravel Cloud has no Rust, and its disk is wiped on every deploy. Each `runtime-v*` tag builds `kviqi` for every system and publishes the files with their checksums to the public repo [`kviqi/runtime`](https://github.com/kviqi/runtime). Every kviqi server, including self-hosted ones, downloads from there. `KVIQI_RELEASES_URL` points a server somewhere else.
- **Linux builds are static (musl)**, so one file runs on any distribution.
- **An install token is a pairing that is already approved.** The Runtimes page creates an `ai_runtime_pairings` row, approved by you, whose device code is the token. `kviqi setup --token` redeems it through the same `pair/poll` call, and sends the machine's name with it. A token works once and lasts as long as a pairing code, 10 minutes.
- **The install script checks each download against its published sha256** before installing it, and installs to `~/.local/bin` without sudo.
- **On a server, the service keeps running after you log out.** On Linux, setup turns on lingering for your user (`loginctl enable-linger`), and says what to run if that needs sudo.
- **Coder is for MKF's own setup.** One VM runs Coder and Docker, each workspace is a container with `claude` and `kviqi`, and its startup script runs the install command. Bigger teams put Coder's control plane on its own VM. kviqi itself does not change.

## Slices

1. **Linux and macOS.**
   - The release workflow builds Linux (x86_64 and arm64, musl) and macOS (Apple silicon and Intel).
   - `install.sh`.
   - Install tokens and `setup --token`.
   - The background service on macOS (a launchd agent) and lingering on Linux.
   - The Connect this computer card.
   - The server-side build (`kviqi:build-runtime`) goes away.
2. **Windows.** Built in runtime 0.6.0, not yet tried on a real Windows computer.
   - A Windows build: x64 only, since Windows on Arm runs x64 programs. It is a `.zip`.
   - `install.ps1`:
     - It runs in Windows PowerShell 5.1.
     - It installs to `%LOCALAPPDATA%\kviqi\bin` and adds that folder to the user's PATH, with no admin.
     - Setup options go in `$env:KVIQI_SETUP_ARGS`, because `irm | iex` can't pass arguments.
   - Starting at login on Windows:
     - A value under the user's Run key runs `kviqi start --background`.
     - That starts kviqi again with no window, writing to `%LOCALAPPDATA%\kviqi\kviqi.log`.
     - It saves its id in `kviqi.pid`, so `stop` and the next setup can stop it.
     - Task Scheduler would need admin for a log-on trigger, so it isn't used.
   - Stopping a run's whole process tree on Windows:
     - Each run is put in a job object, which is killed when the run ends, like the process group on Unix.
     - The few Windows calls this needs are in `crates/kviqi-windows`, the only crate where `unsafe` is allowed. Its dependency, `windows-sys`, was approved on 2026-11-17.
   - A run starts suspended, joins its job, and only then runs, so nothing it starts can leave the job first.
   - Tools installed with npm, such as Gemini CLI, are `.cmd` files. kviqi finds them on the `PATH` the tool gets.
   - Claude Code installed with npm is refused. Its `.cmd` runs through `cmd.exe`, which can't carry the system prompt's new lines. Claude Code's own Windows installer gives a `claude.exe`.
   - The release build links the C runtime statically, so it runs without the VC++ redistributable.
3. **Coder.** A Coder template in the repo, with a short guide.

## Out of scope

- Signed installers, app stores and auto-update. To update, run the command again without the token. It sees kviqi is already paired and restarts it on the new version.
- The desktop app running agents itself. That is in the [desktop app plan](2026-11-10-desktop-app.md).
- Creating Coder workspaces from kviqi for each task. That belongs to shared and coding agents.
