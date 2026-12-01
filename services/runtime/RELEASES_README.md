# kviqi runtime

Ready-made builds of `kviqi`, the small program that runs [kviqi](https://github.com/kviqi/kviqi) agents on your own computer or server. It uses the AI tools you already have installed there, such as Claude Code, Codex or Gemini CLI, under your own login.

The source is in [kviqi/kviqi](https://github.com/kviqi/kviqi), under `services/runtime`. This repo only holds the builds: every [release](https://github.com/kviqi/runtime/releases) has one file per system, each with a `.sha256` checksum.

| File                                      | System               |
| ----------------------------------------- | -------------------- |
| `kviqi-x86_64-unknown-linux-musl.tar.gz`  | Linux, x86_64        |
| `kviqi-aarch64-unknown-linux-musl.tar.gz` | Linux, ARM64         |
| `kviqi-aarch64-apple-darwin.tar.gz`       | macOS, Apple silicon |
| `kviqi-x86_64-apple-darwin.tar.gz`        | macOS, Intel         |
| `kviqi-x86_64-pc-windows-msvc.zip`        | Windows, x64 and Arm |

## Install

The easy way is the command on your kviqi server: open **Settings → Runtimes**, choose your system under **Connect this computer**, and run the command it shows. It downloads the right file from here, checks its checksum, installs it, pairs it with your account and starts it in the background.

```bash
curl -fsSL https://your-server.example/kviqi/install | sh -s -- --token <token>
```

On Windows, in PowerShell:

```powershell
$env:KVIQI_TOKEN="<token>"; irm https://your-server.example/kviqi/install.ps1 | iex
```

### By hand

```bash
target=x86_64-unknown-linux-musl   # pick yours from the table
curl -fsSLO https://github.com/kviqi/runtime/releases/latest/download/kviqi-$target.tar.gz
curl -fsSLO https://github.com/kviqi/runtime/releases/latest/download/kviqi-$target.tar.gz.sha256
sha256sum -c kviqi-$target.tar.gz.sha256   # on macOS: shasum -a 256 -c
tar -xzf kviqi-$target.tar.gz && mkdir -p ~/.local/bin && mv kviqi ~/.local/bin/
kviqi setup --server https://your-server.example
```

`kviqi setup` shows a code to approve in kviqi, then keeps running in the background. `kviqi status` shows which server it's paired with, and `kviqi doctor` checks that everything works.

To update, run the install command again without the token part, or download the newest file the same way.

## At your own risk

kviqi starts tools you installed, under your own login, on your machine. Use a machine kept for agents, such as a [Coder](https://github.com/kviqi/kviqi/tree/main/services/coder/kviqi-docker) workspace, for anything you care about.

The builds are made by GitHub Actions from tags in the kviqi repo. Licence: [FSL-1.1-MIT](https://github.com/kviqi/kviqi/blob/main/LICENSE.md).
