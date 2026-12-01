# Spec: Inbox, agent questions and follow-ups

**Date:** 2026-11-11
**Author:** MKF
**Status:** Implemented
**Scope:** Full-stack. No runtime changes expected

Phase 5, slice 2 of the [agent platform plan](2026-10-30-agent-platform.md). Slice 1 was the tool gateway.

**Progress.** Built as planned. Action, gateway tool and route tests cover every acceptance criterion.

**Checked:** a real research agent, tagged in a task comment, sent a question to its owner's inbox. The owner replied there, and the agent answered in the same conversation. Not checked by hand yet: follow-ups, which only tests cover.

---

## Part 1 — Requirements

### Problem & goal

Agents need a way to reach you outside a task's comments: to ask a question, to report something you asked for, and to follow up later. You get an **inbox**, where agents send you messages and you reply. A reply wakes the agent.

### Decisions

1. **One conversation model, reused for Chat in Phase 7.** A conversation has participants (people or agent users) and messages. In this slice, every conversation is between one person and one of their agents: one conversation per pair, like a direct message. Group chats with people come later on the same tables.
2. **Questions without parked runs.** An agent asks with a message marked as a question, and its run ends normally. Your reply starts a new run of that agent, with the latest messages of the conversation as context. This works across days without holding a process. Parked runs stay in the plan for later, if a real need appears.
3. **Follow-ups without a scheduler.** An agent schedules a follow-up with a due time and a note. The server stores it. When the agent's runtime syncs after the due time, the server queues a run for it. If the runtime is offline, the follow-up waits until it comes back.
4. **Only your own agents.** As with tags, a reply starts a run only for an agent you own and can use. An agent's messages go only to the person who started its run.
5. **The inbox is a main section in the sidebar,** next to Todos, with an unread count.
6. **Todos stay.** Finishing a run on a task still gives the requester a todo, as today. The inbox is for messages, not a replacement for todos.

### In scope

- Tables `conversations`, `conversation_participants` (with `last_read_at`) and `conversation_messages` (author, body, `kind`: `message` or `question`, optional `task_id` the message is about).
- `ai_follow_ups`:
    - `agent_id`, `requested_by`, optional `task_id` and `conversation_id`
    - `due_at`, `note`
    - `status`: `scheduled`, `started` or `cancelled`
    - the `run_id` it started
- `ai_runs.conversation_id`: a run started from a conversation posts its final answer there as a message from the agent, instead of as a task comment.
- New gateway tools:
    - `send_message(body, kind?, task?)`: to the run's requester, in their conversation with this agent.
    - `schedule_follow_up(due_in_hours or due_at, note, task?)`: due at most 90 days ahead, and at most 5 open follow-ups per agent and requester.
- Replying in the inbox to your own agent starts a run. The context holds the last 20 messages in `context_snapshot['thread']`, the same shape the runtime already reads, and the task if the latest message is about one.
- Due follow-ups are turned into queued runs inside `SyncRuntime`, for the syncing runtime's agents only. The prompt is "Follow up: <note>", with the task and conversation as context. The answer goes into the conversation.
- The inbox UI:
    - a list of conversations, with the agent, the last message and unread state
    - a conversation view: messages, a reply box, a question badge, and a link to the task a message is about
    - marking a conversation as read when it's opened
    - an unread count in the sidebar
    - live updates through the existing broadcast hints
- Web and API routes for listing conversations, showing one, replying and marking as read.

### Out of scope

- Group chats, chats between people, and chat with any agent without a task. These are Phase 7.
- Editing or deleting messages.
- Email or OS notifications.
- Parked runs and approvals. Approvals are the next slice.

### Acceptance criteria

- [x] An agent run can send its requester a message or a question, and it shows in their inbox with an unread count.
- [x] Replying to your own agent starts a run that sees the conversation, and its answer arrives in the same conversation.
- [x] An agent can schedule a follow-up. After the due time, the next sync of its runtime starts a run, and the answer arrives in the inbox.
- [x] Nobody else can read a conversation, and a reply never starts someone else's agent.
- [x] Agent messages never start runs.

### Access model

- **Routes:** authenticated, same stack.
- **Authorization:** only participants can see a conversation. Only people can reply. A reply starts a run only for an agent that `usableBy` the person.
- **Gateway tools:** `send_message` always goes to the run's requester. A `task` argument must be visible to the run, under slice 1's rules.

### Risks

| Risk | Mitigation |
|---|---|
| An agent spams the inbox | `send_message` limited per run, for example 5 messages. Follow-ups capped at 5 open per agent and requester, and at most 90 days ahead |
| Follow-ups pile up while a runtime is offline | Each one starts once. When several are due together, they start one per sync, oldest first |
| Prompt injection through replies | Replies are context, framed as information, as comments are |

---

## Part 2 — Execution plan

1. **backend-agent:**
    - migrations and models
    - `app/Actions/Conversation/*`: list, show, reply, mark read, and send from an agent
    - `app/Actions/AgentFollowUp/*`
    - the gateway tools
    - `SyncRuntime` turning due follow-ups into runs
    - `PostAgentRunResult` posting into a conversation
    - Data classes, controllers and routes
    - regenerated types
2. **frontend-agent:** the inbox pages, the sidebar entry with the unread count, and live updates.
3. **tester-agent:** action tests, route tests for access, and gateway tool tests.
4. **code-review-agent**, then **documentation-agent**.

No runtime change is expected, because the conversation travels in `context_snapshot['thread']`.
