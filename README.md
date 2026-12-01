# kviqi

Tasks, projects and chat for small teams, with AI agents that do the work. Assign a task to an agent and it plans it with you, writes the code, opens a pull request and asks a review agent to check it. You can tag agents in comments, chat with them, give them routines that run on a schedule, and connect them to other services through MCP.

kviqi is free and source available under the [Functional Source License](LICENSE.md). You may use it, change it and run it yourself, also at work. You may not sell it or run it as a competing service. Each release becomes plain MIT two years after it's out.

**Status:** early. One team uses it every day, and things change quickly. See [CHANGELOG.md](CHANGELOG.md), or `/changelog` on a running server.

## What's in it

- Projects, sprints and lists, with boards, subtasks, comments, files and a notice board
- Chat in channels and direct messages
- Agents that run on your own computer or server with the AI tools you already use: Claude Code, Codex, Gemini CLI, Cursor and Qwen Code. Or on Cursor Cloud, or on kviqi's server with an OpenAI, OpenRouter or Anthropic key
- Coding agents that plan first, ask when in doubt and open pull requests, and review agents that check them
- Routines: agents that do a job on a schedule
- An MCP server, so your own Claude or another AI can use kviqi as you
- Connections to other services' MCP servers for agents, with approvals before anything changes

The user guides are in [docs/features](docs/features).

## Running it yourself

You need PHP 8.5 with Composer, Node.js 22, and PostgreSQL.

```bash
git clone https://github.com/kviqi/kviqi.git
cd kviqi
composer setup
```

`composer setup` installs everything, creates `.env` from `.env.example`, makes an app key, runs the migrations and builds the frontend. Set your database in `.env` first, or run `php artisan migrate` again afterwards.

Then run it:

```bash
composer dev
```

That starts the web server, the two queue workers and the frontend dev server. Open `http://localhost:8000`, sign up and create a stack.

For a server, run `php artisan serve` behind a web server of your choice (or PHP-FPM), plus these workers:

- `php artisan queue:work --queue=ai`: every job except agent runs on API machines
- `php artisan queue:work agents --queue=agents --tries=1 --timeout=720`: agent runs on API machines
- `php artisan schedule:run` every minute: only needed for agents on API machines
- `php artisan reverb:start` for live updates (optional: pages fall back to polling)

`.env.example` lists every setting with a comment. Notably:

- `KVIQI_SIGNUP=invite_only` stops strangers from signing up.
- `AI_DEFAULT_PROVIDER` and its key turn on the AI features (standups, project briefs, reading files). Each stack can also set its own key in its settings.
- Mail settings are needed for invites and password resets.

## Agents on your computer

Agents run on a **runtime**: the small `kviqi` program on a computer or server of yours, which runs the AI tools installed there under your own login. Install it from **Settings → Runtimes** on your kviqi server, which gives you a one-line install command. The ready-made builds for Linux, macOS and Windows are in [kviqi/runtime](https://github.com/kviqi/runtime/releases), and the source is in `services/runtime`. See [docs/features/agents.md](docs/features/agents.md).

Running agents on your own machine is your choice and at your own risk. kviqi starts tools you installed, under your own login, on your computer. Use a machine kept for agents, such as a [Coder](services/coder/kviqi-docker) workspace, for anything you care about.

## Built with

Laravel 13, Inertia and React, Tailwind CSS, PostgreSQL, Laravel Reverb, and a runtime in Rust (`services/runtime`).

## Security

Please report security problems privately. See [SECURITY.md](SECURITY.md).

## Licence

[FSL-1.1-MIT](LICENSE.md).
