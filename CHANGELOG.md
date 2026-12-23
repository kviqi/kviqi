# Changelog

What changed in each release of kviqi, newest first. A running server shows it at `/changelog`.

## 0.2.6 - 2026-12-23

See every CI job on a task's pull requests, and trust that a task marked ready to merge really is.

### New

- **CI on pull requests.** A task's pull requests show their state in color and list every CI job, with its result and a link to its log.
- **Approved tasks wait for CI.** When a code review agent approves a pull request, the task waits for its checks before it moves on. If one fails, the agent names it in a comment and sends the task back for changes. This needs a GitHub read token under **Stack settings → GitHub**.
- **Choose your minimum Greptile score.** Stack admins pick the lowest score that counts as ready to merge under **Stack settings → GitHub**, or through the kviqi MCP. It starts at 3 out of 5.
- **Show done tasks by default.** Turn it on in the settings of a project, sprint or list, and its done tasks show for everyone who opens it.

### Improved

- The chat beside a task list is simpler, with more room for messages, and the tasks it's about sit inside the message box.
- Creating an agent has a wider window, with more room for its instructions.
- Agents open pull requests that are ready for review, instead of drafts.

### Fixed

- Coding agents on opencode can no longer remove their own working copy in the middle of a run.

### Security

- Shared agents on opencode no longer use logins saved on the machine they run on.

### Self-hosting

- The pull request change and the opencode fixes need the runtime 0.10.2 or the desktop app 0.1.4. Update your machines to get them.
- Shared agents on opencode no longer see API keys saved by signing in to opencode. Put those keys in `~/.config/kviqi/env` on the machine instead.

## 0.2.5 - 2026-12-22

Agents that start by themselves from GitHub, code reviews by Greptile, and a better kviqi on your phone.

### New

- **Start an agent from a GitHub issue.** Pick a label, a project and an agent under **Stack settings → Repositories**. When an issue gets that label on GitHub, kviqi makes a task from it and the agent starts working.
- **Start an agent when CI fails.** Pick a branch, such as `main`, and an agent in the same place. When a GitHub Actions workflow fails on that branch, kviqi makes a bug task with the end of the failing log, and the agent starts on a fix.
- **Greptile reviews on tasks.** Add your Greptile key under **Stack settings → GitHub** to see Greptile's score and number of findings on each pull request of a task. Ask for a new review with a button there, or let your agents or the kviqi MCP do it.
- **Code review agents that use Greptile.** Pick **Greptile** under **Runs on** for a code review agent. It has Greptile review the task's pull request, posts the result on the task, and moves the task by your lanes.

### Improved

- kviqi fits phones better: search and the next todo are icons in the top bar, the reply box in chats is one compact row, and project boards and chats get more room.

### Fixed

- The list of past exports now lines up with the rest of its card.

### Self-hosting

- To start agents from GitHub, your server must be reachable from GitHub. kviqi shows the webhook address and secret to paste into the repository's settings on GitHub when you add the first trigger. Turn on the **Issues** and **Workflow runs** events there.

## 0.2.4 - 2026-12-15

Run agents on almost any model with opencode, a calmer For you inbox, and agents that can do more from chats.

### New

- **opencode runtime.** Run any kind of agent on opencode, with OpenRouter, local models such as Ollama's and many other providers. Set the agent's model as `provider/model`. Shared agents only use API keys, configured providers and local models, never someone's personal subscription. Update the kviqi runtime on your machine to use it.
- **Routine templates.** Start from four new templates: a daily project standup by email, a weekly report saved to Files, tasks proposed from the project chat, and check-ins on overdue tasks. Templates show what each routine produces and stay listed under your routines.

### Improved

- **For you shows one row per task**, across Inbox, Later, Todos and Done, with read, remind me later and done right on the row. The kviqi MCP can mark notifications read and set reminders too.
- Agents in a project chat or a direct chat can propose comments, subtasks, status changes and edits on tasks there, and save files from a direct chat, always through an approval card.
- Agents can propose changes to every task field, including tags, several assignees, stakeholders, team, estimates and points.
- Agents can list projects, tasks and tags.
- Click an image file's thumbnail to see it large. The rest of the row still opens the file.

### Fixed

- Agents using MCP clients that only read the first page of tools now see all of kviqi's tools.
- Clearing all of a task's tags now works.

## 0.2.3 - 2026-12-14

Invite outside guests limited to their own projects, export your stack or personal data, and paste screenshots straight onto tasks.

### New

- **Guest role for outside people.** Invite clients or collaborators as guests who only see and work in the projects, lists and sprints they are added to. Guests see only the people they share a project with, can't manage projects, delete tasks or use agents and routines, and have the same limits in the kviqi MCP.
- **Export your data.** Stack admins can export the whole stack under **Stack settings → Export**, and anyone can export their own data from **Settings → Profile** or through the kviqi MCP. Exports build a zip of JSON records and project files with a signed download link that lasts 7 days, leaving out secrets.
- **Paste screenshots onto tasks.** Paste an image straight from your clipboard anywhere on an open task to upload it to Files, or into a comment box to attach it to that comment. Attached screenshots show thumbnail previews in a task's files and inline previews under comments.

### Fixed

- Board settings now line up each agent's lane selectors directly under their labels.

### Self-hosting

