# Spec: Agent approvals

**Date:** 2026-11-11
**Author:** MKF
**Status:** Implemented
**Scope:** Full-stack. No runtime changes expected

Phase 5, slice 3 of the [agent platform plan](2026-10-30-agent-platform.md). Slice 1 was the tool gateway, and slice 2 was the [inbox](2026-11-11-agent-inbox.md).

**Progress.** Built as planned. `change_task_status` takes the status by name or key. Action, gateway tool and route tests cover every acceptance criterion.

**Checked:** by hand on the owner's machine. A real research agent (Mickey) proposed changes through the gateway, and approving and denying them in the inbox worked.

---

## Part 1 — Requirements

### Problem & goal

Agents can read and comment, but they can't change anything. They should be able to propose changes, and you decide. Nothing high-impact happens without your yes.

### Decisions

1. **Two proposal tools, both limited to the run's own task.**
    - `propose_subtasks`: up to 10 subtasks with a title and an optional description, under the run's task.
    - `change_task_status`: move the run's task, or one of its subtasks, to a named status in that task's status set.
2. **Proposals become approvals in your inbox.** A tool call stores an approval and posts a message of kind `approval` in your conversation with the agent. The tool then returns "pending: <approval id>" to the agent, and the run carries on or ends as normal.
3. **The server enforces approval, not the runtime.** An approval holds the exact action and a hash of it. Approving runs exactly that action, through the existing actions (`CreateSubtask`, `ChangeTaskStatus`), as the person who approves it and with their permissions at that moment. If they can no longer do it, the approval fails with a clear message. If an action changes, it needs a new approval.
4. **A denial is just recorded.** Nothing fails. The approval message shows "Denied".
5. **The agent isn't woken by a decision.** The outcome is posted in the conversation, "Done: created 3 subtasks" or "Denied", and the agent sees it the next time it works in that conversation. Waking the agent can come later if it's needed.
6. **Approvals expire after 7 days,** and can then no longer be approved.
7. **Only the requester can decide.** Approvals belong to the run's requester, and nobody else sees or decides them.

### In scope

- The `ai_approvals` table:
    - `public_id`, `run_id`, `requested_by`, `agent_id`
    - `kind` (`create_subtasks` or `change_task_status`)
    - `action` (JSON), `action_hash`
    - `status` (`pending`, `approved`, `denied`, `failed` or `expired`)
    - `decided_by`, `decided_at`, `expires_at`, `result_message`
- `conversation_messages.approval_id` (nullable), so the message knows its approval.
- Actions:
    - `ProposeAgentAction` (used by both tools)
    - `ApproveAgentAction`: re-checks the hash, expiry, status and permission, then runs the action in a transaction
    - `DenyAgentAction`
- Both gateway tools, added to the default grant. They are limited per run, for example 5 proposals.
- Web and API routes for approving and denying, with policy checks.
- Inbox UI:
    - An approval message shows what would change: the subtask titles, or "status: Todo → Done" with the task's name.
    - Approve and Deny buttons, with a confirmation dialog for Approve.
    - After a decision, the state is shown: approved, denied, failed with the reason, or expired.
    - Pending approvals add to the unread count until they are decided.
- Realtime: the same `conversation` hint as other messages.

### Out of scope

- Other actions: assigning, editing fields or deleting.
- Approvals from anyone but the requester.
- Waking the agent after a decision.

### Acceptance criteria

- [x] An agent can propose subtasks or a status change on its run's task. It shows up in the requester's inbox as an approval.
- [x] Approving runs exactly the stored action, and the result is visible on the task.
- [x] Denying changes nothing, and fails nothing.
- [x] A changed action, an expired approval, or an approval from someone else is refused.
- [x] An agent can't change anything without an approval.

### Risks

| Risk | Mitigation |
|---|---|
| Proposal spam | At most 5 per run. Proposals land in the requester's own inbox only |
| Approving something different from what was shown | The UI shows the stored action. Approving re-checks the hash of the stored action |
| Permissions change between proposal and approval | They are checked again at approval time, as the approver |

---

## Part 2 — Execution plan

1. **backend-agent:** the migration, model, actions, tools, policy, controllers, Data classes and regenerated types.
2. **frontend-agent:** approval messages in the inbox thread.
3. **tester-agent**, then **code-review-agent**, then **documentation-agent**.
