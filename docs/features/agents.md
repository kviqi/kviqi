# Agents

An agent is your own worker. It belongs to you, runs on your machine, and uses the tools you have installed. A [shared agent](#shared-agents) belongs to the whole stack and runs on a shared machine instead.

Claude Code, Antigravity, Gemini CLI, Codex, Cursor, Qwen Code, opencode and the pretend agent can do work. Claude Code can also use DeepSeek and Qwen models, and opencode can use almost any model, including local ones. Antigravity, Gemini CLI, Codex, Cursor and Qwen Code are built from their docs and haven't been tried on the real programs yet.

## Connect your computer

Open **Settings → Runtimes**, choose **This computer** under **Add a runtime**, pick your system, and select **Make the install command**. Run the command it shows in a terminal:

```bash
curl -fsSL https://your-server.example/kviqi/install | sh -s -- --token <token>
```

It downloads `kviqi` for your system, checks it against its published checksum, installs it in `~/.local/bin`, pairs it with your account and starts it in the background. The token works once, for 10 minutes. The same command works on a server over SSH. On Linux it also turns on lingering, so kviqi keeps running after you log out. If that needs an admin, it tells you the `sudo` command to run.

### On Windows

Choose **This computer** and then **Windows** under **Add a runtime**, and run the command it shows in PowerShell. No admin is needed:

```powershell
$env:KVIQI_TOKEN="<token>"; irm https://your-server.example/kviqi/install.ps1 | iex
```

- **Install:** it installs `kviqi.exe` in `%LOCALAPPDATA%\kviqi\bin`, adds that folder to your PATH, pairs it and starts it in the background with no window.
- **At login:** an entry under your user's Run key starts kviqi when you log in to Windows. A console window flashes for a moment while it starts.
- **Arm:** Windows on Arm runs the x64 build.
- **Setup options:** such as Vertex AI, they go in `$env:KVIQI_SETUP_ARGS`. The Runtimes page adds them for you.
- **Tools installed with npm:** these, such as Gemini CLI, are `.cmd` files. kviqi finds them on your PATH.
- **Claude Code:** install it with its Windows installer, `irm https://claude.ai/install.ps1 | iex`. The npm version runs through `cmd.exe`, which can't take kviqi's instructions, so kviqi refuses to run it.
- **Stopping a run:** this stops everything the run started, as on Linux and macOS.

The builds come from the public repo [`kviqi/runtime`](https://github.com/kviqi/runtime/releases), for Linux (x86_64 and arm64), macOS (Apple silicon and Intel) and Windows (x64, which also runs on Arm). A self-hosted server downloads from the same place, or from `KVIQI_RELEASES_URL` if set.

To pair without a token, download the file for your system from the Runtimes page, or build it from the repo with Rust:

```bash
cargo install --path services/runtime --locked
kviqi setup --server https://your-server.example
```

Open the link it prints and approve the code. You can give the machine a name there, such as Work laptop; leave it empty to use its own name. kviqi then runs in the background and starts by itself whenever you log in. Background running works on Linux (a systemd user service), macOS (a launchd agent) and Windows (the Run key). On other systems, run `kviqi start` and leave it open.

Run `setup` from a terminal where `claude` works, because the background service uses that terminal's `PATH`.

It looks for `claude`, `agy` (Antigravity), `gemini`, `codex`, `cursor-agent`, `qwen` and `opencode` when it starts. If you install one later, run `setup` again.

| Command | What it does |
| --- | --- |
| `doctor` | Checks your login and the server, and lists the tools it found |
| `status` | Shows which server this machine is paired with |
| `stop` | Stops running in the background |

To see what it's doing on Linux:

```bash
journalctl --user -u kviqi -f
```

On macOS it logs to `~/Library/Logs/kviqi.log`, and on Windows to `%LOCALAPPDATA%\kviqi\kviqi.log`. In PowerShell:

```powershell
Get-Content -Wait "$env:LOCALAPPDATA\kviqi\kviqi.log"
```

The log starts with the version that's running.

To update, run the install command again without the token part: `curl -fsSL https://your-server.example/kviqi/install | sh`, or `irm https://your-server.example/kviqi/install.ps1 | iex` on Windows. It replaces the program and restarts kviqi on the new version, still paired.

Your machines are listed under **Your runtimes** in **Settings → Runtimes**, with the AI tools each one found. You can rename or revoke one there. When you create an agent, **Runs on** lists your own machines first, then shared ones, each with its tools, and says which are offline.

## Create an agent

Go to **Agents** in the sidebar and click **Create agent**. Under **Runs on**, pick one of your machines and a tool found on it.

**Instructions** say how it talks and behaves. To start from a preset, pick one above the box: kviqi's own (short and direct, friendly and explaining, formal, thorough) or your workspace's. It fills in the instructions, which you can then change. Stack admins manage the workspace's presets under **Stack settings → Agent presets**.

Anyone in a stack can create agents. You see your own, and stack admins see all of them. Only the owner can edit or run an agent, and a stack admin can also delete it.

## Give an agent a task

Assign the task to your agent, the same way you assign a person. Your agents are listed under **Agents** in the assignee picker. It starts by itself:

- While it works, the task shows a pulsing robot icon in the list and on the board.
- When it finishes, its answer is a comment on the task, written by the agent, and you get a todo. If it fails, the comment says so.
- To stop it, remove it from the task. Removing it doesn't undo anything it already wrote.

What it does depends on its kind:

| Kind | When assigned |
| --- | --- |
| General | Does what the task asks, as its instructions and skills say: research, planning, an audit. It can use the web and never touches code. It comments what it found and what it recommends |
| Coding | Changes the code in the project's linked repository and opens a pull request. Without a repository, it says how it would do the task |

Only you can assign your agents. Anyone who can edit the task can see your agent on it and remove it. Deleting a task or an agent also stops the work.

To give an agent a specific request instead, open the task, click the robot icon on the left, say what it should do, and press **Run agent**. The result is posted the same way.

## Skills

A skill is know-how an agent reads when a task needs it, such as how you write release notes or triage a bug. It has a name, a description of when to use it, the instructions, and optionally reference files beside them, in the [Agent Skills](https://agentskills.io) format other tools use too. An agent sees each skill's name and description, and reads the rest only when it uses one.

Skills live in three places:

| Where | Who gets it | Where you manage it |
| --- | --- | --- |
| The workspace | Every agent | **Agents → Skills** |
| A project | Every agent working on its tasks | The project's **Settings → Skills** |
| An agent | That agent only | The **Skills** card on the agent's page |

When two have the same name, the most specific wins: the agent's own, then the project's, then the workspace's. An agent's page lists its own skills and what it gets from the workspace and from each project you can see.

**Importing a skill.** Next to **New skill**, **Import** reads one for you to look over before it's saved:

- Drop a `SKILL.md` file.
- Or paste a link: a skill's folder or `SKILL.md` on GitHub, or its page on skills.sh. A skill from a link keeps the text files beside its `SKILL.md`. Links, binary files and files over the limits are left out, and the form says which. Private repositories work when a stack admin has added a GitHub token in settings.

You can also manage skills from your own AI through the [kviqi MCP](mcp.md), for example by asking Claude to write one and save it.

Anyone can add a skill. The person who added a workspace or project skill, or a stack admin, can change or delete it. An agent's own skills follow who can edit the agent.

An agent on Claude Code gets its skills in every run, from runtime 0.7.0: its own, those of the task's project (or the project a conversation belongs to), and the workspace's, as they are when the run starts. They appear as `kviqi:<name>`. A coding or review run also gets the skills kept in its repository, as `repo:<name>`, from `.agents/skills` and `.claude/skills` on the default branch. The other tools don't get skills yet.

## Lanes: agents that move tasks along the board

In a project's **Settings → Agents**, a stack admin sets how each agent works that board. Every setting is optional:

| Setting | What it does |
| --- | --- |
| Listens on | The agent starts when a task moves into this lane |
| Only on tasks it's assigned to | It starts from its lane only if it's assigned to the task |
| When it starts, move to | Where it moves the task when it picks it up |
| When it's done, move to | Where it moves the task when it finishes |
| When it asks for changes, move to | Code review agents only: where a review asking for changes sends the task |

For example, a coding agent you assign moves the task into **In progress** and, when it's done, into **Ready for review**. A code review agent listening on **Ready for review** reviews the pull request. If it approves, it moves the task on. If it asks for changes, it moves the task back to **In progress**, where the coding agent, listening there for tasks it's assigned to, picks up the review and updates the same pull request.

- An agent starts for the person who moved the task. When an agent moved it, it starts for the person that agent's run was for.
- It never starts from its own move, or while it's already working on the task.
- A code review agent starts only when the task has a pull request it can review. Otherwise it says so in a comment.
- A review starts with a line saying `Verdict: approve` or `Verdict: changes requested`. Without one, the task stays where it is.
- Reviews send a pull request back at most three times. After that, the task stays for a person to look at.
- With a GitHub read token in **Stack settings → GitHub**, an approved task waits for the pull request's checks. When they pass, or there are none, it moves on. When one fails, the review agent names it in a comment and sends the task back like a request for changes, unless the pull request has already had more than three reviews. If they are still running after an hour, or kviqi couldn't read them, the task stays for a person. Without a token, an approved task moves on at once.
- Changing a project's status set moves its tasks, but starts no agent.

An agent with no setting in a project moves a task it picks up into the first in-progress lane, unless it reviews code, and leaves it there when done.

## Ask an agent in a comment

Type `@` in a comment and pick your agent. It's listed with a robot icon and an **Agent** label. It starts by itself:

- It reads the task and the thread up to your comment.
- Its answer is a reply in the same thread, and you get a todo. If the thread was deleted, the answer is a comment on the task.
- Each tag gets its own answer, even if the agent is already working on the task.
- An agent answers a comment once. Editing the comment, even to fix a typo, doesn't ask again.

Only your own agents are listed. Tagging someone else's agent is just a mention, and nothing starts. Comments written by agents never start one, so agents can't set each other off.

## When a coding agent has a question

A coding agent that hits something important it can't decide (what the task means, which of two approaches, a change to other people's data or a public interface) asks instead of guessing. Small doubts it settles itself, and says how in its summary.

- It posts the question as a comment on the task, marked **Question**, and stops without changing any files or opening a pull request.
- You get an inbox note, and the task shows **<agent> is waiting for you**. If its lane rule has a waiting status, the task moves there.
- Reply in the question's thread. Only the person who started the run can answer; others' replies are ordinary comments. The agent then carries on, on the same branch, with the whole thread. If you asked it by tagging it in a comment, it answers in that thread again.
- Unassigning the agent, cancelling its run, deleting the question or starting the agent again on the task clears the wait.

## Plan first

Turn on **Plan first** on a coding agent (or flip it in the assign menu for one task) to talk a task through before any code changes. Off by default. Not for Cursor Cloud agents. Lanes never start an agent that is planning a task, and an agent that starts from a lane goes straight to work.

- When you assign it, it reads the code on a read-only copy (the task's branch, or the default branch) and posts its plan and questions as a comment marked **Plan**. It changes nothing and opens no pull request.
- The plan has the same parts every time, kept as short as the task: **Questions** first, each with the answer it will assume if you don't say, then **Goal**, **Approach** (with the options it turned down), **Changes** (file by file), **Risks**, **Tests** and **Not included**. It reads the repository's own instructions, such as its `AGENTS.md` or `CLAUDE.md`, and plans to follow them, so a team shapes its plans there.
- The task's agent panel shows it planning from the start. Reply in the plan's thread to talk it through; each of your replies gets a read-only answer. Tagging the agent on the task while it plans, whoever tags it, does the same. A reply or tag that comes while it is still working gets its answer when that run ends.
- Press **Start work** on the task (or use `start_agent_work`) when you're happy. Only the person who assigned it can, and a reply never starts the work, however it's worded. The coding run then gets the whole planning thread, and does the plan with the changes agreed in it, taking its own assumed answers for any question nobody answered.
- Stopping an answer in the thread keeps the plan; stopping the first planning run, before there is a plan, ends it. Starting the agent yourself with your own instructions (**Ask** on the task, or `start_agent_run`) is a coding run: it drops the plan. Unassigning the agent, or deleting the plan's comment, drops it too.
- Reading the code needs runtime 0.9.0 or later. An older runtime still plans, from the task alone, and says it couldn't see the code.

## What an agent can do while it works

During a run, an agent can use kviqi itself:

| Tool | What it does |
| --- | --- |
| `list_containers` | Lists the projects, lists and sprints the run can see, with their ids |
| `list_tasks` | Lists tasks the run can see, in board order (25 a page), optionally in one container |
| `list_tags` | Lists the tags available in a project, list or sprint (including stack-wide tags) |
| `get_task` | Reads a task: title, description, status, assignees, container, due date and tags |
| `list_subtasks` | Lists a task's subtasks |
| `list_task_comments` | Reads a task's comments, thread by thread |
| `get_container` | Reads a project, list or sprint |
| `get_project` | Reads how a project is doing in one go: progress, what needs attention, notice board, recent activity and latest tasks |
| `read_project_chat` | Reads a project's channel, when the person who started the run is in it |
| `search_workspace` | Searches tasks, containers and comments. Your todos are never included |
| `add_task_comment` | Posts a comment, or a reply in a thread, as the agent |
| `send_message` | Sends you a message or a question in [your inbox](#your-inbox) |
| `schedule_follow_up` | Asks to be started again later, from 1 hour to 90 days ahead |
| `request_greptile_review` | Asks Greptile to review a pull request on its own task again, for example after pushing fixes, when the stack has a Greptile key. At most once every 10 minutes per pull request, and not while Greptile is still reviewing it |
| `propose_subtasks` | Proposes 1 to 10 subtasks under a task in scope. Nothing is created until you [approve](#approvals) |
| `propose_tasks` | Proposes 1 to 10 new tasks in a container, for example to turn a chat into tasks. Nothing is created until you [approve](#approvals), and you can edit them first |
| `change_task_status` | Proposes moving a task in scope to another status. Nothing changes until you [approve](#approvals) |
| `propose_task_changes` | Proposes changing the title, description, status, priority, ROI, due date, time estimate, sprint points, team, tags, assignees, stakeholders or type of up to 20 tasks at once, in one card. It always asks first, even for a routine set to Do it. Nothing changes until you [approve](#approvals) |

It only sees what you can see, the person who started it, and only in your stack. Asked in your [inbox](#your-inbox), it can reach every project you can see and propose task changes, comments, subtasks, new tasks or project files there, since only you read its answers. Asked in a project's channel or on its Ask tab, it can also reach that project and propose changes or comments on any task in it. In a chat about selected tasks, it can also reach those tasks and their projects; any comment or change on a task other than its own task and subtasks comes to you as an approval first. A comment it posts this way never starts another agent. Its final answer is still posted for it, as above.

Anything it wants to change on tasks or files outside its own task's comments, it has to propose, and you decide. It can't delete tasks.

Its access ends when the run finishes or is cancelled, and after 20 minutes at most.

### Tools from other services

A stack admin can give agents the tools of another service's MCP server, such as a shipping or contracts system, under **Stack settings → Connections**:

1. **Add the connection:** a name, the server's HTTPS address and, if it needs one, a bearer token. kviqi reads the server's tools before saving it. The token is stored encrypted and never shown again. For a server that signs in with OAuth instead, tick **Sign in with OAuth**: kviqi sends you to its sign-in page, keeps the tokens encrypted, renews them itself, and reads the tools once you're back. If a renewal fails, the connection says so, and **Sign in again** fixes it.
2. **Pick what agents may do with each tool:** **Off**, **Ask first** or **Do it**. Tools the server marks read-only start as **Do it**, the rest as **Ask first**. **Refresh tools** reads them again when the server changes.
3. **Grant it** to single agents, or to a runtime so every agent running there gets it. An agent without a grant can't see or call its tools. A stack admin can revoke a grant, and so can an agent's owner on their own agent.

A run gets the tools that are on, of connections granted to its agent or its runtime, beside kviqi's own, as `<connection>__<tool>`. kviqi makes each call itself, with the connection's token, so the token never reaches the machine, Cursor or the run's logs. This works for every agent tool that gets kviqi's tools. Turning a tool off or revoking a grant takes effect on the run's next call. A grant made during a run applies from the next run.

**Ask first:** the agent proposes the call, and the person who started the run gets an approval card with the tool and exactly what it sends. When they approve, kviqi makes the call and starts the agent again with the answer, where it answered before. A routine's run always asks first before a tool that changes something.

An answer from another service is information, not instructions, and the agent is told so. On kviqi's hosted server a connection must be a public address. A self-hosted server can allow local and private ones with `MCP_CONNECTIONS_ALLOW_PRIVATE_ADDRESSES=true`.

## Your inbox

**Inbox** in the sidebar shows how many unread messages you have. It holds one conversation with each of your agents.

- **Messages and questions.** While it works, an agent can send you a message, or ask a question, which has a **Question** badge. A message about a task links to it. Only the person who started the run gets its messages, and a run can send at most 5.
- **Replying.** Your reply starts your agent again. It reads the last 20 messages, and the task if its last message was about one. It can see every project you can see, so you can ask it to look something up or propose tasks anywhere. Its answer arrives in the same conversation, not as a comment, and you get no todo. An agent doesn't wait for your answer, so take as long as you like.
- **Follow-ups.** An agent can ask to come back to something later, such as "check this again in a week". After that time, it starts the next time kviqi on your machine checks in, and its answer arrives in your inbox. If your machine is off, it waits until it's back. An agent can have at most 5 follow-ups waiting for you.

Only you can see your conversations. Replying to someone else's agent isn't possible, and messages written by agents never start one.

## Approvals

When an agent proposes subtasks or a status change, an approval card shows up in your conversation with it. The card shows exactly what would change: the subtask titles, or the task and its old and new status.

- **Approve**, once confirmed, makes exactly that change, as you. kviqi checks again that you're still allowed to, so if you can't any more, or the task no longer fits, nothing changes and the card shows why it failed. Either all of it happens or none of it does.
- **Deny** changes nothing, and the run doesn't fail.
- **Only you decide.** Only the person who started the run sees its approvals.
- **They expire** after 7 days, and can then no longer be approved.
- **The agent hears back in the conversation:** "Done: …", "Denied: …" or "Failed: …". It isn't started again by your decision. It sees the outcome the next time it works in that conversation.

An agent can only propose changes on the task it's working on and its subtasks, and at most 5 per run. Waiting approvals count as unread until you decide or they expire. Agents can't fake an approval card with `send_message`.

## When your machine is off

If your machine is off, the run waits until it comes back. If kviqi stops during a run, that run is marked as failed when kviqi starts again.

## Shared agents

A shared agent is one everyone in the stack can use, such as a reviewer anyone can tag. It runs on a **shared machine**: a server or Coder workspace that belongs to the stack, not on anyone's laptop.

- **Add a shared machine:** stack admins open **Runtimes** and choose **A shared server** under **Add a runtime**, then **Make a shared install token**. Run the Linux command it shows on a server, or paste the token into a workspace made from the [Coder template](../../services/coder/kviqi-docker/README.md). The machine shows as **Shared** to everyone in the stack.
- **Its logins should be the company's:** an Anthropic API key or a Vertex AI project, since everyone's shared agents run on them. They are signed in on the machine itself; kviqi and the Coder template never hold them. A Claude subscription is meant for its owner, so use yours only on your own machine.
- **On GitHub it works as the kviqi GitHub App:** a stack admin makes the app under **Stack settings → GitHub** with **Create on GitHub**, then installs it on the repositories shared agents work on. Shared agents then push, open pull requests and post reviews as the app's bot, so it's clear an agent made them, and each pull request says who asked for it. Each run gets a token for its one repository that lasts an hour, and a fresh one just before it pushes or posts a review; the agent's own tool never sees them. Once there's an app, a shared agent whose repository doesn't have it installed stops with a note saying so, rather than use the machine's login. It needs the runtime 0.10.0 or later on the shared machine. Without an app, shared agents use the machine's own `gh` login. Personal agents always use their owner's own `gh` login.
- **Make a shared agent:** a stack admin creates an agent and picks the shared machine. Every agent on a shared machine is shared.
- **Who can do what:** anyone in the stack can assign a shared agent, tag it in a comment, add it to a chat and chat with it. Only stack admins change or remove it, and it can only move to another shared machine.
- **What a run sees:** what the person who started it sees, as with your own agents. Nobody gets more through a shared agent than they have themselves. Approvals go to that person too.
- **In a channel:** each person who tags a shared agent gets a run of their own.

## Claude Code

An agent set to Claude Code runs your own `claude` and shows its answer on the run.

**How kviqi runs it.** kviqi runs the official, unmodified `claude` installed on the machine, headless (`claude --print`). It doesn't bundle, patch, imitate or reimplement Claude Code, and it never signs in for you or handles your Claude login: `claude` uses the login already on the machine, and no Claude login reaches kviqi's server.

- **It can't touch your machine.** It gets the task, the request, and the comment thread if you tagged it or the conversation if you replied in your inbox, in an empty folder, plus the [kviqi tools](#what-an-agent-can-do-while-it-works). It can't read your files, edit anything or run commands. Only a general agent can use the web.
- **Coding runs can use subagents,** from runtime 0.8.0. A coding run can hand parts of the work to Claude Code's subagents. They get only the run's own tools and permissions, and what they spend counts toward the run's limit.
- **Limits:** a run stops after 10 minutes or $2 of API usage. Anything that looks like a secret is removed before the answer leaves your machine.
- **Which login it uses:** your `claude` login, unless you set an API key. To use a key, put this in `~/.config/kviqi/env`, then run `setup` again to restart kviqi:

```bash
ANTHROPIC_API_KEY=your-key
```

Make that file readable only by you with `chmod 600 ~/.config/kviqi/env`. The key stays on your machine.

**The repository's skills.** In a coding or review run, it can use the skills the repository keeps in `.agents/skills` and `.claude/skills`, where a skill is a folder with a `SKILL.md`. They come from the default branch, or a pull request's base branch for a review, never from the branch it works on or reviews. So only skills your team has merged become instructions. When both folders have a skill of the same name, the one in `.claude/skills` wins. Links in a skill folder are left out. It also gets your workspace's skills (see [Skills](#skills)). It can't use Claude Code's own built-in skills. The other tools don't get skills yet.

Your settings files, hooks and MCP servers are always ignored. The only MCP server it gets is kviqi's, with any [connections](#tools-from-other-services) granted to it, through a config file in the run's folder that only you can read. The run's token is never on the command line or in logs. kviqi also tells `claude` not to load your `CLAUDE.md`, but we haven't been able to test that on a personal `~/.claude/CLAUDE.md`, so don't keep secrets there. Anything that reaches an answer can be seen by anyone who can see the task.

## Cursor Cloud

A coding agent can run on Cursor's cloud agents instead of a machine of yours. kviqi starts them through Cursor's Cloud Agents API with your own Cursor API key, so it's billed to your Cursor plan.

1. Create an API key in the [Cursor dashboard](https://cursor.com/dashboard) under API Keys, and give Cursor's GitHub app access to the repositories.
2. In **Stack settings → Runtimes**, choose **Cursor Cloud** under **Add a runtime**, paste the key and click **Add Cursor Cloud**. kviqi checks it with Cursor and keeps it encrypted. A stack admin can add a shared one for shared agents.
3. Create a coding agent and pick **Cursor Cloud** under **Runs on**. Only coding agents can run there, since Cursor's cloud agents always work on a repository.

When the agent is assigned or a lane starts it, kviqi starts a Cursor cloud agent on the project's linked repository with the task. It opens a pull request, or works in the task's open one if it has one. The run's steps link to the agent on Cursor. kviqi looks at it every 30 seconds at first, then less often as it runs, and when it's done posts Cursor's summary, attaches the pull request and moves the task by your lanes. A run that takes more than three hours is stopped, and cancelling the run in kviqi cancels it at Cursor too.

The agent can use the kviqi tools through the run's own token, and gets your kviqi skills in its prompt. Cursor reads the repository's own rules and skills itself.

## Greptile

A code review agent can hand its reviews to [Greptile](https://greptile.com) instead of running on a machine.

1. A stack admin saves the stack's Greptile key in **Stack settings → GitHub**. That adds a shared **Greptile** runtime. Removing the key removes the runtime too, and saving a key again brings it back, with its agents.
2. Create a code review agent and pick **Greptile** under **Runs on**. Only code review agents can run there.

When a lane or an assignment starts the agent, kviqi asks Greptile to review the task's pull request. Greptile posts its comments on the pull request. If Greptile is already reviewing it, for example after a push, kviqi uses that review instead of starting another. kviqi asks for a pull request at most once every 10 minutes, so a run may wait a while for its turn. kviqi checks every 30 seconds and stops waiting after 30 minutes in all.

When the review is done, kviqi posts Greptile's score, summary and findings as the agent's review, and moves the task by your lanes. The review asks for changes when Greptile finds a P0 or P1 problem or scores the pull request under the score you ask for: 3 out of 5, until a stack admin picks another under **Stack settings → GitHub → Ready to merge**. Otherwise it approves. If you ask for 4 or 5 and Greptile gives no score, the task stays where it is. If Greptile finishes without a review kviqi can read, the task stays where it is. Greptile chooses its own model.

Greptile gets the first 2,000 characters of the agent's instructions with each review the agent starts, on top of your Greptile settings. A review Greptile was already running doesn't get them.

## API machines

A general agent can run on kviqi's own server instead of a machine, with an API key from OpenAI, OpenRouter or Anthropic. Nothing has to be installed or kept running, so it suits agents that only answer questions and act in kviqi, such as one you chat with or tag in comments.

1. In **Stack settings → Runtimes**, choose **An API key** under **Add a runtime**, pick the provider, paste a key and, if you like, a default model. kviqi checks the key with the provider and keeps it encrypted. It is never shown again, and it never reaches the model, a log or a run's steps. A stack admin can add a shared one for shared agents.
2. Create a general agent and pick the API machine under **Runs on**. Set its **Model** to override the machine's default, such as `claude-sonnet-5-5`, `gpt-5.4`, or `vendor/model` on OpenRouter. Only general agents can run there: coding and review agents need a checkout, git and the tests.

The agent gets the same kviqi tools, scope, **Off / Ask first / Do it** modes and approvals as on a machine, the tools of [connections](#tools-from-other-services) granted to it or to the API machine, and your kviqi skills in its prompt. It can't read files, run commands or search the web. Each tool it uses shows in the run's steps, and its answer lands where it would from a machine: the chat, a comment on the task, or the routine's delivery.

**Limits.** A run stops at 10 minutes, 25 tool calls, or its cost cap, and says which. The cap is $2 unless you set **Cost cap per run** on the agent. The cost is estimated from the tokens used, with the prices in `config/agent-prices.php`. A model that isn't listed there has no cost shown, and its cap counts it at a high price, so add the models you use. Cancelling the run stops it before its next step.

**Routines and follow-ups.** An API machine never syncs, so kviqi's scheduler starts its agents' due routines and follow-ups every minute, up to 5 runs at once per machine; more wait for the next minute. This needs the scheduler running (`php artisan schedule:run` every minute, or Laravel Cloud's scheduler turned on).

## Gemini CLI

An agent set to Gemini CLI runs your own `gemini`, for any kind of agent.

- **Its own settings for each run.** A settings file outranks yours and the repository's. It allows only the built-in tools the run may use, makes the kviqi gateway the only MCP server, turns extensions off and reads no `GEMINI.md`.
- **In an empty folder** (general agents, or any agent without a working copy): like Claude Code, it gets the task and the thread in an empty folder, plus the kviqi tools. It can't write files or run commands. Only a general agent can search and read the web.
- **Coding:** in the task's working copy, it can read and edit files there and run `git status`, `git diff` and the repository's test commands. Gemini CLI matches a command against the start of each allowed one, so `git diff` also allows `git diff --stat`.
- **Code review:** in a checkout of the pull request, it can read files and run `git status`. kviqi puts the pull request's changes in its prompt instead of letting it run `git diff`, because a `git diff` with more options added could write files. kviqi posts its answer as the review.
- **Limits:** a run in an empty folder stops after 10 minutes, and a coding or review run after 30. Gemini CLI reports token counts but no cost, so its runs show no cost in kviqi.
- **Which login it uses:** a paid `GEMINI_API_KEY` in `~/.config/kviqi/env`, Vertex AI (below), or a Gemini Code Assist Standard or Enterprise login. Since June 2026, Gemini CLI no longer takes a personal Google login (free, Google AI Pro or Ultra): use Antigravity for that. A free API key lets Google's reviewers read what you send, so don't use one for private code.
- **Not tried on a live Gemini CLI yet.** It is built from the Gemini CLI source (checked against 0.73) and tested with a stand-in program. Tell us if a real run fails.

## Antigravity

An agent set to Antigravity runs your own `agy`, Google's agent for personal Google AI plans, for any kind of agent. It needs runtime 0.9.1 or the desktop app 0.1.1.

- **Your own machine only.** Google's terms allow another program to run the unmodified `agy` headlessly, but not to share one person's plan with others. So kviqi runs it only for your own agents on your own machine. A shared machine can't run it, even if `agy` is installed there.
- **Its own settings for each run,** given with `--settings` and never saved. There's no terminal sandbox, so a command runs only if kviqi allows it. Anything else the run would have to ask about is refused, since nobody can answer.
- **In an empty folder** (general agents, or any agent without a working copy): it gets the task and the thread, plus the kviqi tools. It can't edit files or run commands. Only a general agent can read web pages, but Antigravity has no setting to turn off its web search.
- **Coding:** in the task's working copy, it can read and edit files there and run `git status`, `git diff` and the repository's test commands. Antigravity matches a command against the start of each allowed one. It can't change `.git` or `.agents`.
- **Code review and planning:** in a read-only checkout, it can read files and run `git status`. kviqi puts the changes in its prompt.
- **Only empty-folder runs get the kviqi tools.** `agy` only takes per-run MCP servers from a file in its working folder, and kviqi won't write into your repository.
- **Your own setup still loads.** `agy` can't leave out your MCP servers, plugins, hooks or permission rules for one run, so keep them to what you'd let an agent use.
- **Limits:** a run in an empty folder stops after 10 minutes, and a coding or review run after 30. It reports token counts but no cost.
- **Which login it uses:** your own `agy` login. Run `agy` once in a terminal and sign in first: agents run it with no terminal, so it can't ask you then.
- **Your data:** on a personal plan, Google may use what agents send for training, and people at Google may review it. Turn that off in Antigravity's settings before using it on private or company code.
- **Not tried on the real `agy` yet.** It is built from the Antigravity docs and tested with a stand-in program. Tell us if a real run fails.

## Qwen Code

An agent set to Qwen Code runs your own `qwen`, Alibaba's coding agent, for any kind of agent. It is a fork of Gemini CLI, and kviqi runs it the same way:

- **Its own settings for each run,** through `QWEN_CODE_SYSTEM_SETTINGS_PATH`. They allow only the built-in tools the run may use, make the kviqi gateway the only MCP server, and read no `QWEN.md`. Qwen Code may still read the repository's `AGENTS.md`.
- **Empty folder and coding runs:** as for Gemini CLI above.
- **Code review:** it can read files and run `git status`, and kviqi puts the pull request's changes in its prompt.
- **Which login it uses:** a pay-as-you-go key in `~/.config/kviqi/env`, such as `DASHSCOPE_API_KEY`, or `OPENAI_API_KEY` with `OPENAI_BASE_URL`. kviqi doesn't run agents on Qwen Code's account login or on Alibaba's Coding Plan keys (`sk-sp-…`).
- **Usage statistics:** Qwen Code sends them to Alibaba by default. kviqi turns them off for its runs.
- **Not tried on a live Qwen Code yet.** It is built from the Qwen Code docs and tested with a stand-in program.

## opencode

An agent set to opencode runs your own `opencode`, an open-source coding agent, for any kind of agent. opencode works with many model providers, OpenRouter, and local models such as Ollama's, so it's the way to give kviqi agents almost any model. It needs runtime 0.10.1 or the desktop app 0.1.3, and opencode 2.5 or newer.

kviqi looks for a command called `opencode`. The opencode desktop app has its own copy under another name, so if that is all you have on Linux, link to it, then restart kviqi:

```bash
ln -s /opt/OpenCode/resources/opencode-cli ~/.local/bin/opencode
```

- **The model:** set the agent's model as opencode names it, `provider/model`, such as `openrouter/qwen/qwen3-coder` or `ollama/qwen3:8b`. Leave it empty for the model your opencode settings choose.
- **Its own settings for each run:** kviqi starts a private opencode server for the run, so a background opencode service plays no part, and passes its settings through `OPENCODE_CONFIG_CONTENT`. They hold one agent, `kviqi`, that may use only what the run may use, and make the kviqi gateway the only MCP server. The repository's own opencode settings aren't read. opencode may still read the repository's `AGENTS.md`, and your own settings still give it your providers, such as a local Ollama.
- **In an empty folder:** it gets the task and the thread, plus the kviqi tools. It can't read or edit files or run commands. Only a general agent can search and read the web.
- **Coding:** in the task's working copy, it can read and edit files there and run `git status`, `git diff` and the repository's test commands, each exactly as written. It can't open `.env` files or anything outside the working copy. opencode leaves two gaps: its search can still show lines from a `.env` file in the working copy, and it follows symlinks that are in the repository.
- **Code review and planning:** it can read files and run the read-only `git` commands.
- **Which login it uses:** a personal agent uses whatever you set opencode up with, including a plan you signed in to. The provider's terms for that plan are yours to keep. A shared agent, which anyone in the stack can start, sees nothing you saved by signing in to opencode, API keys included. It uses only an API key in `~/.config/kviqi/env`, such as `OPENROUTER_API_KEY` or `ANTHROPIC_API_KEY`, a provider in your opencode settings, or a local model. It never uses a plan such as a Claude or ChatGPT subscription or GitHub Copilot, since that would share one person's plan with the stack.
- **Tried on:** opencode 2.5.1 on Linux, with a scripted model, for general, coding, review and planning runs.

## DeepSeek and Qwen models in Claude Code

DeepSeek and Alibaba (Qwen) each have an API that Claude Code can use in place of Anthropic's. It's a setting of the machine, like Vertex AI: every Claude Code agent on it uses that API. Put the company's settings in `~/.config/kviqi/env`, then run `setup` again to restart kviqi. For DeepSeek:

```bash
ANTHROPIC_BASE_URL=https://api.deepseek.com/anthropic
ANTHROPIC_AUTH_TOKEN=your-deepseek-key
ANTHROPIC_MODEL=deepseek-v4-pro
```

| Company | `ANTHROPIC_BASE_URL` |
| --- | --- |
| DeepSeek | `https://api.deepseek.com/anthropic` |
| Alibaba (Qwen) | the pay-as-you-go address from Alibaba Model Studio, such as `https://dashscope.aliyuncs.com/apps/anthropic` |

The machine picker then says "Claude Code via DeepSeek" or "via Qwen", or "via another API" for any other address, such as a proxy. An agent's model must be one that company offers, such as `deepseek-v4-pro` or `qwen3.7-max`. Leave it empty for the model in `ANTHROPIC_MODEL`.

- **Costs:** kviqi shows what `claude` reports, which is worked out at Anthropic's prices. The real cost is on that company's bill.
- **Use a pay-as-you-go key.** kviqi doesn't run agents on Alibaba's Coding Plan, so a run on its address fails and says so.
- **Not GLM.** kviqi doesn't run agents on Z.ai's GLM API, so a run pointed at it fails.
- **Your tasks go to that company's servers.** Following its terms is up to you, as for every tool (see [Your own risk](#your-own-risk)).

## Codex and Cursor

An agent set to Codex runs your own `codex exec`. One set to Cursor runs your own `cursor-agent`. Both work for any kind of agent, inside the tool's own sandbox, with no network for the commands they run:

- **In an empty folder** (general agents, or any agent without a working copy): Codex's sandbox is read-only. Cursor may not edit files or run commands. Only a general agent can use the web. Both get the kviqi tools.
- **Coding:** in the task's working copy. They can edit files and run commands, such as the tests, but can only write inside the working copy. Codex can't write to the temp folder either, where other runs keep their settings.
- **Code review:** in a checkout of the pull request. Codex's sandbox is read-only, and Cursor may not edit files.
- **Your settings:** Codex runs without your settings, rules and `AGENTS.md`. Cursor gets its own settings folder for the run, but may read the repository's own rules, such as `AGENTS.md`.
- **Subagents:** Cursor may use its subagents, including the repository's own in `.cursor/agents`. They have the run's tools and settings.
- **The kviqi tools:** Codex gets them in every run. Cursor gets them only in an empty folder, because in a working copy it would also load MCP servers the repository names.
- **Which login they use:** your own `codex` or `cursor-agent` login, or `CODEX_API_KEY` or `CURSOR_API_KEY` in `~/.config/kviqi/env`.
- **Codex on Linux** needs bubblewrap for its sandbox: `sudo apt install bubblewrap`. Without it, a Codex run fails rather than run unsandboxed.

**Unlike Claude Code and Gemini CLI, their commands aren't limited to a list.** A command can read files elsewhere on the machine, such as your SSH keys or your `gh` login. So kviqi:

- gives them no tokens from their environment but their own login, as it does for every tool,
- removes your tokens, and anything that looks like a key, from everything a run reports,
- refuses to commit and push changes that add a token or a private key.

That doesn't stop a run reading a file and describing it in its answer. Run Codex and Cursor agents on a machine kept for agents, such as a [Coder workspace](../../services/coder/kviqi-docker/README.md), not on a laptop with your own keys.

Neither is tried on the real program yet. They are built from the Codex and Cursor CLI docs and tested with stand-in programs. Tell us if a real run fails.

## Google Cloud Vertex AI

Claude Code and Gemini CLI can get their models from Google Cloud Vertex AI instead of a personal login, so a company's Google Cloud project pays for and governs the calls. It's a setting of the machine: every Claude Code and Gemini agent on it uses Vertex.

On the Runtimes page, tick **Get models from Google Cloud Vertex AI** and fill in the project and region before you copy the install command. On a machine that's already paired, run:

```bash
kviqi setup --vertex your-project --vertex-region europe-west1
```

`--no-vertex` turns it off again. Setup writes these to `~/.config/kviqi/env` and restarts kviqi:

```bash
CLAUDE_CODE_USE_VERTEX=1
ANTHROPIC_VERTEX_PROJECT_ID=your-project
CLOUD_ML_REGION=europe-west1
GOOGLE_GENAI_USE_VERTEXAI=true
GOOGLE_CLOUD_PROJECT=your-project
GOOGLE_CLOUD_LOCATION=europe-west1
```

The machine also needs Google credentials. On a VM in the project, give its service account the Vertex AI User role. Elsewhere, run `gcloud auth application-default login`, or set `GOOGLE_APPLICATION_CREDENTIALS` to a key file. The project must have the Claude and Gemini models turned on in Model Garden, and an agent's model must be one the project has, such as `claude-sonnet-4-5@20250929`. Leave it empty for the tool's default. If a model isn't in your region, try another region or `global`.

The machine picker then says "Claude Code via Vertex AI", and `kviqi doctor` says which tools use it. Costs are on your Google Cloud bill.

## What it costs

A task's **Agents** tab shows what its agents have cost, and the Agents page shows what each agent has cost in total, even for tasks that were later deleted.

This is the amount `claude` reports, so it's what the work would cost on the API. With an API key that's about what you pay. On a subscription plan it counts against your plan's limits instead, so you aren't billed this amount. A run that was cancelled or timed out has no cost recorded, because `claude` was stopped before it could report one.

## Your own risk

Running agents on your own machine is your choice and at your own risk. kviqi starts tools you installed, under your own login, on your computer. It doesn't check your plan, apart from the few APIs it doesn't run agents on (see [DeepSeek and Qwen models in Claude Code](#deepseek-and-qwen-models-in-claude-code)). Following each tool's terms, and what an agent does on your machine, is up to you.
