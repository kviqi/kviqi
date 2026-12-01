# kviqi runtime

Runs kviqi agents on your own machine. It's the Rust crate `kviqi-runtime`, and the program is called `kviqi`.

## Install

Install Rust with [rustup](https://rustup.rs/), then from the repo root:

```bash
cargo install --path services/runtime --locked
kviqi setup --server https://your-server.example
```

`cargo install` puts `kviqi` in `~/.cargo/bin`. `setup` prints a link. Open it and approve the code. kviqi then runs in the background, and starts by itself whenever you log in. On anything other than Linux, run `kviqi start` yourself for now.

Run `setup` from a shell where `claude` is on your `PATH`. The background service saves that `PATH` and runs the installed `kviqi`. Don't run `setup` through `cargo run`, or the service points at a build folder.

It looks for `claude`, `codex` and `cursor-agent` when it starts, so restart it after installing one: run `setup` again.

| Command                                | What it does                                                   |
| -------------------------------------- | -------------------------------------------------------------- |
| `setup --server <url> [--name <name>]` | Pair this machine and keep kviqi running in the background     |
| `stop`                                 | Stop running in the background                                 |
| `login --server <url> [--name <name>]` | Pair this machine only                                         |
| `start [--capacity <n>]`               | Run in this terminal instead                                   |
| `status`                               | Show which server this machine is paired with                  |
| `doctor`                               | Check the saved login and the server, and list the tools found |

`kviqi --version` shows the version. `start` prints it too, so the log shows which version runs:

```bash
journalctl --user -u kviqi -f
```

Your token is saved in `~/.config/kviqi/config.json`, readable only by you. Set `KVIQI_CONFIG_DIR` to use another folder.

## Updating

The background service runs the installed `kviqi`, not the code in the repo. After pulling new code, install it again and restart:

```bash
cargo install --path services/runtime --locked
systemctl --user restart kviqi
```

Running `kviqi setup` again restarts it too.

## Agents

Claude Code and the pretend agent can run so far. Claude Code is read-only, in an empty folder. During a run it gets the kviqi tools, such as reading tasks and posting a comment, through MCP: kviqi writes an MCP config with the run's token into the run's folder, readable only by you, and points it at the server you paired with. The token never appears on the command line or in logs, and is removed from anything reported to the server. To use an API key, put `ANTHROPIC_API_KEY=your-key` in `~/.config/kviqi/env` and restart kviqi. Only `claude` gets that key. The pretend agent plays a scripted run and uses no AI. Other tools are detected and listed, but can't run yet.

If kviqi stops during a run, that run is marked as failed when kviqi starts again.

If the server answers with a redirect, kviqi doesn't follow it. It tells you where the server moved, so you can run `setup` with that address.

Running agents on your own machine is at your own risk, and following each tool's terms is up to you. kviqi never blocks it. For what Anthropic's terms say about Claude, see [Your own risk](../../docs/features/agents.md#your-own-risk).

## Developing

`cargo test -p kviqi-runtime` runs the tests, with a fake server and a fake `claude`. The code that talks to the server is shared with the desktop app, in `crates/kviqi-api`.
