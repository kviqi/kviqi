# Spec: Coding agents ask, and plan first

**Date:** 2026-11-24
**Author:** Claude, for MKF
**Status:** Approved by MKF on 2026-11-24. See Decisions at the end
**Scope:** Coding agents working on a task: asking you when they're unsure, and talking a task through before they change any code

## Why

When you assign a coding agent to a task, it starts straight away and never asks. Its run is told to make the change and "end with a short summary of what you changed", so when the task is vague it guesses, and a wrong guess costs a whole run and a pull request you throw away. Tagging it in a comment doesn't help either: any run of a coding agent on a task with a repository is a full coding run, with a branch, changes and a pull request. So there's no way to just talk to it about the task.

Two things fix this:

1. **Asking when in doubt.** A coding agent that hits a real question asks it in the task's comments and stops. You answer in the thread, and it carries on.
2. **Plan first.** Before it changes anything, the agent reads the code and the task, and posts its plan and questions. You talk it through in the comments, and press **Start work** when you're happy.

## What you do

**Asking:**

1. You assign Karl (a coding agent) to a task.
2. Karl finds something important is unclear: "Should the export include archived tasks?" He posts that as a comment on the task and stops, with no changes and no pull request.
3. You get an inbox note, and the task shows **Karl is waiting for you**.
4. You reply in that comment thread. You don't need to tag him.
5. Karl starts again, on the same branch, with the whole thread. He carries on, and may ask again if he needs to.

**Plan first:**

1. You assign Karl to a task with **Plan first** on.
2. Karl reads the repository and the task without changing anything, then posts a comment: how he'd do it, which files, what he's unsure of.
3. You reply in the thread ("skip the CSV part, and use the existing exporter"). Karl answers each reply, still without changing anything.
4. When you're happy, you press **Start work** on the task. Karl does the coding run with the whole discussion as context.

## Asking when in doubt

**When to ask.** The coding run's instructions say: if something important is unclear and a wrong guess would waste the work (what the task means, which of two approaches, something that would change other people's data or a public API), ask instead of guessing. For small doubts, take the simplest reading and say which in the summary. Ask everything at once, not one question per run.

**How it asks.** A new gateway tool, `ask_on_task`, for coding runs on a task:

- It takes the question in Markdown and posts it as a comment on the task by the agent, marked as a question.
- The run then ends without committing anything. Its answer is the question, so nothing else is posted. No pull request is opened, and an existing one is left as it is.
- The lane rules don't move the task to their done status, and the task doesn't get a "done" todo. It stays where it is, or moves to the lane rule's **waiting** status if one is set: lane rules get an optional waiting status, next to their start and done statuses, empty by default. When the agent carries on, the task moves to the start status again.
- The person who started the run gets an inbox note, "Karl has a question on <task>", linking to the comment. The task's agent panel shows **Waiting for you**.

**How it carries on.** A reply in the question's thread, by the person who started the run, starts a new run of that agent on the task:

- It is a coding run on the same branch. Commits from earlier runs are still there, since asking only stops before kviqi commits.
- Its context is the task plus the thread, up to the reply, like a run started from a tagged comment.
- Its prompt says: "You asked a question on this task and got an answer. Carry on with the task."
- Only one waiting question per agent per task. If a new question comes before the old one is answered, the old one is marked answered by the new run.
- If nobody answers, nothing happens. Removing the agent from the task, or cancelling, clears the waiting state.

Asking works for runs that started from an assignment, a comment, or a lane. It needs no runtime release: the instruction goes in the prompt kviqi sends, and `ask_on_task` is a gateway tool like the others.

## Plan first

**Where you set it.** Each coding agent has a **Plan first** setting:

- **Off:** it starts coding when assigned. This is today's behaviour, plus asking.
- **On:** it plans before coding.

When you assign an agent to a task, the assign menu shows the agent's setting and lets you flip it for this task.

**The planning run.**

- It is a coding agent's run on a read-only checkout of the task's branch, or of the default branch when the task has none yet, like a review run's checkout. It can read files and run read-only git commands, but it can't edit files, run the repository's commands, commit or open a pull request.
- Its prompt says: read the task, its comments and the code, following the repository's own instructions; don't write code; post the plan under fixed headings: questions first (each with the answer it will assume), then goal, approach (with the options turned down), changes file by file, risks, tests and what's left out, kept as short as the task.
- Its answer is posted as a comment on the task, marked as a plan.

