---
name: runtime-install
description: >-
    Where to find the `kviqi` runtime and how to install, pair, update and check
    it on a computer or server, so kviqi agents can run there. Activate when
    someone asks how to install or connect kviqi on a machine, set up a runtime
    or a shared machine, download kviqi, update it, or why a runtime is offline.
    For releasing a new runtime version, see `runtime-release` instead.
---

# Installing the kviqi runtime

Agents run on a **runtime**: the `kviqi` program on someone's computer or server. It polls the kviqi server for work and runs the AI tools installed there (Claude Code, Codex, Gemini CLI, Cursor, Qwen Code) under that person's own login. Running agents on a machine is the owner's choice and at their own risk, so suggest a machine kept for agents for anything they care about.

## Where the builds are

- **Releases:** https://github.com/kviqi/runtime/releases. Each one has a file per system, with a `.sha256` beside it.
- **The newest file:** `https://github.com/kviqi/runtime/releases/latest/download/kviqi-<target>.tar.gz` (`.zip` on Windows).
- **A self-hosted server** can point elsewhere with `KVIQI_RELEASES_URL` (`config/services.php`).
- **The source** is `services/runtime` in this repo.

| Target                       | System               |
| ---------------------------- | -------------------- |
| `x86_64-unknown-linux-musl`  | Linux, x86_64        |
| `aarch64-unknown-linux-musl` | Linux, ARM64         |
| `aarch64-apple-darwin`       | macOS, Apple silicon |
| `x86_64-apple-darwin`        | macOS, Intel         |
| `x86_64-pc-windows-msvc`     | Windows, x64 and Arm |

## Install: the usual way

On the kviqi server, open **Settings → Runtimes**, choose **This computer** under **Add a runtime**, pick the system, and select **Make the install command**. Run what it shows:

```bash
curl -fsSL https://<server>/kviqi/install | sh -s -- --token <token>
```

```powershell
$env:KVIQI_TOKEN="<token>"; irm https://<server>/kviqi/install.ps1 | iex
```

It downloads the right file, checks the checksum, installs it, pairs it and starts it in the background:

- **Linux and macOS:** it installs to `~/.local/bin`. On Linux it also turns on lingering, so kviqi keeps running after logout.
- **Windows:** it installs to `%LOCALAPPDATA%\kviqi\bin` and starts at login.

The token works once, for 10 minutes. Never ask someone to paste it into a chat: they run the command themselves.

- **A machine the whole stack shares** (a server, a Coder workspace): a stack admin uses **Add a shared machine** on the same page instead. A Coder template is in `services/coder/kviqi-docker`.
- **Over SSH:** the same command works on a remote server.

## Install: by hand, or without a token

Download and check the file for the system (table above), put `kviqi` on the PATH, then pair it:

```bash
kviqi setup --server https://<server>
```

`setup` shows a code to approve in kviqi, then keeps kviqi running in the background. `kviqi login` only pairs. `kviqi start` runs it in the terminal instead.

## Check, update, stop

- `kviqi status`: which server and account it's paired with.
- `kviqi doctor`: checks that everything works, including which AI tools it found. Run this first when something is wrong.
- **Update:** run the install command again without the token part (`curl -fsSL https://<server>/kviqi/install | sh`). It replaces the program and restarts it, still paired.
- `kviqi stop`: stops the background service.

## When a runtime shows offline

1. Is kviqi running? Check `kviqi status`, and `kviqi start` to see errors in the terminal.
2. Can it reach the server? `kviqi doctor` says.
3. Was the machine revoked on the Runtimes page? Then pair it again with a new install command.
4. Is a tool missing, or not signed in? Install it and sign in on that machine as the same user that runs kviqi, then run `kviqi doctor` again.

The full guide for people is `docs/features/agents.md` ("Connect your computer").