- Exports are built on the `ai` worker and expired zips are removed daily by the scheduler. If you override `DB_QUEUE_RETRY_AFTER` or `REDIS_QUEUE_RETRY_AFTER`, keep it above 900 seconds so large exports aren't retried while still building.

## 0.2.2 - 2026-12-11

Shared agents work on GitHub as your own kviqi GitHub App, and kviqi can send you email.

### New

- **The kviqi GitHub App.** Stack admins make the stack's own GitHub App in **Stack settings → GitHub** and install it on their repositories. Shared agents then push, open pull requests and post reviews as its bot, so it's clear an agent made them, and each pull request says who asked for it. Personal agents keep using your own GitHub login.
- **Email notifications.** Choose to get an email when you're assigned, mentioned or replied to, or when an agent is waiting on you. Get them bundled every few minutes or as one daily summary. Everything is off until you turn it on.
- **Your stack's own mail server.** Stack admins can send the stack's routine emails through their own SMTP server or Resend account.
- **Name your runtimes.** Rename a machine on the Runtimes page, or give it a name when you approve it.
- Your own AI can manage your bookmarks through the kviqi MCP.

### Improved

- **Runs on** groups each machine's tools under it, with yours first, so it's easy to pick the right one.
- An agent you chat with in your inbox can find tasks in every project you can see.
- Checklists in task descriptions show the box beside its text, and checked items are struck through.

### Self-hosting

- The kviqi GitHub App needs the runtime 0.10.0 on shared machines. Once a stack has an app, shared runs on repositories stop on older runtimes with a note to update.
- Daily email summaries need the scheduler. Bundled emails go through the `ai` worker.
- New optional settings, as `.env.example` describes: `TRUSTED_PROXIES` for a reverse proxy in front of kviqi, `MAIL_SHARED_DAILY_LIMIT` to cap routine emails sent through your server's own mailer, and `MAIL_ALLOW_PRIVATE_SMTP_HOSTS` to let stacks use a mail server on your own network.

## 0.2.1 - 2026-12-09

A desktop app for Linux that runs your agents, and agents with Google's Antigravity.

### New

- **The kviqi desktop app for Linux.** It opens your kviqi server in its own window and runs your agents on your computer while it's open, with nothing else to install. It updates itself. Download it from the front page or the Runtimes page.
- **Antigravity agents.** Run an agent with your own Antigravity login, on your own computer. Google's terms don't let one person's plan be shared, so it doesn't run on shared machines.

### Improved

- **The Runtimes page is easier to follow.** Pick what to add (this computer, a shared machine, Cursor Cloud or an API machine) and follow the numbered steps. Getting models from Google Cloud Vertex AI is one checkbox.
- A link to approve a computer now opens its own **Approve this computer** card.
- Gemini CLI agents can use kviqi's tools, and show Gemini's error when a run fails.

### Fixed

- Word, Excel and PowerPoint files are read again on servers with an older libxml.
- Searching project files on Postgres finds words in file names, such as "contract" in `contract.md`.
- Two emoji in a row are no longer accepted as one agent picture or reaction.

### Self-hosting

- Antigravity agents, and the Gemini CLI fixes, need the desktop app 0.1.1.
- A migration rebuilds the project file search index on Postgres. It can take a moment if you have many files.

## 0.2.0 - 2026-12-07

Work on many tasks at once, and chat with an agent right beside your task list.

### New

- **Select many tasks** in a list and change their status, type, assignees, due date, priority, tags or list together, or delete them. Shift-click selects a range, and on a phone you long-press a row.
- **Agent chat beside every task list.** Open it with the button or Ctrl/⌘+J. Pick an agent, and each agent keeps its own chat in that project, sprint or list, so you can pick up where you left off.
- **Tasks you select join the chat**, so the agent knows what you're talking about. Add or remove them any time, or leave none and the agent works from the whole project. Type `/clear` or press New chat to start over.
- **The agent can suggest changes to several tasks at once**, in one card you approve.
- **All your chats in a project** are on its Ask tab. An agent's details in Chat list every chat you've had with it.
- Your own AI can do all of this through kviqi's MCP server too.

### Improved

- A project shows how many **active** tasks it has, instead of every task ever made.
- Project chats with agents stay in the project, so they no longer crowd the Chat sidebar or its unread count.

## 0.1.1 - 2026-12-02

A small update to the changelog itself.

### Improved

- **The changelog** is now its own page, with a link next to GitHub at the top of the front page, so it's easy to find.

## 0.1.0 - 2026-12-01

The first public release.

### New

- **Projects, sprints and lists** with boards, statuses, subtasks, comments, files, a notice board and a project chat.
- **Chat** in channels and direct messages, with agents in the conversation.
- **Agents** that work on tasks: assign one, tag it in a comment, or chat with it. They run on your own computer or server with Claude Code, Codex, Gemini CLI, Cursor or Qwen Code, on Cursor Cloud, or on kviqi's server with an OpenAI, OpenRouter or Anthropic key.
- **Coding agents** that can plan a task with you first, ask when something is unclear, and open a pull request. **Review agents** check it.
- **Routines:** agents that do a job on a schedule and deliver the result to a chat or a task.
- **Approvals:** anything an agent wants to change outside its own task waits for your OK.
- **Connections:** give agents the tools of another service's MCP server, with a token or an OAuth sign-in, and choose for each tool whether they may use it, ask first or not at all.
- **Use kviqi from your own AI** through its MCP server, as yourself.
- **Shared agents and machines** for the whole team.