**Talking it through.** While the task is in planning, a reply in the plan's thread, or a comment tagging the agent, starts another planning run. It is read-only too, and answers the reply. The task's agent panel shows **Planning, waiting for you**, with a **Start work** button.

**Starting work.** **Start work** starts the coding run. Its context is the task plus the whole planning thread, and its prompt tells it to do the plan as agreed in the thread, taking the answers it said it would assume for any questions nobody answered. From then on, asking when in doubt applies as usual. A reply in the thread never starts the work, however it's worded: only the button (or `start_agent_work`) does.

**Where it runs.** Planning needs a runtime release, since a read-only checkout for a coding agent is new. A runtime too old for it runs the planning run without the code, with the kviqi tools only, and the plan says so. Cursor Cloud coding agents don't get Plan first at first, because their runs always code.

## Talking to a coding agent without Plan first

Tagging a coding agent in a comment on a task stays a coding run, as today, unless the task is in planning. Asking covers the "I'm not sure" case. Plan first covers "let's talk before you start". A plain chat with the agent about a task, in a direct conversation, is out of scope here (see Out of scope).

## Data

| Table | Change |
| --- | --- |
| `ai_agents` | `plan_first` boolean, default false |
| `agent_lane_rules` | optional `waiting_status_key`, next to `start_status_key` and `done_status_key` |
| `ai_runs` | `purpose` (`work`, `plan`), default `work`; `asked_comment_id` nullable: the question it ended with |
| `tasks` (or a small `ai_task_agent_states` table) | per task and agent: `state` (`planning`, `waiting_for_answer`), the comment it waits on, and who it waits for |
| `task_comments` | `agent_kind` nullable (`question`, `plan`) to mark question and plan comments |

## Gateway, MCP and screens

- **Gateway:**
  - `ask_on_task`: coding runs on a task only. Never in planning runs, which ask in their plan.
  - Planning runs get the read tools and `add_task_comment` for extra comments, but no write tools that change tasks.
- **Personal MCP:**
  - `start_agent_work(task, agent)`, the same as **Start work**.
  - `assign_task` takes an optional `plan_first`.
  - `update_agent` and `create_agent` take `plan_first`.
  - `get_task` shows the agent's state on the task.
- **Screens:**
  - **Agent settings:** the Plan first switch on coding agents.
  - **Assign menu:** the per-task toggle.
  - **Lane rules:** the optional waiting status.
  - **Task's agent panel:** Planning / Waiting for you, and Start work.
  - **Comments:** question and plan comments get a small label.
  - **Inbox:** the question note.

## Slices

1. **Asking when in doubt.** The instruction in coding prompts, `ask_on_task`, ending a run without changes or a pull request, the waiting state, the inbox note, a reply resuming the run, and the agent panel. No runtime release.
2. **Plan first.** The setting and the assign toggle, planning runs with the read-only checkout (runtime release), talking it through in the thread, and Start work.

## Out of scope

- Chatting with a coding agent about a task in a direct conversation. Plan first does this in the task's comments, where everyone on the task can see it.
- Agents asking other agents.
- Planning for general agents. They don't change code, so they can just answer.
- Planning when a lane starts a coding agent on a task. Those runs always work, whatever the agent's Plan first setting: only assigning the agent plans first.

## Decisions

MKF's answers, 2026-11-24:

1. Plan first is off by default.
2. Only the Start work button (or `start_agent_work`) starts the coding after planning. A reply never does.
3. Lane rules get an optional waiting status the task moves to while the agent waits for an answer.
4. Only the person who started the run can answer a question and make the agent carry on. Others' replies are just comments.

## Acceptance

- A coding agent unsure about something important asks in the task's comments, and its run ends without changes or a pull request.
- You get an inbox note, and the task shows the agent is waiting.
- Replying in the thread makes it carry on, on the same branch, with the thread as context.
- With Plan first on, assigning the agent gets a plan comment and no code changes. Replies get read-only answers, and Start work starts the coding run with the discussion.
- Everything works through the personal MCP too.
